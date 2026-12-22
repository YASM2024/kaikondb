<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Management\Services\BackupDatabase;
use Management\Services\BackupManager;
use Management\Services\ReleaseManager;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

uses(TestCase::class);

function runFixtureRestore(array $answers, array $options = [], bool $interactive = true): CommandTester
{
    $tester = new CommandTester(Artisan::all()['kaikon:restore']);
    $tester->setInputs($answers);
    $tester->execute($options, ['interactive' => $interactive]);

    return $tester;
}

beforeEach(function () {
    $root = $this->root = sys_get_temp_dir().'/kaikon-restore-'.bin2hex(random_bytes(10));
    $share = $this->share = $root.'/share';
    foreach (['public/assets', 'storage/app/private', 'storage/app/public', 'storage/framework', 'database'] as $dir) {
        mkdir("$share/$dir", 0700, true);
    }
    foreach (['k16.1', 'k16.2'] as $version) {
        $dir = "$root/releases/$version";
        mkdir($dir.'/bootstrap/cache', 0700, true);
        mkdir($dir.'/vendor');
        touch($dir.'/vendor/autoload.php');
        touch($dir.'/bootstrap/app.php');
        file_put_contents($dir.'/artisan', <<<'PHP'
<?php
if ($argv[1] === 'kaikon:probe') {
    if (is_file(__DIR__.'/fail')) exit(1);
    echo json_encode(['version'=>basename(__DIR__), 'database'=>'fixture', 'pending'=>[]]);
}
PHP);
    }
    file_put_contents($root.'/artisan', <<<'PHP'
<?php
require __DIR__.'/releases/'.trim(file_get_contents(__DIR__.'/current')).'/artisan';
PHP);
    touch($share.'/storage/framework/down');
    file_put_contents($root.'/current', "k16.1\n");
    file_put_contents($share.'/.env', 'APP_NAME=old');
    file_put_contents($share.'/public/assets/site.js', 'old');
    file_put_contents($share.'/storage/app/private/data.txt', 'old');
    mkdir($share.'/storage/app/kaikon');
    mkdir($share.'/storage/app/private/queue');
    foreach (['kaikon', 'private/queue'] as $dir) {
        file_put_contents($share.'/storage/app/'.$dir.'/queue-worker-heartbeat.txt', '1234');
    }
    file_put_contents($share.'/storage/app/kaikon/queue-worker.pid', '1234');
    $this->backups = new BackupManager(new BackupDatabase, $share);
    $this->app->instance(BackupManager::class, $this->backups);
    $this->app->instance(ReleaseManager::class, new ReleaseManager($root));
    $db = $share.'/database/database.sqlite';
    touch($db);
    config(['database.connections.'.config('database.default').'.database' => $db]);
    DB::statement('PRAGMA journal_mode=WAL');
    DB::statement('CREATE TABLE migrations (id INTEGER PRIMARY KEY)');
    DB::statement('CREATE TABLE records (name TEXT)');
    DB::statement("INSERT INTO records VALUES ('old')");
    mkdir($share.'/config');
    file_put_contents($share.'/config/kaikon.php', '<?php return ["project" => "old"];');
    $this->id = $this->backups->create('k16.1');
    file_put_contents($share.'/config/kaikon.php', '<?php return ["project" => "new"];');
    file_put_contents($share.'/config/kaikon.example.php', 'example');
    unlink($share.'/storage/app/kaikon/queue-worker.pid');
    file_put_contents($root.'/current', "k16.2\n");
    file_put_contents($share.'/.env', 'APP_NAME=new');
    file_put_contents($share.'/public/assets/site.js', 'new');
    unlink($share.'/storage/app/private/data.txt');
    mkdir($share.'/storage/app/public/added');
    file_put_contents($share.'/storage/app/public/added/new.txt', 'new');
    DB::statement("UPDATE records SET name='new'");
    DB::statement('CREATE TABLE added (id INTEGER)');
});

afterEach(function () {
    DB::purge();
    File::deleteDirectory($this->root);
});

test('restore selection replaces data and files and its safety copy can undo the restore', function () {
    $command = runFixtureRestore(['1', 'yes']);
    $this->assertSame(0, $command->getStatusCode(), $command->getDisplay());
    expect(DB::table('records')->value('name'))->toBe('old')
        ->and(DB::getSchemaBuilder()->hasTable('added'))->toBeFalse()
        ->and(file_get_contents($this->share.'/config/kaikon.php'))->toBe('<?php return ["project" => "old"];')
        ->and(file_get_contents($this->share.'/config/kaikon.example.php'))->toBe('example')
        ->and(file_get_contents($this->share.'/.env'))->toBe('APP_NAME=old')
        ->and(file_get_contents($this->share.'/public/assets/site.js'))->toBe('old')
        ->and(file_get_contents($this->share.'/storage/app/private/data.txt'))->toBe('old')
        ->and(is_dir($this->share.'/storage/app/public/added'))->toBeFalse()
        ->and(is_file($this->share.'/storage/framework/down'))->toBeTrue()
        ->and(is_file($this->share.'/storage/app/kaikon/queue-worker.pid'))->toBeFalse()
        ->and(is_file($this->share.'/storage/app/kaikon/queue-worker-heartbeat.txt'))->toBeFalse()
        ->and(is_file($this->share.'/storage/app/private/queue/queue-worker-heartbeat.txt'))->toBeFalse()
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.1');
    $safety = array_values(array_diff($this->backups->ids(), [$this->id]))[0];
    $undo = runFixtureRestore(['yes'], ['id' => $safety]);
    $this->assertSame(0, $undo->getStatusCode(), $undo->getDisplay());
    expect(DB::table('records')->value('name'))->toBe('new')
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.2')
        ->and(file_get_contents($this->share.'/config/kaikon.php'))->toBe('<?php return ["project" => "new"];')
        ->and(file_get_contents($this->share.'/storage/app/public/added/new.txt'))->toBe('new');
});

