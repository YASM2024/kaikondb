<?php

use App\Http\Controllers\SpecimenController;
use App\Models\Journal;
use App\Models\Literature;
use App\Models\Photo;
use App\Models\Role;
use App\Models\Specimen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function () {
    config(['kaikon.TRUSTED_IPS' => ['127.0.0.1']]);
});

test('another signed-in user cannot read an unapproved photo', function () {
    if (! Route::has('photo.show')) {
        $this->markTestSkipped('PHOTOS is disabled');
    }

    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('public')->put('photos/secret.png', 'full');
    Storage::disk('public')->put('photos/thumbnailphotosecret.png', 'thumb');

    $owner = User::factory()->create();
    $other = User::factory()->create();
    $photo = Photo::query()->create([
        'code' => 'c',
        'url' => 'secret.png',
        'thumbnail_url' => 'thumbnailphotosecret.png',
        'photo_title' => 'hidden',
        'date' => '',
        'place' => 'place',
        'photographer' => 'photographer',
        'user_id' => $owner->id,
        'memo' => 'secret memo',
        'heart' => 0,
        'random_sp_id' => '0',
        'approved_at' => null,
        'delpass' => '1',
        'error_count' => 0,
    ]);

    $this->actingAs($other)
        ->get('/photos/'.$photo->id.'/show')
        ->assertNotFound();

    Storage::disk('public')->assertMissing('photos/secret.png');
    Storage::disk('local')->assertExists('photos/secret.png');

    $this->actingAs($owner)
        ->getJson('/photos/'.$photo->id.'/show')
        ->assertOk()
        ->assertJsonPath('memo', 'secret memo');

    auth()->logout();

    $this->get('/photos/media/secret.png')->assertNotFound();

    $this->actingAs($owner)
        ->get('/photos/media/secret.png')
        ->assertOk();
});

test('a moderator cannot write records for a literature outside their tags', function () {
    if (! Route::has('record.create')) {
        $this->markTestSkipped('INVENTORY is disabled');
    }

    $moderatorRole = Role::query()->create(['code' => '010', 'name' => 'Moderator']);
    $adminRole = Role::query()->create(['code' => '999', 'name' => 'Administrator']);
    $moderator = User::factory()->create();
    $admin = User::factory()->create();
    $moderator->roles()->attach($moderatorRole->id);
    $admin->roles()->attach($adminRole->id);

    $journal = Journal::query()->create([
        'journal_name_ja' => '雑誌',
        'journal_name_en' => 'Journal',
        'journal_code' => 1,
        'category' => 1,
        'publisher' => 'pub',
        'url' => 'https://example.test',
        'provided_by' => 'test',
    ]);
    $literature = Literature::query()->create([
        'code' => 0,
        'author' => 'author',
        'year' => 2000,
        'title' => 'title',
        'vol_no' => '1',
        'journal_id' => $journal->id,
        'page' => '1',
        'language_id' => 1,
        'inventory' => 0,
        'random_id' => hash('sha256', 'record-access'),
        'user_id' => $admin->id,
    ]);

    $payload = [
        '_token' => 'test-token',
        'literature_id' => $literature->id,
        'species_id' => 1,
        'municipality_ids_array' => [1],
        'is_collected' => 0,
        'verified' => 0,
    ];

    $before = $literature->fresh()->getAttributes();
    $this->actingAs($moderator)
        ->post('/records/create', $payload)
        ->assertForbidden();

    $this->actingAs($moderator)
        ->post('/records/complete', [
            'literature_id' => $literature->id,
            'on' => true,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('records', 0);
    expect($literature->fresh()->getAttributes())->toBe($before);

    expect(
        $this->actingAs($admin)->post('/records/create', $payload)->status()
    )->not->toBe(403);
});

test('a guest cannot read a private specimen', function () {
    $licenseId = DB::table('licenses')->insertGetId([
        'code' => 'cc0',
        'name' => 'CC0',
    ]);
    $owner = User::factory()->create();
    $specimen = Specimen::query()->create([
        'user_id' => $owner->id,
        'license_id' => $licenseId,
        'is_public' => false,
    ]);

    $controller = app(SpecimenController::class);

    expect(fn () => $controller->show($specimen->id))
        ->toThrow(NotFoundHttpException::class);

    $moderatorRole = Role::query()->create(['code' => '010', 'name' => 'Moderator']);
    $moderator = User::factory()->create();
    $moderator->roles()->attach($moderatorRole->id);
    $this->actingAs($moderator);

    $payload = $controller->show($specimen->id)->getData(true);
    expect($payload['locality'] ?? null)->toBeNull();
    expect((bool) $payload['is_public'])->toBeFalse();
});

test('a moderator cannot change landmark master data', function () {
    if (! Route::has('landmark.create')) {
        $this->markTestSkipped('INVENTORY is disabled');
    }

    $moderatorRole = Role::query()->create(['code' => '010', 'name' => 'Moderator']);
    $adminRole = Role::query()->create(['code' => '999', 'name' => 'Administrator']);
    $moderator = User::factory()->create();
    $admin = User::factory()->create();
    $moderator->roles()->attach($moderatorRole->id);
    $admin->roles()->attach($adminRole->id);

    $this->actingAs($moderator)
        ->post('/master/landmark/create', [])
        ->assertForbidden();

    expect(
        $this->actingAs($admin)->post('/master/landmark/create', [])->status()
    )->not->toBe(403);
});
