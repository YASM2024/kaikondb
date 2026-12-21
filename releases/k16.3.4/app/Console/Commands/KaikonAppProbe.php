<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KaikonAppProbe extends Command
{
    protected $signature = 'kaikon-app:probe {--bundle} {--publish=}';

    protected $hidden = true;

    public function handle(): int
    {
        $share = dirname(base_path(), 2).'/share';
        foreach ([$share => app()->environmentPath(), $share.'/public' => public_path(), $share.'/storage' => storage_path()] as $expected => $actual) {
            if (! is_dir($expected) || realpath($expected) !== realpath($actual)) {
                throw new RuntimeException('共有パスが一致しません。');
            }
        }
        if (! is_writable(storage_path('app/private')) || ! is_readable(public_path('index.php'))) {
            throw new RuntimeException('共有フォルダの権限を確認してください。');
        }
        $bundle = null;
        if ($this->option('bundle') || $this->option('publish') !== null) {
            $bundle = app(\App\Support\Distribution::class)->prepare($this->option('publish'));
        } elseif (! is_file(public_path('hot'))) {
            $distribution = app(\App\Support\Distribution::class)->status();
            if (isset($distribution['error'])) {
                throw new RuntimeException($distribution['error']);
            }
        }
        foreach (['queue:restart', 'config:cache', 'migrate'] as $command) {
            if (! $this->getApplication()->has($command)) {
                throw new RuntimeException("必要なコマンドがありません。$command");
            }
        }
        $connection = DB::connection();
        $config = $connection->getConfig();
        $database = $connection->getDatabaseName();
        if ($connection->getDriverName() === 'sqlite' && $database !== ':memory:') {
            $database = realpath($database) ?: throw new RuntimeException('SQLite ファイルがありません。');
        }
        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]);
        $ran = $migrator->getRepository()->getRan();
        $this->line(json_encode([
            'version' => basename(base_path()),
            'bundle' => $bundle,
            'free_mb' => (int) (disk_free_space(base_path()) / 1048576),
            'database' => hash('sha256', serialize([$connection->getDriverName(), $config['host'] ?? null,
                $config['port'] ?? null, $database, $connection->getTablePrefix(), config('app.key')])),
            'pending' => array_values(array_diff(array_keys($files), $ran)),
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
