<?php

use Database\Seeders\DatabaseSeeder;

test('the default seed leaves creation of the first administrator to kaikon:admin', function () {
    $this->seed(DatabaseSeeder::class);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('specimens', 0);
    $this->assertDatabaseHas('profiles', ['user_id' => -1]);
});

test('admin is only registered by management', function () {
    expect(Illuminate\Support\Facades\Artisan::all())->toHaveKey('queue:work')
        ->not->toHaveKey('kaikon:admin')->not->toHaveKey('kaikon:queue-work');
});

test('release commands use the kaikon-app namespace', function () {
    $commands = Illuminate\Support\Facades\Artisan::all();
    expect($commands)->toHaveKeys(['kaikon-app:photo-mosaic', 'kaikon-app:generate-mesh-overlay',
        'kaikon-app:test', 'kaikon-app:probe']);
    expect($commands['kaikon-app:probe']->isHidden())->toBeTrue();
    expect(array_filter(array_keys($commands), fn ($name) => str_starts_with($name, 'kaikon:')))->toBeEmpty();
});

test('kaikon-app:test seeds development fixtures', function () {
    $this->seed(DatabaseSeeder::class);
    $this->artisan('kaikon-app:test')->assertSuccessful();

    $this->assertDatabaseHas('users', ['email' => 'kaikon-admin@example.test']);
    $this->assertDatabaseCount('specimens', 30);
});
