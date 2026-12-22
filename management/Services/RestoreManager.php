<?php

namespace Management\Services;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class RestoreManager
{
    public function __construct(
        private BackupManager $backups,
        private BackupDatabase $database,
        private ReleaseManager $releases,
    ) {}

    public function inspect(string $id): array
    {
        $manifest = $this->backups->verify($id);
        $share = $this->backups->share();
        $this->releases->directory($manifest['version']);
        $this->database->checkDestination($manifest['database']);
        $this->backups->projectConfig();
        if (is_link($share.'/.env') || is_file($share.'/public/hot')) {
            throw new RuntimeException('.env のリンクまたは Vite 開発サーバーの hot ファイルを確認してください。');
        }
        try {
            $live = Dotenv::parse(file_get_contents($share.'/.env'));
            $saved = Dotenv::parse($this->backups->environment($id));
        } catch (Throwable) {
            throw new RuntimeException('環境設定を読み取れません。');
        }
        foreach (['DB_CONNECTION', 'DB_URL', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_SOCKET',
            'DB_USERNAME', 'DB_PASSWORD', 'APP_CONFIG_CACHE', 'APP_MAINTENANCE_DRIVER'] as $key) {
            if (($live[$key] ?? null) !== ($saved[$key] ?? null)) {
                throw new RuntimeException("保存時と現在の $key が異なるため中止します。");
            }
        }
        if (config('app.maintenance.driver') !== 'file' || ($saved['APP_MAINTENANCE_DRIVER'] ?? 'file') !== 'file') {
            throw new RuntimeException('復元にはファイル方式のメンテナンスモードが必要です。');
        }
        $connection = DB::connection();
        if (! empty($live['DB_URL']) || ($live['DB_CONNECTION'] ?? $connection->getDriverName()) !== $connection->getDriverName()) {
            throw new RuntimeException('DB_URL の指定または DB 種別の不一致があります。復元先を特定できません。');
        }
        if ($connection->getDriverName() === 'sqlite') {
            $name = $live['DB_DATABASE'] ?? 'database.sqlite';
            $path = strpbrk($name, '/\\:') === false ? $share.'/database/'.$name : $name;
            if (realpath($path) !== realpath($connection->getDatabaseName())) {
                throw new RuntimeException('設定ファイルと実際の SQLite 接続先が異なります。');
            }
            foreach (['/public', '/storage/app', '/backups'] as $relative) {
                if (str_starts_with(realpath($path), realpath($share.$relative).DIRECTORY_SEPARATOR)) {
                    throw new RuntimeException('DB が復元対象のファイル領域内にあります。');
                }
            }
        } else {
            foreach (['DB_DATABASE' => 'database', 'DB_HOST' => 'host', 'DB_PORT' => 'port', 'DB_SOCKET' => 'unix_socket'] as $env => $key) {
                if (isset($live[$env]) && (string) $live[$env] !== (string) $connection->getConfig($key)) {
                    throw new RuntimeException("現在の $env と実際の接続先が異なります。");
                }
            }
            $this->database->checkMysqlTables($manifest['database']);
        }

        return $manifest;
    }

    public function requireMaintenance(): void
    {
        if (! is_file($this->backups->share().'/storage/framework/down')
            || glob($this->backups->share().'/storage/framework/queue-worker-*.pid') !== []
            || is_file($this->backups->share().'/storage/app/kaikon/queue-worker.pid')) {
            throw new RuntimeException('ワーカーと定期処理を停止し、php artisan down を実行してください。');
        }
    }

    // Caller holds the same lock as backup and release switching.
    public function restore(array $target, string $current, callable $onSaved): void
    {
        $this->requireMaintenance();
        $safetyId = $this->backups->create($current);
        $onSaved($safetyId);
        $safety = $this->backups->verify($safetyId);
        if ($this->inspect($target['id']) !== $target || $this->releases->current() !== $current) {
            throw new RuntimeException('復元対象または稼働版が変更されました。');
        }
        $this->requireMaintenance();
        $databaseStarted = false;
        try {
            $this->apply($target, $current, $databaseStarted);
        } catch (Throwable $error) {
            try {
                $this->backups->verify($safetyId);
                $this->apply($safety, $this->releases->current(), $databaseStarted, $databaseStarted, true);
            } catch (Throwable $recovery) {
                throw new RuntimeException("自動復旧に失敗しました。メンテナンスを維持してください。退避 ID: $safetyId", 0, $recovery);
            }
            throw new RuntimeException("復元失敗。退避データに戻しました。退避 ID: $safetyId", 0, $error);
        }
    }

