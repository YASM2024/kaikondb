<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const QUEUE_HEARTBEAT_FILE = 'private/queue/queue-worker-heartbeat.txt';

    public function register(): void
    {
        if (! $this->app->configurationIsCached()) {
            $directory = $this->app->environmentPath().'/config';
            $path = $directory.'/kaikon.php';
            $settings = require (file_exists($path) ? $path : $directory.'/kaikon.example.php');
            $this->app['config']->set('kaikon', $settings);
        }

        $this->app->scoped(\App\Support\Distribution::class);
        $this->useDefaultThemeViewPath();
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(base_path('lang'), 'kaikon');
        $this->loadThemeViews();

        Blade::componentNamespace('App\\View\\Components', 'kaikon');

        // Restore must also detect standard workers, including concurrent processes.
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if ($event->command !== 'queue:work') {
                return;
            }
            $path = storage_path('framework/queue-worker-'.getmypid().'.pid');
            if (file_put_contents($path, (string) getmypid()) === false) {
                throw new \RuntimeException('ワーカーの PID を記録できません。');
            }
            register_shutdown_function(static fn () => @unlink($path));
        });

        $heartbeat = function (): void {
            $path = storage_path('app/'.self::QUEUE_HEARTBEAT_FILE);
            $dir = \dirname($path);
            if (! is_dir($dir)) {
                @mkdir($dir, 0700, true);
            }
            @file_put_contents($path, (string) time(), LOCK_EX);
        };
        $queueEvents = [
            Looping::class,
            JobProcessed::class,
            JobFailed::class,
        ];
        foreach ($queueEvents as $evt) {
            if (class_exists($evt)) {
                Event::listen($evt, $heartbeat);
            }
        }
    }

    public static function defaultThemePath(): string
    {
        return self::themePath('default');
    }

    public static function themePath(string $theme): string
    {
        return base_path('resources'.DIRECTORY_SEPARATOR.'themes'.DIRECTORY_SEPARATOR.$theme);
    }

    /**
     * 選択中のテーマを先に読み、無い画面は default を使う。
     */
    private function loadThemeViews(): void
    {
        $theme = $this->activeThemeId();
        if ($theme !== 'default') {
            $this->loadViewsFrom(self::themePath($theme), 'kaikon');
        }
        $this->loadViewsFrom(self::defaultThemePath(), 'kaikon');
    }

    private function activeThemeId(): string
    {
        $theme = strtolower((string) config('kaikon.theme', 'default'));
        if (! preg_match('/^[a-z0-9_-]+$/', $theme)) {
            return 'default';
        }
        if (! is_dir(self::themePath($theme))) {
            return 'default';
        }

        return $theme;
    }

    /**
     * Laravel 既定の resources/views を、テーマ配下の画面に差し替える。
     */
    private function useDefaultThemeViewPath(): void
    {
        $paths = config('view.paths');
        if (! is_array($paths)) {
            return;
        }

        $legacyPath = base_path('resources'.DIRECTORY_SEPARATOR.'views');
        $themePath = self::defaultThemePath();
        $changed = false;

        foreach ($paths as $index => $path) {
            if (is_string($path) && $this->isSamePath($path, $legacyPath)) {
                $paths[$index] = $themePath;
                $changed = true;
            }
        }

        if ($changed) {
            config(['view.paths' => $paths]);
        }
    }

    private function isSamePath(string $left, string $right): bool
    {
        $normalize = static function (string $path): string {
            return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
        };

        return strcasecmp($normalize($left), $normalize($right)) === 0;
    }
}
