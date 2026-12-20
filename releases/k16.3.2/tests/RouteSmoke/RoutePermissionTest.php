<?php

declare(strict_types=1);

namespace Tests\RouteSmoke;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class RoutePermissionTest extends TestCase
{
    public function createApplication()
    {
        // Test every optional section even when the local installation hides some.
        $server = $_SERVER;
        $env = $_ENV;
        try {
            foreach (['PHOTOS', 'LITERATURES', 'SPECIMENS', 'INVENTORY'] as $key) {
                $_SERVER[$key] = $_ENV[$key] = '1';
            }

            return parent::createApplication();
        } finally {
            $_SERVER = $server;
            $_ENV = $env;
        }
    }

    public function test_registered_methods_and_role_permissions(): void
    {
        config(['kaikon.TRUSTED_IPS' => ['127.0.0.1'], 'session.driver' => 'array']);
        $table = [];
        $lines = file(__DIR__.'/permissions.tsv', FILE_IGNORE_NEW_LINES);
        foreach (array_slice($lines, 1) as $line) {
            [$methods, $uri, $roles, $middleware, $action] = explode("\t", $line);
            foreach (explode('|', $methods) as $method) {
                $key = "$method $uri";
                $this->assertArrayNotHasKey($key, $table);
                $table[$key] = [$roles, $middleware, $action];
            }
        }

        $actors = ['guest' => null];
        foreach (['U' => 'User', 'M' => 'Moderator', 'D' => 'Developer', 'A' => 'Administrator',
            'none' => null, 'unverified' => 'Administrator'] as $code => $name) {
            $user = User::factory()->make(['email_verified_at' => $code === 'unverified' ? null : now()]);
            $user->setRelation('roles', collect($name ? [Role::make(['name' => $name])] : []));
            $actors[$code] = $user;
        }

        // Register the application's HTTP middleware aliases before resolving guards.
        app(\Illuminate\Contracts\Http\Kernel::class);
        $router = app('router');
        foreach ($router->getRoutes() as $route) {
            $this->assertNull($route->getDomain(), 'Add domain to the permission table before registering domain routes.');
            $stack = $route->gatherMiddleware();
            $guards = array_intersect($stack, ['auth', 'guest', 'filterIp', 'verified',
                'isUser', 'isModerator', 'isDeveloper', 'isAdministrator', 'canManageContent']);
            $pipes = $router->resolveMiddleware(array_values($guards), $route->excludedMiddleware());
            foreach ($route->methods() as $method) {
                $key = $method.' '.$route->uri();
                $this->assertArrayHasKey($key, $table, "Missing permission: $key");
                [$roles, $middleware, $action] = $table[$key];
                unset($table[$key]);
                $this->assertSame($middleware, implode(';', $stack), $key);
                $this->assertSame($action, str_replace('App\\Http\\Controllers\\', '', $route->getActionName()), $key);
                if ($roles === 'framework') {
                    $this->assertContains($route->uri(), ['up', 'storage/{path}']);
                    continue;
                }

                foreach ($actors as $actor => $user) {
                    Auth::forgetGuards();
                    if ($user) {
                        $this->actingAs($user);
                    }
                    $allowed = match ($roles) {
                        'all' => true,
                        'guest' => $actor === 'guest',
                        'signed-in' => $user !== null,
                        'verified' => $user !== null && $actor !== 'unverified',
                        'A', 'D', 'D,A', 'M,D,A' => in_array($actor, explode(',', $roles), true),
                    };
                    $request = Request::create('/'.ltrim($route->uri(), '/'), $method, [], [], [], ['HTTP_ACCEPT' => 'application/json']);
                    $request->setUserResolver(fn () => Auth::user());
                    $request->setRouteResolver(fn () => $route);
                    $expected = match (true) {
                        $allowed => 204,
                        $actor === 'guest' => 401,
                        $roles === 'guest' => 302,
                        default => 403,
                    };
                    $this->assertSame($expected, $this->accessStatus($request, $pipes), "$key ($actor)");
                }
            }
        }
        $this->assertSame([], array_keys($table), 'Removed routes still in permission table');
    }

    private function accessStatus(Request $request, array $pipes): int
    {
        // No controller side effects: actual resource operations are tested separately.
        try {
            return app(Pipeline::class)->send($request)->through($pipes)
                ->then(fn () => response()->noContent())->getStatusCode();
        } catch (AuthenticationException) {
            return 401;
        } catch (HttpExceptionInterface $e) {
            return $e->getStatusCode();
        }
    }
}