test('restore preserves current settings for a snapshot without project configuration', function () {
    unlink($this->share.'/config/kaikon.php');
    $id = $this->backups->create('k16.2');
    file_put_contents($this->share.'/config/kaikon.php', '<?php return [];');
    $command = runFixtureRestore(['yes'], ['id' => $id]);
    $this->assertSame(0, $command->getStatusCode(), $command->getDisplay());
    expect(file_get_contents($this->share.'/config/kaikon.php'))->toBe('<?php return [];');
});

test('restore recreates missing project configuration', function () {
    unlink($this->share.'/config/kaikon.php');
    unlink($this->share.'/config/kaikon.example.php');
    rmdir($this->share.'/config');
    $command = runFixtureRestore(['yes'], ['id' => $this->id]);
    $this->assertSame(0, $command->getStatusCode(), $command->getDisplay());
    expect(file_get_contents($this->share.'/config/kaikon.php'))->toBe('<?php return ["project" => "old"];');
});

test('check only and cancellation do not create backups or change live data', function () {
    $this->artisan("kaikon:restore --check $this->id")->assertSuccessful();
    expect(runFixtureRestore(['no'], ['id' => $this->id])->getStatusCode())->toBe(0)
        ->and(runFixtureRestore([], ['id' => $this->id], false)->getStatusCode())->toBe(1)
        ->and($this->backups->ids())->toBe([$this->id])
        ->and(DB::table('records')->value('name'))->toBe('new');
});

test('restore stops before writing on failed preconditions', function (string $case) {
    match ($case) {
        'maintenance' => unlink($this->share.'/storage/framework/down'),
        'standard-worker' => touch($this->share.'/storage/framework/queue-worker-123.pid'),
        'worker' => touch($this->share.'/storage/app/kaikon/queue-worker.pid'),
        'hot' => touch($this->share.'/public/hot'),
        'key' => unlink($this->share.'/.backup-key'),
        'tamper' => file_put_contents($this->share.'/backups/'.$this->id.'/current', 'k16.3'),
        'db' => file_put_contents($this->share.'/.env', 'DB_DATABASE=another.sqlite'),
        'release' => unlink($this->root.'/releases/k16.1/artisan'),
        'id' => $this->id = '../current',
    };
    expect(runFixtureRestore(['yes'], ['id' => $this->id])->getStatusCode())->toBe(1)
        ->and(DB::table('records')->value('name'))->toBe('new')
        ->and($this->backups->ids())->toHaveCount(1);
})->with(['maintenance', 'standard-worker', 'worker', 'hot', 'key', 'tamper', 'db', 'release', 'id']);

test('failed safety backup prevents overwriting files and the database', function () {
    DB::statement('DROP TABLE migrations');
    $command = runFixtureRestore(['yes'], ['id' => $this->id]);
    expect($command->getStatusCode())->toBe(1)
        ->and($this->backups->ids())->toBe([$this->id])
        ->and(DB::table('records')->value('name'))->toBe('new')
        ->and(file_get_contents($this->share.'/public/assets/site.js'))->toBe('new');
});

test('failure of the new CLI after switching restores all previous state', function () {
    touch($this->root.'/releases/k16.1/fail');
    $result = runFixtureRestore(['yes'], ['id' => $this->id]);
    expect($result->getStatusCode())->toBe(1)
        ->and($result->getDisplay())->toContain('退避データに戻しました')
        ->and(DB::table('records')->value('name'))->toBe('new')
        ->and(file_get_contents($this->share.'/.env'))->toBe('APP_NAME=new')
        ->and(file_get_contents($this->share.'/public/assets/site.js'))->toBe('new')
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.2')
        ->and(is_file($this->share.'/storage/framework/down'))->toBeTrue();
});

test('restore honours the release lock', function () {
    app(ReleaseManager::class)->exclusive(function () {
        $command = runFixtureRestore(['yes'], ['id' => $this->id]);
        expect($command->getStatusCode())->toBe(1)
            ->and($command->getDisplay())->toContain('別のリリース操作')
            ->and($this->backups->ids())->toHaveCount(1);

        return 0;
    });
});
