<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    IsolatedDatabase::boot($this);
    $this->withoutVite();
    $this->withHeader('User-Agent', 'AdminCreateUserTest/1.0');
    config(['kaikon.FEATURES.jobs.email_queue' => 0]);
    Notification::fake();
    $this->fields = [
        'name' => '追加利用者',
        'email' => 'new@example.test',
        'password' => 'Example-pass123',
        'password_confirmation' => 'Example-pass123',
    ];
});

test('administrator creates an account and the owner verifies it after login', function () {
    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    Role::create(['name' => 'User', 'code' => '001']);
    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('ユーザを追加');
    $this->post('/admin/users', $this->fields + ['email_verified_at' => now(), 'roles' => ['999']])
        ->assertSessionHasNoErrors()->assertRedirectToRoute('admin.showUsers');
    $this->assertAuthenticatedAs($admin);
    $owner = User::whereEmail($this->fields['email'])->firstOrFail();
    expect($owner->hasVerifiedEmail())->toBeFalse()
        ->and($owner->roles->pluck('name')->all())->toBe(['User'])
        ->and($owner->password)->not->toBe($this->fields['password']);
    Notification::assertNothingSent();
    $this->post('/logout');
    $this->post('/login', ['email' => $owner->email, 'password' => $this->fields['password']])
        ->assertRedirectToRoute('verification.notice');
    $this->assertAuthenticatedAs($owner);
    Notification::assertSentTo($owner, VerifyEmail::class);
    $this->get('/dashboard')->assertRedirectToRoute('verification.notice');
    $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), [
        'id' => $owner->id, 'hash' => sha1($owner->email),
    ]))->assertRedirect();
    expect($owner->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($owner->fresh()->roles->pluck('name')->all())->toBe(['User']);
});

test('only administrators may add users', function () {
    $this->post('/admin/users', $this->fields)->assertRedirectToRoute('login');
    $this->actingAs(IsolatedDatabase::userWithRole('Developer', '900'))
        ->post('/admin/users', $this->fields)->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => $this->fields['email']]);
});

test('invalid account details are rejected', function () {
    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    $this->actingAs($admin)->from('/admin/users')->post('/admin/users', [
        'name' => '', 'email' => $admin->email, 'password' => 'short', 'password_confirmation' => 'other',
    ])->assertSessionHasErrorsIn('createUser', ['name', 'email', 'password']);
    $this->assertDatabaseCount('users', 1);
});
