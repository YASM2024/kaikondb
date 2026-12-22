<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Management\Services\BackupDatabase;
use Management\Services\BackupManager;
use Management\Services\ReleaseManager;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/kaikon-backup-'.bin2hex(random_bytes(8));
    $share = $this->root.'/share';
    foreach (['releases/k16.2', 'share/public/js', 'share/storage/app/private', 'share/storage/app/public', 'share/storage/logs'] as $dir) {
        mkdir($this->root.'/'.$dir, 0700, true);
    }
    file_put_contents($this->root.'/current', "k16.2\n");
    file_put_contents($share.'/.env', 'APP_NAME=synthetic-marker');
    file_put_contents($share.'/public/js/test.js', 'example');
    file_put_contents($share.'/storage/app/private/data.txt', 'sample');
    file_put_contents($share.'/storage/logs/ignore.log', 'ignored');
    mkdir($share.'/config');
    file_put_contents($share.'/config/kaikon.php', '<?php return ["name" => "private-marker"];');
    file_put_contents($share.'/config/kaikon.example.php', 'example');
    $this->share = $share;
    $this->manager = new BackupManager(new BackupDatabase, $share);
    $this->app->instance(BackupManager::class, $this->manager);
    $this->app->instance(ReleaseManager::class, new ReleaseManager($this->root));
    DB::statement('CREATE TABLE migrations (id INTEGER PRIMARY KEY)');
    DB::statement('CREATE TABLE records (id INTEGER PRIMARY KEY, title TEXT)');
    DB::statement("INSERT INTO records VALUES (1, 'sample')");
});

afterEach(function () {
    DB::purge();
    File::deleteDirectory($this->root);
});

test('backup creates a private verified snapshot and list and verify do not create more', function () {
    $this->artisan('kaikon:backup --list')->expectsOutputToContain('ありません')->assertSuccessful();
    $this->artisan('kaikon:backup --verify')->assertFailed();
    $this->artisan('kaikon:backup')->expectsOutputToContain('保存・検証完了')->assertSuccessful();
    [$id] = $this->manager->ids();
    $dir = $this->share.'/backups/'.$id;
    expect(file_get_contents($dir.'/env.enc'))->not->toContain('synthetic-marker')
        ->and(file_get_contents($dir.'/kaikon.enc'))->not->toContain('private-marker')
        ->and($this->manager->savedProjectConfig($id))->toBe(file_get_contents($this->share.'/config/kaikon.php'))
        ->and(file_exists($dir.'/config'))->toBeFalse()
        ->and(file_exists($dir.'/.backup-key'))->toBeFalse()
        ->and(file_exists($dir.'/storage/logs'))->toBeFalse()
        ->and(file_exists($dir.'/storage/app/private/release.lock'))->toBeFalse()
        ->and(file_get_contents($dir.'/storage/app/private/data.txt'))->toBe('sample')
        ->and(file_get_contents($dir.'/public/js/test.js'))->toBe('example')
        ->and($this->manager->verify($id)['database']['tables']['records'])->toBe(1);
    DB::statement('DELETE FROM records');
    $this->artisan('kaikon:backup --list')->expectsOutput($id)->assertSuccessful();
    $this->artisan('kaikon:backup --verify')->assertSuccessful();
    $this->artisan('kaikon:backup --verify '.$id)->assertSuccessful();
    expect($this->manager->ids())->toBe([$id]);
});

test('invalid backup snapshots fail verification', function (string $path, ?string $replacement) {
    $id = $this->manager->create('k16.2');
    $file = $this->share.'/backups/'.$id.'/'.$path;
    $replacement === null ? unlink($file) : file_put_contents($file, $replacement);
    $this->artisan('kaikon:backup --verify '.$id)->assertFailed();
})->with([
    ['kaikon.enc', 'broken'],
    ['kaikon.enc', null],
    ['database.sqlite', 'broken'],
    ['manifest.json', '{}'],
    ['manifest.hmac', 'x'],
    ['public/js/test.js', 'EXAMPLE'],
    ['storage/app/private/data.txt', null],
    ['env.enc', null],
    ['extra.txt', 'unexpected'],
]);

