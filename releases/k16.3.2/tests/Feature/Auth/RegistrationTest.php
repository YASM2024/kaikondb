<?php

beforeEach(function () {
    config(['kaikon.TRUSTED_IPS' => ['127.0.0.1']]);
});

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    expect(auth()->user()->roles()->pluck('name')->all())->toBe(['User']);
    $response->assertRedirect(route('dashboard', absolute: false));
    expect((int) \App\Models\User::query()->where('email', 'test@example.com')->value('is_active'))->toBe(1);
});
