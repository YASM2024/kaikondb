<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KaikonAppProbe extends Command
{
    protected $signature = 'kaikon-app:probe';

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
        if (! is_file(public_path('hot'))) {
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
            foreach (['resources/css/app.css', 'resources/js/app.js'] as $entry) {
                $file = $manifest[$entry]['file'] ?? null;
                if (! $file || ! is_file(public_path('build/'.$file))) {
                    throw new RuntimeException("公開ファイルがありません。$entry");
                }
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
            'free_mb' => (int) (disk_free_space(base_path()) / 1048576),
            'database' => hash('sha256', serialize([$connection->getDriverName(), $config['host'] ?? null,
                $config['port'] ?? null, $database, $connection->getTablePrefix(), config('app.key')])),
            'pending' => array_values(array_diff(array_keys($files), $ran)),
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