    private function apply(array $manifest, string $current, bool &$databaseStarted, bool $restoreDb = true, bool $recovering = false): void
    {
        $id = $manifest['id'];
        $share = $this->backups->share();
        $source = $share.'/backups/'.$id;
        $version = $manifest['version'];
        $release = $this->releases->directory($version);
        $files = array_filter($manifest['files'], static fn ($path) => str_starts_with($path, 'public/')
            || str_starts_with($path, 'storage/app/'), ARRAY_FILTER_USE_KEY);
        unset($files['storage/app/kaikon/queue-worker.pid'],
            $files['storage/app/kaikon/queue-worker-heartbeat.txt'],
            $files['storage/app/private/queue/queue-worker-heartbeat.txt']);
        if (! array_key_exists('public/', $files) || ! array_key_exists('storage/app/private/', $files)) {
            throw new RuntimeException('共有ディレクトリの記録が不完全です。');
        }
        $this->syncFiles($source, $files);
        $config = $this->backups->projectConfig();
        $configPath = $share.'/config/kaikon.php';
        if (isset($manifest['files']['kaikon.enc'])) {
            $saved = $this->backups->savedProjectConfig($id);
            if ($config !== $saved) {
                if (! is_dir($share.'/config')) {
                    mkdir($share.'/config', 0700);
                }
                $this->replaceFile($configPath, null, $saved);
            }
            $config = $saved;
        } elseif ($recovering && $config !== null) {
            // Only automatic recovery may undo a file created by the failed restore.
            unlink($configPath);
            $config = null;
        }
        $plain = $this->backups->environment($id);
        if (file_get_contents($share.'/.env') !== $plain) {
            $this->replaceFile($share.'/.env', null, $plain);
        }
        if ($restoreDb) {
            $databaseStarted = true;
            $this->database->restore($source, $manifest['database']);
        }
        if ($files !== $this->backups->sharedFiles() || file_get_contents($share.'/.env') !== $plain
            || $this->backups->projectConfig() !== $config) {
            throw new RuntimeException('復元後の共有ファイルが一致しません。');
        }
        $this->releases->run($release, ['config:clear']);
        if ($version !== $current) {
            $this->releases->replace($current, $version);
        }
        $this->releases->check($version, true);
        $this->requireMaintenance();
    }

    private function syncFiles(string $source, array $expected): void
    {
        $share = $this->backups->share();
        $existing = $this->backups->sharedFiles();
        // Remove only inventoried entries, deepest first. Never traverse public/storage.
        foreach (array_reverse(array_diff_key($existing, $expected), true) as $path => $entry) {
            $file = $share.'/'.$path;
            if (! ($entry === null ? rmdir($file) : unlink($file))) {
                throw new RuntimeException("復元先の整理に失敗しました。$path");
            }
        }
        foreach ($expected as $path => $entry) {
            if (array_key_exists($path, $existing) && $entry === $existing[$path]) {
                continue;
            }
            $file = $share.'/'.$path;
            if ($entry === null) {
                mkdir($file, 0755, true);
            } else {
                $this->replaceFile($file, $source.'/'.$path);
            }
        }
    }

    private function replaceFile(string $path, ?string $source, ?string $plain = null): void
    {
        $tmp = dirname($path).'/.restore-'.bin2hex(random_bytes(12));
        try {
            if ($source === null) {
                $handle = fopen($tmp, 'xb');
                try {
                    chmod($tmp, 0600);
                    if (fwrite($handle, $plain) !== strlen($plain)) {
                        throw new RuntimeException('環境設定の書き込みに失敗しました。');
                    }
                } finally {
                    fclose($handle);
                }
            } elseif (! copy($source, $tmp)) {
                throw new RuntimeException('ファイルのコピーに失敗しました。');
            }
            if (! rename($tmp, $path)) {
                throw new RuntimeException('ファイルを置換できません。');
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }
}
