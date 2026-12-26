<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Management\Services\ReleaseManager;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/kaikon-release-'.bin2hex(random_bytes(8));
    $root = $this->root;
    mkdir($root.'/share/storage/app/private', 0777, true);
    file_put_contents($root.'/current', "k16.1\n");
    file_put_contents($root.'/artisan', <<<'PHP'
<?php
if (is_file(__DIR__.'/fail')) exit(1);
require __DIR__.'/releases/'.trim(file_get_contents(__DIR__.'/current')).'/artisan';
PHP);
    foreach (['k16.1', 'k16.2'] as $version) {
        $dir = "$root/releases/$version";
        mkdir($dir.'/bootstrap/cache', 0777, true);
        mkdir($dir.'/vendor');
        touch($dir.'/bootstrap/app.php');
        touch($dir.'/vendor/autoload.php');
        file_put_contents($dir.'/artisan', <<<'PHP'
<?php
if ($argv[1] === 'kaikon:probe') {
    echo json_encode([
        'version' => basename(__DIR__),
        'database' => is_file(__DIR__.'/other') ? 'other' : (is_file(__DIR__.'/fingerprint') ? file_get_contents(__DIR__.'/fingerprint') : 'test'),
        'pending' => is_file(__DIR__.'/pending') ? ['add_column'] : [],
    ]);
    exit;
}
file_put_contents(__DIR__.'/actions', $argv[1]."\n", FILE_APPEND);
if ($argv[1] === 'migrate') unlink(__DIR__.'/pending');
if ($argv[1] === 'queue:restart' && is_file(__DIR__.'/fail-restart')) exit(1);
PHP);
    }
    $this->app->instance(ReleaseManager::class, new ReleaseManager($root));
});

afterEach(function () {
    File::deleteDirectory($this->root);
});

function releaseCommand(string $name, array $answers = [], array $options = []): CommandTester
{
    $tester = new CommandTester(Artisan::all()['kaikon:'.$name]);
    $tester->setInputs($answers);
    $tester->execute($options);

    return $tester;
}

test('versions are sorted numerically and only valid directories are listed', function () {
    mkdir($this->root.'/releases/k16.10');
    mkdir($this->root.'/releases/k16.bad');
    $output = releaseCommand('version')->getDisplay();
    expect($output)->toContain('稼働版: k16.1')->not->toContain('k16.bad')
        ->and(strpos($output, 'k16.10'))->toBeLessThan(strpos($output, 'k16.2'));
});

test('check lists pending changes without applying them or switching', function () {
    touch($this->root.'/releases/k16.2/pending');
    $command = releaseCommand('update', [], ['--check' => true]);
    expect($command->getStatusCode())->toBe(0)
        ->and($command->getDisplay())->toContain('add_column')
        ->and(file_exists($this->root.'/releases/k16.2/actions'))->toBeFalse()
        ->and(file_get_contents($this->root.'/current'))->toBe("k16.1\n");
});

test('update and rollback run the selected artisan and record history', function () {
    $build = $this->root.'/share/public/build';
    foreach (['k16.1', 'k16.2'] as $version) {
        mkdir("$build/$version/assets", 0777, true);
        touch("$build/$version/assets/app.js");
    }
    $sourceBuild = $this->root.'/releases/k16.2/public/build';
    mkdir($sourceBuild, 0777, true);
    touch($sourceBuild.'/distribution.json');

    touch($this->root.'/releases/k16.2/pending');
    $update = releaseCommand('update', ['1', 'yes', 'yes', 'yes']);
    $this->assertSame(0, $update->getStatusCode(), $update->getDisplay());
    expect(trim(file_get_contents($this->root.'/current')))->toBe('k16.2')
        ->and(is_file("$build/k16.1/assets/app.js"))->toBeTrue()
        ->and(file($this->root.'/releases/k16.2/actions', FILE_IGNORE_NEW_LINES))->toBe(['config:cache', 'migrate', 'queue:restart']);
    $rollback = releaseCommand('rollback', ['1', 'yes', 'yes']);
    $this->assertSame(0, $rollback->getStatusCode(), $rollback->getDisplay());
    expect(trim(file_get_contents($this->root.'/current')))->toBe('k16.1')
        ->and(is_file("$build/k16.1/assets/app.js"))->toBeTrue()
        ->and(file_exists("$build/k16.2"))->toBeFalse()
        ->and(is_file($sourceBuild.'/distribution.json'))->toBeTrue()
        ->and(file_get_contents($this->root.'/releases/k16.1/actions'))->not->toContain('migrate')
        ->and(file($this->root.'/share/storage/app/private/releases.log'))->toHaveCount(2);
});

