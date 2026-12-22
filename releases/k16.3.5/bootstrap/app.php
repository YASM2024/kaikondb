<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\BlockBadUserAgent::class,
            \App\Http\Middleware\EnforceIdleTimeout::class,
            \App\Http\Middleware\EnsureAccountCanAuthenticate::class,
        ]);
        $middleware->alias([
            'filterIp' => \App\Http\Middleware\FilterByWhitelistIp::class,
            'isUser' => \App\Http\Middleware\EnsureUserIsTheUser::class,
            'isModerator' => \App\Http\Middleware\EnsureUserIsModerator::class,
            'isDeveloper' => \App\Http\Middleware\EnsureUserIsDeveloper::class,
            'canManageContent' => \App\Http\Middleware\EnsureCanManageContent::class,
            'isAdministrator' => \App\Http\Middleware\EnsureUserIsAdministrator::class,
            'sectionAvailable' => \App\Http\Middleware\EnsureSectionAvailable::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

$share = dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'share';
$app->useEnvironmentPath($share);
$app->usePublicPath($share.DIRECTORY_SEPARATOR.'public');
$app->useStoragePath($share.DIRECTORY_SEPARATOR.'storage');

return $app;
