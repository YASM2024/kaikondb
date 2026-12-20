<?php

uses(Tests\TestCase::class);

test('SQLite resolves bare filenames in the shared database directory only', function (string $value, bool $shared) {
    $env = $_ENV;
    $server = $_SERVER;
    try {
        $_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = $value;
        $connections = (require config_path('database.php'))['connections'];
        $expected = $shared ? app()->environmentPath().'/database/'.$value : $value;
        expect($connections['sqlite']['database'])->toBe($expected)
            ->and($connections['mysql']['database'])->toBe($value);
    } finally {
        $_ENV = $env;
        $_SERVER = $server;
    }
})->with([
    ['database.sqlite', true],
    ['custom.sqlite', true],
    ['C:/data/custom.sqlite', false],
    ['C:\\data\\custom.sqlite', false],
    ['\\\\server\\share\\custom.sqlite', false],
    ['/srv/data/custom.sqlite', false],
    [':memory:', false],
]);
