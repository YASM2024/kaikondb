<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withEvents(discover: false)
    ->withCommands(array_values(require dirname(__DIR__).'/commands.php'))
    ->withExceptions(function (Exceptions $exceptions) {})
    ->create();

$share = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'share';
$app->useAppPath(dirname(__DIR__).'/Commands');
$app->useEnvironmentPath($share);
$app->usePublicPath($share.DIRECTORY_SEPARATOR.'public');
$app->useStoragePath($share.DIRECTORY_SEPARATOR.'storage');

return $app;
