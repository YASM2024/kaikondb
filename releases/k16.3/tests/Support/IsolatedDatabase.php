<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class IsolatedDatabase
{
    public static function boot(TestCase $test): void
    {
        config([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'cache.default' => 'array',
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'filesystems.default' => 'local',
            'kaikon.TRUSTED_IPS' => ['127.0.0.1'],
            'session.driver' => 'array',
        ]);

        DB::purge('sqlite');
        $test->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertSuccessful();
    }

    public static function userWithRole(string $name, string $code): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->create(['code' => $code, 'name' => $name]));

        return $user;
    }
}