test('rollback keeps the previous build when a required step fails', function (string $failure, string $current) {
    file_put_contents($this->root.'/current', "k16.2\n");
    $build = $this->root.'/share/public/build/k16.2';
    mkdir($build, 0777, true);
    touch($build.'/distribution.json');
    touch($this->root.'/'.$failure);

    $command = releaseCommand('rollback', ['1', 'yes', 'yes']);
    expect($command->getStatusCode())->toBe(1)
        ->and(trim(file_get_contents($this->root.'/current')))->toBe($current)
        ->and(is_file($build.'/distribution.json'))->toBeTrue();
})->with([
    'root startup check' => ['fail', 'k16.2'],
    'queue restart notification' => ['releases/k16.1/fail-restart', 'k16.1'],
]);

test('cancelling confirmation keeps current unchanged', function () {
    expect(releaseCommand('update', ['1', 'yes', 'no'])->getStatusCode())->toBe(0)
        ->and(file_exists($this->root.'/releases/k16.2/actions'))->toBeFalse()
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.1');
});

test('failed root verification restores the old version', function () {
    touch($this->root.'/fail');
    $command = releaseCommand('update', ['1', 'yes', 'yes']);
    expect($command->getStatusCode())->toBe(1)
        ->and($command->getDisplay())->toContain('戻しました')
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.1');
});

test('an incompatible database blocks update', function () {
    touch($this->root.'/releases/k16.2/other');
    expect(releaseCommand('update', ['1'])->getStatusCode())->toBe(1)
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.1');
});

test('concurrent release operations are rejected', function () {
    $result = app(ReleaseManager::class)->exclusive(fn () => releaseCommand('update', ['1'])->getStatusCode());
    expect($result)->toBe(1);
});

test('no earlier version is handled without changing current', function () {
    expect(releaseCommand('rollback')->getDisplay())->toContain('切り戻せる旧版はありません');
});

test('an incomplete release fails preflight', function () {
    unlink($this->root.'/releases/k16.2/vendor/autoload.php');
    expect(releaseCommand('update', [], ['--check' => true])->getStatusCode())->toBe(1);
});

test('app probe works directly and through root artisan', function () {
    $dir = $this->root.'/releases/k16.1';
    mkdir($dir.'/app/Console/Commands', 0700, true);
    touch($dir.'/app/Console/Commands/KaikonAppProbe.php');
    file_put_contents($dir.'/artisan', <<<'PHP'
<?php
if ($argv[1] !== 'kaikon-app:probe') exit(1);
echo json_encode(['version' => 'k16.1', 'database' => 'test', 'pending' => []]);
PHP);
    foreach ([false, true] as $viaRoot) {
        expect(app(ReleaseManager::class)->check('k16.1', $viaRoot)['version'])->toBe('k16.1');
    }
});

test('a reinstalled legacy release still supports the former version probe', function () {
    $dir = $this->root.'/releases/k16.1';
    mkdir($dir.'/app/Console/Commands', 0700, true);
    touch($dir.'/app/Console/Commands/KaikonVersion.php');
    file_put_contents($dir.'/artisan', <<<'PHP'
<?php
if ($argv[1] !== 'kaikon:version' || $argv[2] !== '--probe') exit(1);
echo json_encode(['version' => 'k16.1', 'database' => 'test', 'pending' => []]);
PHP);
    expect(app(ReleaseManager::class)->check('k16.1')['version'])->toBe('k16.1');
});
test('rollback survives a release with a missing autoloader and still checks shared settings', function () {
    file_put_contents($this->root.'/current', "k16.2\n");
    unlink($this->root.'/releases/k16.2/vendor/autoload.php');
    $blocked = releaseCommand('rollback', ['1']);
    expect($blocked->getStatusCode())->toBe(1)
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.2');
    file_put_contents($this->root.'/releases/k16.1/fingerprint', app(ReleaseManager::class)->sharedDatabaseFingerprint());
    $command = releaseCommand('rollback', ['1', 'yes', 'yes']);
    $this->assertSame(0, $command->getStatusCode(), $command->getDisplay());
    expect(trim(file_get_contents($this->root.'/current')))->toBe('k16.1');
});

test('bundle check is read only and failed publication blocks migration and switch', function () {
    $dir = $this->root.'/releases/k16.3.3';
    rename($this->root.'/releases/k16.2', $dir);
    mkdir($dir.'/app/Console/Commands', 0777, true);
    touch($dir.'/app/Console/Commands/KaikonAppProbe.php');
    file_put_contents($dir.'/artisan', <<<'PHP'
<?php
if (in_array('--publish=test', $argv, true)) {
    touch(__DIR__.'/attempted');
    exit(1);
}
if ($argv[1] !== 'kaikon-app:probe' || !in_array('--bundle', $argv, true)) exit(1);
echo json_encode(['version'=>'k16.3.3', 'database'=>'test', 'pending'=>['add_column'], 'bundle'=>'test']);
PHP);
    expect(releaseCommand('update', [], ['--check'=>true])->getStatusCode())->toBe(0)
        ->and(file_exists($dir.'/attempted'))->toBeFalse();
    expect(releaseCommand('update', ['1','yes','yes','yes'])->getStatusCode())->toBe(1)
        ->and(file_exists($dir.'/attempted'))->toBeTrue()
        ->and(trim(file_get_contents($this->root.'/current')))->toBe('k16.1');
});
