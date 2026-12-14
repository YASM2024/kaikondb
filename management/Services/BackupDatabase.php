<?php

namespace Management\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

final class BackupDatabase
{
    public function create(string $directory): array
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            $version = $pdo->query('PRAGMA data_version')->fetchColumn();
            $pdo->exec('VACUUM INTO '.$pdo->quote($directory.'/database.sqlite'));
            $tables = $this->sqliteCounts($pdo);
            if ($version !== $pdo->query('PRAGMA data_version')->fetchColumn()) {
                throw new RuntimeException('保存中に SQLite が変更されました。書き込みを止めて再実行してください。');
            }
        } elseif ($driver === 'mysql') {
            $tables = $this->mysqlCounts($pdo);
            $this->dumpMysql($directory.'/database.sql', $connection->getConfig());
            if ($tables !== $this->mysqlCounts($pdo)) {
                throw new RuntimeException('保存中に MySQL のテーブル件数が変わりました。');
            }
        } else {
            throw new RuntimeException('バックアップ対象は SQLite と MySQL です。');
        }

        $migrationTable = $connection->getTablePrefix().config('database.migrations.table', 'migrations');
        if (! isset($tables[$migrationTable])) {
            throw new RuntimeException('マイグレーション管理テーブルがありません。接続先を確認してください。');
        }

        return compact('driver', 'tables');
    }

    public function verify(string $directory, array $metadata): void
    {
        if ($metadata['driver'] === 'sqlite') {
            $pdo = new PDO('sqlite:'.$directory.'/database.sqlite', null, null, [
                PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
            ]);
            $pdo->exec('PRAGMA trusted_schema = OFF');
            if ($pdo->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN) !== ['ok']
                || $pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
                throw new RuntimeException('SQLite の整合性または外部キー検査に失敗しました。');
            }
            $tables = $this->sqliteCounts($pdo);
        } elseif ($metadata['driver'] === 'mysql') {
            $tables = $this->dumpCounts($directory.'/database.sql');
        } else {
            throw new RuntimeException('DB の種別が不正です。');
        }

        if (! $tables || $tables !== $metadata['tables']) {
            throw new RuntimeException('DB のテーブル一覧または行数が一致しません。');
        }
    }

    private function sqliteCounts(PDO $pdo): array
    {
        $tables = [];
        $sql = "SELECT name FROM sqlite_master WHERE type='table' AND name NOT GLOB 'sqlite_*' ORDER BY name";
        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $name) {
            $identifier = '"'.str_replace('"', '""', $name).'"';
            $tables[$name] = (int) $pdo->query("SELECT COUNT(*) FROM $identifier")->fetchColumn();
        }

        return $tables;
    }

    private function mysqlCounts(PDO $pdo): array
    {
        $tables = [];
        $sql = "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'";
        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $name) {
            $identifier = '`'.str_replace('`', '``', $name).'`';
            $tables[$name] = (int) $pdo->query("SELECT COUNT(*) FROM $identifier")->fetchColumn();
        }
        ksort($tables, SORT_STRING);

        return $tables;
    }

    private function dumpMysql(string $file, array $config): void
    {
        $args = $this->mysqlArgs('mysqldump', $config);
        array_push($args, '--single-transaction', '--quick', '--hex-blob',
            '--skip-extended-insert', '--no-tablespaces', '--set-gtid-purged=OFF',
            '--routines', '--events', '--triggers', '--result-file='.$file, '--', $config['database']);
        $process = new Process($args, null, ['MYSQL_PWD' => (string) $config['password']]);
        $process->setTimeout(1800);
        $process->disableOutput();
        if ($process->run() !== 0) {
            throw new RuntimeException('mysqldump に失敗しました。接続先、権限、クライアントのバージョンを確認してください。');
        }
    }

    private function mysqlArgs(string $client, array $config): array
    {
        $extra = PHP_OS_FAMILY === 'Windows' ? glob('C:/Program Files/MySQL/MySQL Server */bin', GLOB_ONLYDIR) : [];
        $bin = (new ExecutableFinder)->find($client, null, $extra);
        if (! $bin) {
            throw new RuntimeException("$client が見つかりません。PATH を確認してください。");
        }
        $args = [
            $bin, '--no-defaults',
            '--user='.$config['username'], '--host='.$config['host'], '--port='.$config['port'],
        ];
        if (! empty($config['unix_socket'])) {
            $args[] = '--socket='.$config['unix_socket'];
        }
        if (! empty($config['options'][PDO::MYSQL_ATTR_SSL_CA])) {
            $args[] = '--ssl-ca='.$config['options'][PDO::MYSQL_ATTR_SSL_CA];
            $args[] = '--ssl-mode=VERIFY_CA';
        }

        return $args;
    }

    public function checkDestination(array $metadata): void
    {
        $db = DB::connection();
        if ($metadata['driver'] !== $db->getDriverName()) {
            throw new RuntimeException('保存時と現在の DB 種別が異なります。');
        }
        if ($metadata['driver'] === 'sqlite') {
            if (! method_exists(\SQLite3::class, 'backup') || ! is_file($db->getDatabaseName())
                || ! is_writable($db->getDatabaseName())) {
                throw new RuntimeException('SQLite3 拡張と書き込み可能な既存の SQLite ファイルが必要です。');
            }
        } else {
            $this->mysqlArgs('mysql', $db->getConfig());
            $this->mysqlArgs('mysqldump', $db->getConfig());
            if ($db->selectOne('SELECT DATABASE() AS db')->db !== $db->getDatabaseName()) {
                throw new RuntimeException('MySQL の接続先が設定と一致しません。');
            }
        }
    }

    public function checkMysqlTables(array $metadata): void
    {
        if (array_keys($metadata['tables']) !== array_keys($this->mysqlCounts(DB::connection()->getPdo()))) {
            throw new RuntimeException('MySQL のテーブル一覧が異なるため上書きできません。');
        }
    }

    public function restore(string $directory, array $metadata): void
    {
        $this->checkDestination($metadata);
        $db = DB::connection();
        if ($metadata['driver'] === 'sqlite') {
            $path = realpath($db->getDatabaseName());
            DB::purge();
            $source = new \SQLite3($directory.'/database.sqlite', SQLITE3_OPEN_READONLY);
            $destination = new \SQLite3($path, SQLITE3_OPEN_READWRITE);
            try {
                $destination->busyTimeout(5000);
                if (! $source->backup($destination)) {
                    throw new RuntimeException('SQLite の書き戻しに失敗しました。');
                }
            } finally {
                $destination->close();
                $source->close();
            }
            $pdo = DB::connection()->getPdo();
            if ($pdo->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN) !== ['ok']
                || $pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
                throw new RuntimeException('復元後の SQLite の整合性検査に失敗しました。');
            }
            $tables = $this->sqliteCounts($pdo);
        } else {
            $config = $db->getConfig();
            $args = $this->mysqlArgs('mysql', $config);
            array_push($args, '--binary-mode', '--local-infile=0', '--database='.$config['database']);
            $process = new Process($args, null, ['MYSQL_PWD' => (string) $config['password']]);
            $input = fopen($directory.'/database.sql', 'rb');
            try {
                $process->setInput($input);
                $process->setTimeout(1800);
                $process->disableOutput();
                if ($process->run() !== 0) {
                    throw new RuntimeException('MySQL のインポートに失敗しました。');
                }
            } finally {
                if (is_resource($input)) {
                    fclose($input);
                }
            }
            $tables = $this->mysqlCounts($db->getPdo());
        }
        if ($tables !== $metadata['tables']) {
            throw new RuntimeException('復元後のテーブル一覧または件数が一致しません。');
        }
    }

    // --skip-extended-insert emits one INSERT per row. Never execute the saved SQL here.
    private function dumpCounts(string $file): array
    {
        $tables = [];
        foreach (new \SplFileObject($file, 'rb') as $line) {
            if (preg_match('/^(CREATE TABLE|INSERT INTO) `((?:[^`]|``)+)` /', $line, $match)) {
                $name = str_replace('``', '`', $match[2]);
                if ($match[1] === 'CREATE TABLE') {
                    $tables[$name] = 0;
                } elseif (isset($tables[$name])) {
                    $tables[$name]++;
                }
            }
        }
        ksort($tables, SORT_STRING);

        return $tables;
    }
}
