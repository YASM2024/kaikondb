<?php

namespace App\Providers;

use App\Auth\SoftDeleteAwareUserProvider;
use App\Listeners\AssignDefaultUserRole;
use App\Listeners\LogFailedLogin;
use App\Listeners\LogUserLogin;
use App\Listeners\LogUserLogout;
use App\Listeners\RecordLoginFailure;
use App\Listeners\RejectIneligibleLogin;
use App\Listeners\ResetLoginFailureCount;
use App\Listeners\SendLoginNotification;
use App\Models\User;
use App\Support\KaikonLoginNotificationContext;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Laravel Breeze のコントローラはそのまま使い、Kaikon 固有の認証処理だけをここで足す。
 */
class KaikonAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['auth.providers.users' => [
            'driver' => 'softdelete',
            'model' => User::class,
        ]]);

        $this->app->afterResolving('auth', function ($auth): void {
            if (method_exists($auth, 'provider')) {
                $auth->provider('softdelete', function ($app, array $config) {
                    return new SoftDeleteAwareUserProvider($app['hash'], $config['model']);
                });
            }
        });

        $this->app->scoped(KaikonLoginNotificationContext::class, fn (): KaikonLoginNotificationContext => new KaikonLoginNotificationContext);
    }

    public function boot(): void
    {
        $this->registerBreezeViewFallback();

        User::creating(function (User $user): void {
            if ($user->is_active === null) {
                $user->is_active = 1;
            }
        });

        Event::listen(Attempting::class, RejectIneligibleLogin::class);
        Event::listen(Failed::class, RecordLoginFailure::class);
        if ((int) config('kaikon.FEATURES.listeners.log_failed_login', 1) === 1) {
            Event::listen(Failed::class, LogFailedLogin::class);
        }

        Event::listen(Login::class, LogUserLogin::class);
        Event::listen(Login::class, ResetLoginFailureCount::class);
        Event::listen(Login::class, SendLoginNotification::class);

        if ((int) config('kaikon.FEATURES.listeners.log_user_logout', 1) === 1) {
            Event::listen(Logout::class, LogUserLogout::class);
        }

        Event::listen(Verified::class, AssignDefaultUserRole::class);
    }

    /**
     * Breeze は view('auth.login') のように名前空間なしで画面を探す。
     * アプリ本体の画面パスはテーマに差し替え済みなので、認証画面だけ resources/views を後段に足す。
     */
    private function registerBreezeViewFallback(): void
    {
        $legacy = resource_path('views');
        $paths = config('view.paths');
        if (! is_array($paths)) {
            return;
        }

        foreach ($paths as $path) {
            if (is_string($path) && $this->isSamePath($path, $legacy)) {
                return;
            }
        }

        view()->addLocation($legacy);
    }

    private function isSamePath(string $left, string $right): bool
    {
        $normalize = static function (string $path): string {
            return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
        };

        return strcasecmp($normalize($left), $normalize($right)) === 0;
    }
}
