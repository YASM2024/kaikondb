<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['kaikon.TRUSTED_IPS' => ['127.0.0.1']]);
});

test('an inactive account cannot log in', function () {
    $user = User::factory()->create(['is_active' => 0]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'email' => __('auth.inactive'),
    ]);
});

test('an inactive session is ended on the next request', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);
    $this->assertAuthenticated();

    $user->forceFill(['is_active' => 0])->save();

    $response = $this->get('/dashboard');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

test('too many failed logins lock the account', function () {
    $user = User::factory()->create(['login_failed' => User::LOGIN_FAILED_LIMIT - 1]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    expect($user->fresh()->login_failed)->toBe(User::LOGIN_FAILED_LIMIT);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('a successful login clears the failure count', function () {
    $user = User::factory()->create(['login_failed' => 2]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    expect($user->fresh()->login_failed)->toBe(0);
});

test('an inactive account does not receive a password reset link', function () {
    Notification::fake();

    $user = User::factory()->create(['is_active' => 0]);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertNotSentTo($user, ResetPassword::class);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
