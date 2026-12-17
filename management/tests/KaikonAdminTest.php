<?php

use Management\Commands\KaikonAdmin;
use Management\Services\Role;
use Management\Services\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Console\Tester\CommandTester;

uses(Tests\TestCase::class);

beforeEach(function () {
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'mail.default' => 'array',
        'kaikon.Email' => 'first@example.com', 'view.compiled' => sys_get_temp_dir()]);
    DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT UNIQUE, password TEXT, is_active INTEGER, login_failed INTEGER, email_verified_at TEXT, remember_token TEXT, deleted_at TEXT, created_at TEXT, updated_at TEXT)');
    DB::statement('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT)');
    DB::statement('CREATE TABLE role_user (role_id INTEGER, user_id INTEGER, created_at TEXT, updated_at TEXT)');
    DB::statement('CREATE TABLE sessions (id TEXT, user_id INTEGER, payload TEXT, last_activity INTEGER)');
    DB::statement('CREATE TABLE password_reset_tokens (email TEXT, token TEXT)');
    DB::statement('CREATE TABLE specimens (user_id INTEGER, license_id INTEGER)');
    foreach (['Administrator', 'Developer', 'Moderator', 'User'] as $name) {
        DB::table('roles')->insert(['name' => $name]);
    }
});

test('admin creates one unverified account and sends a signed link immediately', function () {
    $this->artisan('kaikon:admin')->assertSuccessful();
    $user = User::sole();
    expect($user->email)->toBe('first@example.com')
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->roles()->pluck('name')->all())->toBe(['Administrator']);
    $messages = Mail::mailer()->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(1);
    $text = $messages->first()->getOriginalMessage()->getTextBody();
    preg_match('~https?://\S+/verify-email/\d+/[a-f0-9]+\?expires=\d+&signature=[a-f0-9]+~', $text, $matches);
    expect($matches[0])->toContain('/verify-email/'.$user->id.'/'.sha1($user->email));
    expect(Illuminate\Support\Facades\URL::hasValidSignature(Illuminate\Http\Request::create($matches[0])))->toBeTrue();
    $this->artisan('kaikon:admin')->assertFailed();
    expect(User::sole()->id)->toBe($user->id);
});

test('recovery verifies the address and preserves records for selected administrators', function (bool $validCode) {
    config(['mail.default' => 'smtp', 'session.driver' => 'database']);
    [$first, $second, $unselected] = array_map(fn ($i) => User::forceCreate(['is_active' => 1, 'name' => 'Admin', 'email' => $i.'@example.com']), [1, 2, 3]);
    $role = Role::where('name', 'Administrator')->sole();
    foreach ([$first, $second, $unselected] as $administrator) {
        $administrator->roles()->attach($role);
    }
    DB::table('specimens')->insert(['user_id' => $first->id, 'license_id' => 1]);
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
    }) extends KaikonAdmin {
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
    expect($unselected->fresh()->roles()->where('name', 'Administrator')->exists())->toBeTrue();
    if (! $validCode) {
        expect($first->fresh()->is_active === 1)->toBeTrue();
        $this->assertDatabaseMissing('users', ['email' => 'recovery@example.com']);

        return;
    }

    foreach ([$first, $second] as $administrator) {
        expect($administrator->fresh()->is_active === 1)->toBeFalse();
        expect($administrator->fresh()->roles)->toBeEmpty();
    }
    $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $first->email]);
    $newAdministrator = User::where('email', 'recovery@example.com')->sole();
    expect($newAdministrator->roles()->where('name', 'Administrator')->exists())->toBeTrue();
    expect($newAdministrator->hasVerifiedEmail())->toBeTrue();
    expect($tester->getDisplay())->toContain('管理者の強制変更が完了しました。');
    preg_match('/パスワード: (\S+)/', $tester->getDisplay(), $password);
    expect(Hash::check($password[1], $newAdministrator->password))->toBeTrue();
})->with(['valid code' => true, 'invalid code' => false]);