test('missing key blocks both validation and creating another backup', function () {
    $id = $this->manager->create('k16.2');
    unlink($this->share.'/.backup-key');
    $this->artisan('kaikon:backup --verify')->assertFailed();
    $this->artisan('kaikon:backup')->assertFailed();
    expect($this->manager->ids())->toBe([$id])->and(file_exists($this->share.'/.backup-key'))->toBeFalse();
});

test('a failed database check does not publish or leave an unfinished backup', function () {
    DB::statement('DROP TABLE migrations');
    $this->artisan('kaikon:backup')->assertFailed();
    expect(scandir($this->share.'/backups'))->toBe(['.', '..']);
});

test('backup rejects invalid ids and conflicting options', function () {
    $this->artisan('kaikon:backup --verify ../current')->assertFailed();
    $this->artisan('kaikon:backup --verify --list')->assertExitCode(2);
    $this->artisan('kaikon:backup invalid')->assertExitCode(2);
    expect($this->manager->ids())->toBe([]);
});

test('backup and update cannot run together', function () {
    app(ReleaseManager::class)->exclusive(function () {
        $this->artisan('kaikon:backup')->assertFailed();

        return 0;
    });
    expect($this->manager->ids())->toBe([]);
});

test('database verification checks actual row counts independently of file hashes', function () {
    $id = $this->manager->create('k16.2');
    $dir = $this->share.'/backups/'.$id;
    $metadata = $this->manager->verify($id)['database'];
    $metadata['tables']['records']++;
    (new BackupDatabase)->verify($dir, $metadata);
})->throws(RuntimeException::class, 'DB のテーブル一覧または行数が一致しません。');

test('mysql verification counts individual dump rows and detects truncation', function () {
    $sql = "CREATE TABLE `records` (\n  id int\n);\nINSERT INTO `records` VALUES (1);\n";
    $file = $this->share.'/database.sql';
    file_put_contents($file, $sql);
    $meta = ['driver' => 'mysql', 'tables' => ['records' => 1]];
    $database = new BackupDatabase;
    $database->verify($this->share, $meta);
    file_put_contents($file, substr($sql, 0, strpos($sql, 'INSERT')));
    expect(fn () => $database->verify($this->share, $meta))->toThrow(RuntimeException::class);
});

test('a file-backed SQLite snapshot includes committed WAL data and works after the source is removed', function () {
    DB::purge();
    $file = $this->root.'/fixture.sqlite';
    touch($file);
    config(['database.connections.'.config('database.default').'.database' => $file]);
    DB::statement('PRAGMA journal_mode=WAL');
    DB::statement('CREATE TABLE migrations (id INTEGER PRIMARY KEY)');
    DB::statement('INSERT INTO migrations VALUES (1)');
    $id = $this->manager->create('k16.2');
    DB::purge();
    unlink($file);
    expect($this->manager->verify($id)['database']['tables']['migrations'])->toBe(1);
});

test('a foreign key violation prevents publishing a backup', function () {
    DB::statement('PRAGMA foreign_keys=OFF');
    DB::statement('CREATE TABLE links (record_id INTEGER REFERENCES records(id))');
    DB::statement('INSERT INTO links VALUES (99)');
    $this->artisan('kaikon:backup')->assertFailed();
    expect($this->manager->ids())->toBe([]);
});

test('verify all reports damaged and healthy backups independently', function () {
    $first = $this->manager->create('k16.2');
    $second = $this->manager->create('k16.2');
    unlink($this->share.'/backups/'.$first.'/current');
    $this->artisan('kaikon:backup --verify')
        ->expectsOutputToContain($first)
        ->expectsOutputToContain($second)
        ->assertFailed();
    $this->artisan('kaikon:backup --verify '.$second)->assertSuccessful();
});
