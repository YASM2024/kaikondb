<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class KaikonInit extends Command
{
    private const ADMIN_ROLES = ['Administrator', 'Developer', 'Moderator', 'User'];

    protected $signature = 'kaikon:admin
        {--recover : 既存の管理者を無効化し、新しい管理者を登録する}
        {--no-queue-worker : email_queue=1 のときでも queue worker を起動しない}';

    protected $description = '初期管理者を登録します。--recover で既存の管理者を交代できます。';

    public function handle(): int
    {
        try {
            return $this->option('recover') ? $this->recoverAdministrator() : $this->initializeAdministrator();
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());
        } catch (Throwable) {
            $this->error('処理に失敗しました。データベースとアプリケーションの設定を確認してください。');
        }

        return self::FAILURE;
    }

    private function initializeAdministrator(): int
    {
        $email = trim((string) config('kaikon.Email'));
        $password = Str::password(16);

        $user = DB::transaction(function () use ($email, $password) {
            $roles = $this->lockAdministratorRoles();
            if (RoleUser::where('role_id', $roles['Administrator'])->exists()) {
                throw ValidationException::withMessages(['administrator' => '管理者は登録済みです。強制変更には --recover を指定してください。']);
            }

            $this->validateNewEmail($email);

            return $this->createAdministrator($roles, $email, $password, false);
        });

        $this->info('管理者の初期化が完了しました。');
        $this->output->writeln('パスワード: '.$password, OutputInterface::OUTPUT_RAW);
        try {
            $user->notifyNow(new VerifyEmail());
            $this->info('認証メールを送信しました。');
        } catch (Throwable) {
            $this->warn('認証メールの送信に失敗しました。メール設定を確認してください。');
        }
        $this->startQueueWorker();

        return self::SUCCESS;
    }

    private function recoverAdministrator(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('管理者の強制変更は対話モードで実行してください。');

            return self::FAILURE;
        }

        $administrators = $this->activeAdministrators()->orderBy('id')->get(['id', 'name', 'email']);
        if ($administrators->isEmpty()) {
            $this->error('有効な管理者がいません。');

            return self::FAILURE;
        }

        $this->info('現在有効な管理者');
        $this->table(['ID', '名前', 'メールアドレス'], $administrators->map(fn (User $user) => [
            $user->id,
            $this->consoleText($user->name),
            $this->consoleText($user->email),
        ])->all());

        $ids = array_values(array_unique(array_map('trim', explode(',', (string) $this->ask('無効化する管理者の ID（複数の場合はカンマ区切り）')))));
        $selected = $administrators->filter(fn (User $user) => in_array((string) $user->id, $ids, true))->keyBy('id');
        if ($selected->count() !== count($ids)) {
            $this->error('一覧に表示された管理者の ID を指定してください。');

            return self::FAILURE;
        }

        $email = trim((string) $this->ask('新しい管理者のメールアドレス'));
        $this->validateNewEmail($email);
        if (! $this->verifyRecoveryEmail($email)) {
            return self::FAILURE;
        }

        $this->info('メールアドレスを確認しました。');
        $names = $selected->map(fn (User $user) => $user->id.': '.$this->consoleText($user->name))->implode('、');
        $this->line($names.' を無効化し、'.$this->consoleText($email).' を管理者として登録します。');
        if (! $this->confirm('実行しますか？')) {
            $this->info('キャンセルしました。');

            return self::FAILURE;
        }

        $password = Str::password(16);
        DB::transaction(function () use ($selected, $email, $password) {
            $roles = $this->lockAdministratorRoles();
            $accounts = $this->activeAdministrators()->whereKey($selected->modelKeys())->orderBy('id')->lockForUpdate()->get();
            if ($accounts->count() !== $selected->count()
                || $accounts->contains(fn (User $user) => $selected->get($user->id)?->email !== $user->email)) {
                throw ValidationException::withMessages(['administrator' => '管理者の状態が変更されました。最初からやり直してください。']);
            }

            $this->validateNewEmail($email);
            $this->createAdministrator($roles, $email, $password, true);

            foreach ($accounts as $account) {
                $account->forceFill(['is_active' => 0, 'remember_token' => null])->save();
                $account->roles()->detach();
                Password::deleteToken($account);
            }
            if (config('session.driver') === 'database'
                && (config('session.connection') ?? config('database.default')) === config('database.default')) {
                DB::table(config('session.table'))->whereIn('user_id', $accounts->modelKeys())->delete();
            }
        });

        $this->info('管理者の強制変更が完了しました。');
        $this->output->writeln('パスワード: '.$password, OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }

    private function activeAdministrators(): Builder
    {
        return User::query()->where('is_active', 1)
            ->whereHas('roles', fn (Builder $query) => $query->where('name', 'Administrator'));
    }

    private function lockAdministratorRoles(): Collection
    {
        $roles = Role::query()->whereIn('name', self::ADMIN_ROLES)->orderBy('id')->lockForUpdate()->pluck('id', 'name');
        if ($roles->count() !== count(self::ADMIN_ROLES)) {
            throw ValidationException::withMessages(['administrator' => '必要なロールがありません。先に初期データを登録してください。']);
        }

        return $roles;
    }

    private function validateNewEmail(string $email): void
    {
        if (strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => '有効なメールアドレスを入力してください。']);
        }
        if (User::withTrashed()->whereRaw('LOWER(email) = ?', [strtolower($email)])->exists()) {
            throw ValidationException::withMessages(['email' => 'そのメールアドレスは使用済みです。']);
        }
    }

    private function createAdministrator(Collection $roles, string $email, string $password, bool $verified): User
    {
        $user = new User;
        $user->forceFill([
            'name' => config('kaikon.Administrator'),
            'email' => $email,
            'password' => $password,
            'is_active' => 1,
            'login_failed' => 0,
            'email_verified_at' => $verified ? now() : null,
        ])->save();
        $user->roles()->attach($roles->values()->all(), ['created_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    private function verifyRecoveryEmail(string $email): bool
    {
        if (! $this->deliversRecoveryEmail(config('mail.default'))) {
            $this->error('確認コードを配送できるメール設定を使用してください。');

            return false;
        }

        $code = (string) random_int(1000000, 9999999);
        try {
            $sent = Mail::raw("管理者の強制変更の確認コード: {$code}\n有効期限は10分です。", function ($message) use ($email) {
                $message->to($email)->subject('管理者の強制変更の確認コード');
            });
        } catch (Throwable) {
            $sent = null;
        }
        if ($sent === null) {
            $this->error('確認コードを送信できませんでした。メール設定を確認してください。');

            return false;
        }

        $expiresAt = now()->addMinutes(10);
        $this->info('確認コードを送信しました。');
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $answer = trim((string) $this->ask('メールに記載された確認コードを入力してください'));
            if (now()->greaterThanOrEqualTo($expiresAt)) {
                $this->error('確認コードの有効期限が切れました。');

                return false;
            }
            if (hash_equals($code, $answer)) {
                return true;
            }
            $this->error('確認コードが一致しません。');
        }

        return false;
    }

    private function deliversRecoveryEmail(?string $name, array $visited = []): bool
    {
        if ($name === null || in_array($name, $visited, true)) {
            return false;
        }

        $mailer = config("mail.mailers.{$name}", []);
        return match ($mailer['transport'] ?? null) {
            null, 'log', 'array' => false,
            'failover', 'roundrobin' => ! empty($mailer['mailers'])
                && collect($mailer['mailers'])->every(fn ($child) => $this->deliversRecoveryEmail($child, [...$visited, $name])),
            default => true,
        };
    }

    private function consoleText(string $value): string
    {
        return OutputFormatter::escape(preg_replace('/[\p{C}\p{Zl}\p{Zp}]/u', '', $value) ?? '');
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
