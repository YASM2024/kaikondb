<?php

use App\Console\Commands\KaikonInit;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LicenseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Console\Tester\CommandTester;

test('kaikon:admin registers the configured address and sends verification immediately', function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
    config(['kaikon.Email' => 'first@example.com', 'kaikon.FEATURES.jobs.email_queue' => 1]);

    $this->artisan('kaikon:admin', ['--no-queue-worker' => true])->assertSuccessful();

    $user = User::where('email', 'first@example.com')->sole();
    expect($user->isAdmin())->toBeTrue();
    Notification::assertSentTo($user, Illuminate\Auth\Notifications\VerifyEmail::class);
});

test('the default seed leaves creation of the first administrator to kaikon:admin', function () {
    $this->seed(DatabaseSeeder::class);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('specimens', 0);
    $this->assertDatabaseHas('profiles', ['user_id' => -1]);

    Notification::fake();
    $this->artisan('kaikon:admin', ['--no-queue-worker' => true])->assertSuccessful();
    $administrator = User::sole();
    expect($administrator->isAdmin())->toBeTrue();
    expect($administrator->hasVerifiedEmail())->toBeFalse();
    $this->artisan('kaikon:admin', ['--no-queue-worker' => true])->assertFailed();
    expect(User::sole()->id)->toBe($administrator->id);
});

test('kaikon:test seeds development fixtures', function () {
    $this->seed(DatabaseSeeder::class);
    $this->artisan('kaikon:test')->assertSuccessful();

    $this->assertDatabaseHas('users', ['email' => 'kaikon-admin@example.test']);
    $this->assertDatabaseCount('specimens', 30);
});

test('recovery verifies the address and preserves records for selected administrators', function (bool $validCode) {
    $this->seed([RoleSeeder::class, LicenseSeeder::class]);
    config(['mail.default' => 'smtp', 'session.driver' => 'database']);
    [$first, $second, $unselected] = User::factory()->count(3)->create(['is_active' => 1]);
    $role = Role::where('name', 'Administrator')->sole();
    foreach ([$first, $second, $unselected] as $administrator) {
        $administrator->roles()->attach($role);
    }
    DB::table('specimens')->insert(['user_id' => $first->id, 'license_id' => DB::table('licenses')->value('id')]);
    DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $first->id, 'payload' => '', 'last_activity' => 1]);
    DB::table('password_reset_tokens')->insert(['email' => $first->email, 'token' => 'old-token']);

    $code = '';
    Mail::shouldReceive('raw')->once()->andReturnUsing(function (string $body, Closure $configure) use (&$code) {
        $message = new Illuminate\Mail\Message(new Symfony\Component\Mime\Email);
        $configure($message);
        expect($message->getSymfonyMessage()->getTo()[0]->getAddress())->toBe('recovery@example.com');
        preg_match('/[0-9]{7}/', $body, $matches);
        $code = $matches[0];

        return new stdClass;
    });
    $command = new class(function ($question) use ($first, $second, &$code, $validCode) {
        return match ($question) {
            '無効化する管理者の ID（複数の場合はカンマ区切り）' => "{$first->id},{$second->id}",
            '新しい管理者のメールアドレス' => 'recovery@example.com',
            'メールに記載された確認コードを入力してください' => $validCode ? $code : '0000000',
        };
    }) extends KaikonInit {
        public function __construct(private Closure $answer)
        {
            parent::__construct();
        }

        public function ask($question, $default = null)
        {
            return ($this->answer)($question);
        }
    };
    $command->setLaravel(app());
    $tester = new CommandTester($command);
    $tester->setInputs(['y']);

    expect($tester->execute(['--recover' => true]))->toBe($validCode ? 0 : 1);
    $this->assertDatabaseHas('specimens', ['user_id' => $first->id]);
    expect($unselected->fresh()->isAdmin())->toBeTrue();
    if (! $validCode) {
        expect($first->fresh()->isActiveAccount())->toBeTrue();
        $this->assertDatabaseMissing('users', ['email' => 'recovery@example.com']);

        return;
    }

    foreach ([$first, $second] as $administrator) {
        expect($administrator->fresh()->isActiveAccount())->toBeFalse();
        expect($administrator->fresh()->roles)->toBeEmpty();
    }
    $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $first->email]);
    $newAdministrator = User::where('email', 'recovery@example.com')->sole();
    expect($newAdministrator->isAdmin())->toBeTrue();
    expect($newAdministrator->hasVerifiedEmail())->toBeTrue();
    expect($tester->getDisplay())->toContain('管理者の強制変更が完了しました。');
    preg_match('/パスワード: (\S+)/', $tester->getDisplay(), $password);
    expect(Hash::check($password[1], $newAdministrator->password))->toBeTrue();
})->with(['valid code' => true, 'invalid code' => false]);
