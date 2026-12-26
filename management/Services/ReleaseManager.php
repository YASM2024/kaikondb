<?php

namespace Management\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class ReleaseManager
{
    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? dirname(base_path());
    }

    public function current(): string
    {
        $name = trim(file_get_contents($this->root.'/current'));
        if (! preg_match('/\Ak\d+(?:\.\d+)*\z/', $name)) {
            throw new RuntimeException('current の版名が不正です。');
        }

        return $name;
    }

    public function versions(): array
    {
        $names = [];
        foreach (scandir($this->root.'/releases') as $name) {
            $path = $this->root.'/releases/'.$name;
            if (preg_match('/\Ak\d+(?:\.\d+)*\z/', $name) && is_dir($path) && ! is_link($path)) {
                $names[] = $name;
            }
        }
        usort($names, fn ($a, $b) => self::compare($b, $a));

        return $names;
    }

    public static function compare(string $a, string $b): int
    {
        return version_compare(substr($a, 1), substr($b, 1));
    }

    public function directory(string $name): string
    {
        if (! in_array($name, $this->versions(), true)) {
            throw new RuntimeException('対象版が見つかりません。');
        }
        $dir = $this->root.'/releases/'.$name;
        foreach (['artisan', 'bootstrap/app.php', 'vendor/autoload.php'] as $file) {
            if (! is_file("$dir/$file")) {
                throw new RuntimeException("$name に $file がありません。");
            }
        }

        return $dir;
    }

    public function check(string $name, bool $viaRoot = false, bool $candidate = false): array
    {
        $dir = $this->directory($name);
        if (! is_writable($this->root) || ! is_writable($dir.'/bootstrap/cache')) {
            throw new RuntimeException('ルートまたは bootstrap/cache に書き込めません。');
        }
        $commands = $dir.'/app/Console/Commands';
        $probe = match (true) {
            is_file($commands.'/KaikonAppProbe.php') => ['kaikon-app:probe'],
            is_file($commands.'/ReleaseProbe.php') => ['kaikon:probe'],
            is_file($commands.'/KaikonVersion.php') => ['kaikon:version', '--probe'],
            default => ['kaikon:probe'],
        };
        // Production packages can omit the build scripts.
        if ($candidate && self::compare($name, 'k16.3.3') >= 0) {
            $probe[] = '--bundle';
        }
        $process = $this->run($viaRoot ? $this->root : $dir, $probe);
        $report = json_decode(trim($process), true);
        if (($report['version'] ?? null) !== $name || ! is_array($report['pending'] ?? null)
            || ! is_string($report['database'] ?? null)) {
            throw new RuntimeException("$name の検査結果が不正です。");
        }

        return $report;
    }

    // A broken release cannot report its settings. Compare the rollback target
    // with the independent management connection loaded from share/.env.
    public function sharedDatabaseFingerprint(): string
    {
        $connection = DB::connection();
        $config = $connection->getConfig();
        $database = $connection->getDatabaseName();
        if ($connection->getDriverName() === 'sqlite' && $database !== ':memory:') {
            $database = realpath($database) ?: throw new RuntimeException('共有 SQLite が見つかりません。');
        }
        $connection->getPdo();

        return hash('sha256', serialize([$connection->getDriverName(), $config['host'] ?? null,
            $config['port'] ?? null, $database, $connection->getTablePrefix(), config('app.key')]));
    }

    public function run(string $dir, array $args): string
    {
        $process = new Process([PHP_BINARY, 'artisan', ...$args, '--no-interaction', '--no-ansi'], $dir);
        $process->setTimeout(300);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException(basename($dir)." の {$args[0]} に失敗しました。対象版のログを確認してください。");
        }

        return $process->getOutput();
    }

    public function exclusive(callable $operation): int
    {
        $handle = fopen($this->root.'/share/storage/app/private/release.lock', 'c');
        try {
            if (! flock($handle, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('別のリリース操作が実行中です。');
            }

            return $operation();
        } finally {
            fclose($handle);
        }
    }

    public function switchTo(string $from, string $to, string $database): void
    {
        $this->directory($to);
        $this->replace($from, $to);
        try {
            $report = $this->check($to, true);
            if ($report['database'] !== $database || $report['pending']) {
                throw new RuntimeException('切り替え後の DB 検査に失敗しました。');
            }
            $line = date(DATE_ATOM)." $from -> $to\n";
            if (file_put_contents($this->root.'/share/storage/app/private/releases.log', $line, FILE_APPEND | LOCK_EX) !== strlen($line)) {
                throw new RuntimeException('履歴を書き込めません。');
            }
        } catch (Throwable $error) {
            try {
                $this->replace($to, $from);
            } catch (Throwable $restoreError) {
                throw new RuntimeException("自動復旧失敗。current を確認してください。旧版は $from です。", 0, $restoreError);
            }
            throw new RuntimeException("検証失敗。current を $from に戻しました。".$error->getMessage(), 0, $error);
        }
    }

    public function replace(string $expected, string $next): void
    {
        $this->directory($next);
        $tmp = $this->root.'/.current-'.bin2hex(random_bytes(12));
        try {
            if (file_put_contents($tmp, $next."\n") !== strlen($next) + 1 || $this->current() !== $expected) {
                throw new RuntimeException('current の準備に失敗したか、稼働版が変更されました。');
            }
            if (! rename($tmp, $this->root.'/current')) {
                throw new RuntimeException('current を置換できません。');
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    public function removeInactiveBuild(string $name): void
    {
        if (! preg_match('/\Ak\d+(?:\.\d+)*\z/', $name) || $this->current() === $name) {
            throw new RuntimeException('削除対象の公開ビルドの版名が不正です。');
        }

        $relative = implode(DIRECTORY_SEPARATOR, ['share', 'public', 'build', $name]);
        $path = $this->root.DIRECTORY_SEPARATOR.$relative;
        if (! file_exists($path) && ! is_link($path)) {
            return;
        }

        $root = realpath($this->root);
        if ($root === false || realpath($path) !== $root.DIRECTORY_SEPARATOR.$relative
            || is_link($path) || ! is_dir($path)) {
            throw new RuntimeException("$name の公開ビルドの削除先が不正です。");
        }

        File::deleteDirectory($path);
        clearstatcache(true, $path);
        if (file_exists($path) || is_link($path)) {
            throw new RuntimeException("$name の公開ビルドを削除できませんでした。");
        }
    }
}
