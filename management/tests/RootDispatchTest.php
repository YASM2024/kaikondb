<?php

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class);

test('the real root CLI boots management without consulting the broken release', function () {
    $root = sys_get_temp_dir().'/kaikon-cli-'.bin2hex(random_bytes(8));
    try {
        foreach (['management/vendor', 'management/config', 'management/bootstrap/cache', 'share/backups',
            'share/storage/logs', 'releases/k17.0'] as $dir) {
            mkdir("$root/$dir", 0700, true);
        }
        copy(dirname(base_path()).'/artisan', "$root/artisan");
        foreach (['commands.php', 'artisan', 'bootstrap/app.php', 'bootstrap/providers.php', 'config/database.php'] as $file) {
            copy(base_path($file), "$root/management/$file");
        }
        file_put_contents("$root/management/vendor/autoload.php", '<?php return require '.var_export(base_path('vendor/autoload.php'), true).';');
        file_put_contents("$root/release.php", '<?php exit(42);');
        file_put_contents("$root/current", "k17.0\n");
        $run = function (array $args) use ($root) {
            $process = new Process([PHP_BINARY, "$root/artisan", ...$args], $root.'/share', [
                'APP_ENV' => getenv('APP_ENV'),
                'DB_CONNECTION' => getenv('DB_CONNECTION'),
                'DB_DATABASE' => getenv('DB_DATABASE'),
                'DB_URL' => getenv('DB_URL'),
            ]);
            $process->run();

            return $process;
        };
        $version = $run(['--no-ansi', 'kaikon:version']);
        $this->assertSame(0, $version->getExitCode(), $version->getOutput().$version->getErrorOutput());
        expect($version->getOutput())->toContain('k17.0')->toContain('artisan がありません');
        expect($run(['kaikon:backup', '--list'])->getOutput())->toContain('バックアップはありません');
        foreach (['kaikon:admin', 'kaikon:update', 'kaikon:rollback', 'kaikon:restore'] as $name) {
            expect($run(['help', $name])->getExitCode())->toBe(0);
        }
        expect($run(['migrate:status'])->getExitCode())->toBe(42);
    } finally {
        File::deleteDirectory($root);
    }
});
