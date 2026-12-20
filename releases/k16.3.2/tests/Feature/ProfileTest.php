<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertViewHas('user', fn (User $profileUser) => $profileUser->is($user));
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

    $this->actingAs($user->fresh())
        ->post(route('profile.update'), [
            'show_name' => 'Test User',
            'description' => 'Updated profile description',
            'email' => 'test@example.com',
        ])
        ->assertOk()
        ->assertJsonPath('res', 0);

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'show_name' => 'Test User',
        'description' => 'Updated profile description',
    ]);
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'email' => 'test@example.com',
        'email_verified_at' => null,
    ]);
});

test('leaving the email field blank preserves the address and its verification', function () {
    $user = User::factory()->create();
    $email = $user->email;
    $verifiedAt = $user->email_verified_at->toDateTimeString();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

    $this->actingAs($user->fresh())
        ->post(route('profile.update'), [
            'show_name' => 'Test User',
            'email' => '',
        ])
        ->assertOk()
        ->assertJsonPath('res', 0);

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'show_name' => 'Test User',
    ]);
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'email' => $email,
        'email_verified_at' => $verifiedAt,
    ]);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertSoftDeleted($user);
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('profile.destroy'), [
            'password' => 'wrong-password',
        ])
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($user);
    $this->assertNotSoftDeleted($user);
});
