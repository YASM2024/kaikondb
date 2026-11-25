<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\Notifications\VerifyEmail;

use App\Models\User;
use App\Models\Role;
use App\Models\RoleUser;


class KaikonInit extends Command
{
    protected $signature = 'kaikon:init
        {--no-queue-worker : email_queue=1 のときでも queue worker を起動しない}';

    protected $description = 'システムを初期化します。';

    public function handle(): int
    {
        $this->initializeAdministrator();
        $this->startQueueWorker();

        return self::SUCCESS;
    }

    private function initializeAdministrator(): void
    {
        $roleNames = ['Administrator', 'Developer', 'Moderator', 'User'];
        $roles = Role::whereIn('name', $roleNames)->pluck('id', 'name');

        $missingRoles = array_diff($roleNames, $roles->keys()->toArray());

        if (!empty($missingRoles)) {
            $this->error("ERROR: 以下のロールが存在しません: " . implode(', ', $missingRoles) . "。先にマイグレーションを行ってください。");
            return;
        }

        $this->info("INFO: 管理者ユーザ初期化を行います。");

        $administrator = config('kaikon.Administrator');
        $email = config('kaikon.Email');
        $password = Str::password(12);

        if (RoleUser::where('role_id', $roles['Administrator'])->exists() &&
            ! $this->confirm('既に登録されている管理者ユーザは削除されます。本当に実行してよろしいですか?')) {
            $this->info('INFO: キャンセルされました。');
            return;
        }

        DB::beginTransaction();

        try {
            // 既存管理者がいる場合、ユーザーを削除して作り直す（確認済み）
            $existing = User::where('email', $email)->first();
            if ($existing !== null) {
                RoleUser::where('user_id', $existing->id)->delete();
                $existing->forceDelete();
            }

            $user = User::create([
                'name' => $administrator,
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => 1,
                'login_failed' => 0,
                // 再実行でも必ず未認証スタートにする（認証メールを毎回出すため）
                'email_verified_at' => null,
            ]);

            // 関連ロールの削除
            RoleUser::where('user_id', $user->id)->delete();

            // 関連ロールの登録
            foreach ($roles as $roleId) {
                RoleUser::create([
                    'user_id' => $user->id,
                    'role_id' => $roleId,
                ]);
            }

            DB::commit();
            $this->info("INFO: 管理者ユーザ [{$administrator}] の初期化に成功しました。\n      初期パスワードは [{$password}] です。\nログインのうえ、パスワード変更を行ってください。");

            // 初期設定（再実行含む）では認証メールを即時送信する（email_queue=1 でもキューに積まない）
            try {
                if ($user instanceof MustVerifyEmail) {
                    $user->notifyNow(new VerifyEmail());
                    $this->info('INFO: 認証メールを即時送信しました（初期設定）。');
                }
            } catch (\Throwable $mailEx) {
                $this->warn('WARN: 認証メールの即時送信に失敗しました。メール設定をご確認ください。');
                $this->line($mailEx->getMessage());
            }

        } catch (\Exception $ex) {
            DB::rollBack();
            $this->error("ERROR: 処理に失敗しました。エラーは以下のとおりです。");
            $this->line($ex->getMessage());
        }
    }

    /**
     * メールがキュー送信設定の場合のみ、初期設定用に worker を回す（ジョブが空になったら終了）。
     */
    private function startQueueWorker(): void
    {
        if ((int) config('kaikon.FEATURES.jobs.email_queue', 0) !== 1) {
            return;
        }
        if ((bool) $this->option('no-queue-worker') === true) {
            return;
        }

        $artisanPath = base_path('artisan');
        if (!is_string($artisanPath) || !is_file($artisanPath)) {
            $this->warn('WARN: artisan が見つからないため、queue worker を起動できませんでした。');
            return;
        }

        $php = defined('PHP_BINARY') ? PHP_BINARY : 'php';
        $args = [
            $php,
            $artisanPath,
            'kaikon:queue-work',
            '--stop-when-empty',
            '--sleep=1',
            '--tries=3',
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = 'cmd /c start "" /B ' . implode(' ', array_map('escapeshellarg', $args));
            @pclose(@popen($cmd, 'r'));
            $this->info('INFO: queue worker をバックグラウンド起動しました（ジョブが空になったら終了します）。');
            return;
        }

        $cmd = implode(' ', array_map('escapeshellarg', $args)) . ' > /dev/null 2>&1 &';
        @exec($cmd);
        $this->info('INFO: queue worker をバックグラウンド起動しました（ジョブが空になったら終了します）。');
    }
}
