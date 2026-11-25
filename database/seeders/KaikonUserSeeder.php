<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KaikonUserSeeder extends Seeder
{
    public function run(): void
    {
        $roleIds = Role::query()->pluck('id', 'name');
        $required = ['Administrator', 'Developer', 'Moderator', 'User'];
        $missing = array_values(array_diff($required, $roleIds->keys()->all()));

        if ($missing !== []) {
            throw new \RuntimeException(
                'roles テーブルに '.implode(', ', $missing).' がありません。先に KaikonRoleSeeder を実行してください。'
            );
        }

        Profile::query()->firstOrCreate(
            ['user_id' => -1],
            [
                'show_name' => '未設定',
                'description' => '自己紹介文がありません',
                'icon' => 'anonymousIcon.svg',
            ]
        );

        $password = Hash::make('password');

        $users = [
            [
                'name' => (string) config('kaikon.Administrator', 'システム管理者'),
                'email' => (string) config('kaikon.Email', 'admin@example.com'),
                'roles' => $required,
            ],
            [
                'name' => 'モデレーター',
                'email' => 'moderator@example.com',
                'roles' => ['Moderator', 'User'],
            ],
            [
                'name' => '一般ユーザー',
                'email' => 'user@example.com',
                'roles' => ['User'],
            ],
        ];

        foreach ($users as $row) {
            $user = User::query()->firstOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'password' => $password,
                    'is_active' => 1,
                    'login_failed' => 0,
                ]
            );

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            foreach ($row['roles'] as $roleName) {
                RoleUser::query()->firstOrCreate([
                    'user_id' => $user->id,
                    'role_id' => $roleIds[$roleName],
                ]);
            }

            Profile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'show_name' => $user->name,
                    'description' => '自己紹介文がありません',
                    'icon' => 'anonymousIcon.svg',
                ]
            );
        }

        $this->command?->info('KaikonUserSeeder: ログインパスワードは password です。');
    }
}
