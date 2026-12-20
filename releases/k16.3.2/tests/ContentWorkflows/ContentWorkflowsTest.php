<?php

declare(strict_types=1);

use App\Models\Literature;
use App\Models\Photo;
use App\Models\Record;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    IsolatedDatabase::boot($this);
    $this->withoutVite();
    $this->withHeader('User-Agent', 'KaikondbContentWorkflowTest/1.0');
});

test('an administrator creates and edits a literature with history', function () {
    if (! Route::has('literature.create')) {
        $this->markTestSkipped('LITERATURES is disabled');
    }

    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    [$journal, $order] = createLiteratureReferenceData();
    $payload = [
        'author' => 'Test Author', 'author_en' => 'Test Author',
        'year' => 2020,
        'title' => 'New literature', 'title_en' => 'New literature', 'page' => '1', 'vol_no' => '1', 'link' => '', 'comment' => '', 'memo1' => '',
        'order_ids_array' => [$order],
        'journal_code' => 23,
        'language_id' => 1,
        'publisher' => 'Test Publisher',
        'verified' => true,
    ];

    $this->actingAs($admin)->post(route('literature.create'), $payload)
        ->assertOk()->assertViewIs('kaikon::literatures.complete');

    $literature = Literature::query()->where('title', 'New literature')->firstOrFail();
    $this->assertDatabaseHas('literatures', ['id' => $literature->id, 'journal_id' => $journal, 'user_id' => $admin->id]);
    expect($literature->orders()->pluck('orders.id')->all())->toBe([$order]);
    $this->assertDatabaseHas('literatures_history', ['literature_id' => $literature->id, 'action' => 'create']);

    $this->post("/literatures/{$literature->random_id}/edit", array_replace($payload, [
        'id' => $literature->id, 'title' => 'Edited literature',
    ]))->assertOk()->assertViewIs('kaikon::literatures.complete');

    $this->assertDatabaseHas('literatures', ['id' => $literature->id, 'title' => 'Edited literature']);
    $this->assertDatabaseCount('literatures', 1);
    $this->assertDatabaseHas('literatures_history', ['literature_id' => $literature->id, 'action' => 'edit']);
});

test('a moderator creates a specimen and invalid input leaves no extra specimen', function () {
    if (! Route::has('specimen.create')) {
        $this->markTestSkipped('SPECIMENS is disabled');
    }

    $moderator = IsolatedDatabase::userWithRole('Moderator', '010');
    $license = DB::table('licenses')->insertGetId(['name' => 'Test License', 'code' => 'TEST']);
    $url = route('specimen.create');
    $this->actingAs($moderator)->postJson($url, ['license_id' => $license + 1])
        ->assertUnprocessable()->assertJsonValidationErrors('license_id');
    $this->assertDatabaseCount('specimens', 0);

    $this->post($url, [
        'license_id' => $license, 'species' => 'Testus sample',
        'locality' => 'Test locality', 'is_public' => false,
    ])->assertRedirectToRoute('specimen.create');

    $this->assertDatabaseHas('specimens', [
        'license_id' => $license, 'user_id' => $moderator->id,
        'species' => 'Testus sample', 'locality' => 'Test locality', 'is_public' => false,
    ]);
    $this->assertDatabaseHas('specimens_history', ['action' => 'create', 'saved_by_user_id' => $moderator->id]);
});

test('an administrator creates and edits a distribution record with history', function () {
    if (! Route::has('record.create')) {
        $this->markTestSkipped('INVENTORY is disabled');
    }

    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    [$journal, $order] = createLiteratureReferenceData();
    $literature = DB::table('literatures')->insertGetId([
        'code' => 1, 'author' => 'Test', 'year' => 2020, 'title' => 'Test literature',
        'journal_id' => $journal, 'vol_no' => '1', 'page' => '1', 'language_id' => 1,
        'inventory' => 1, 'random_id' => 'workflow-literature', 'user_id' => $admin->id,
    ]);
    $family = DB::table('families')->insertGetId([
        'family' => 'Testidae', 'family_ja' => 'テスト科', 'code' => '001001', 'order_id' => $order,
    ]);
    $species = DB::table('speciess')->insertGetId([
        'species_ja' => 'テスト種', 'ginus' => 'Testus', 'species' => 'Testus sample',
        'family_id' => $family, 'order_id' => $order, 'code' => '001001001', 'random_key' => 'workflow-species',
    ]);
    $municipality = createWorkflowMunicipality(101);
    $replacement = createWorkflowMunicipality(102);
    $payload = [
        '_token' => 'workflow-test', 'literature_id' => $literature, 'species_id' => $species,
        'municipality_ids_array' => [101], 'is_collected' => 0, 'memo' => 'New record', 'rdb' => '', 'verified' => true,
    ];

    $this->actingAs($admin)->post(route('record.create'), $payload)
        ->assertOk()->assertViewIs('kaikon::records.complete');

    $record = Record::query()->where('literature_id', $literature)->where('species_id', $species)->firstOrFail();
    expect($record->municipality_id)->toEqual($municipality);
    $this->assertDatabaseHas('records_history', ['record_id' => $record->id, 'action' => 'create']);

    $this->post("/records/workflow-literature_{$species}/edit", array_replace($payload, [
        'municipality_ids_array' => [102], 'memo' => 'Edited record', 'is_collected' => 1,
    ]))->assertOk()->assertViewIs('kaikon::records.complete');

    $this->assertSoftDeleted($record);
    $this->assertDatabaseHas('records', [
        'literature_id' => $literature, 'species_id' => $species, 'municipality_id' => $replacement,
        'memo' => 'Edited record', 'is_collected' => 1, 'deleted_at' => null,
    ]);
    $this->assertDatabaseHas('records_history', [
        'literature_id' => $literature, 'municipality_id' => $replacement, 'action' => 'edit',
    ]);
});

test('a photo without consent is rejected before saving a row or files', function () {
    if (! Route::has('photos.approve')) {
        $this->markTestSkipped('PHOTOS is disabled');
    }

    $user = IsolatedDatabase::userWithRole('User', '001');
    Storage::fake('local');
    Storage::fake('public');
    Mail::fake();

    $this->actingAs($user)->post('/photos/create', workflowPhotoPayload(), ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonPath('message', '利用規約への同意が必要です');

    $this->assertDatabaseCount('photos', 0);
    $this->assertDatabaseCount('photos_history', 0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

test('owners can post and edit photos and moderators control their publication', function () {
    if (! Route::has('photos.approve')) {
        $this->markTestSkipped('PHOTOS is disabled');
    }

    $owner = IsolatedDatabase::userWithRole('User', '001');
    $moderator = IsolatedDatabase::userWithRole('Moderator', '010');
    Storage::fake('local');
    Storage::fake('public');
    Mail::fake();
    Bus::fake();

    $this->actingAs($owner)->post('/photos/create', workflowPhotoPayload() + ['terms_agreed' => '1'], [
        'Accept' => 'application/json',
    ])->assertOk()->assertJsonPath('result', 'success');

    $photo = Photo::query()->sole();
    expect($photo->user_id)->toEqual($owner->id);
    expect($photo->agreed_at)->not->toBeNull();
    expect($photo->approved_at)->toBeNull();
    $files = ["photos/{$photo->url}", "photos/{$photo->thumbnail_url}"];
    Storage::disk('local')->assertExists($files);
    Storage::disk('public')->assertMissing($files);
    $this->assertDatabaseHas('photos_history', ['photo_id' => $photo->id, 'action' => 'create']);

    $this->postJson('/photos/edit', ['id' => $photo->id, 'photo_title' => 'Edited photo', 'memo' => 'Edited memo'])
        ->assertOk()->assertJsonPath('result', 'success');
    $this->assertDatabaseHas('photos', ['id' => $photo->id, 'photo_title' => 'Edited photo', 'memo' => 'Edited memo']);
    $this->assertDatabaseHas('photos_history', ['photo_id' => $photo->id, 'action' => 'edit']);

    $approve = route('photos.approve', ['id' => $photo->id]);
    $unapprove = route('photos.unapprove', ['id' => $photo->id]);
    $media = route('photos.media', ['filename' => $photo->url]);
    $this->postJson($approve)->assertForbidden();
    expect($photo->refresh()->approved_at)->toBeNull();

    Auth::forgetGuards();
    $this->get($media)->assertNotFound();

    $this->actingAs($moderator)->postJson($approve)->assertOk()->assertJsonPath('approved', true);
    expect($photo->refresh()->approved_at)->not->toBeNull();
    Storage::disk('public')->assertExists($files);
    Storage::disk('local')->assertMissing($files);
    $this->assertDatabaseHas('photos_history', ['photo_id' => $photo->id, 'action' => 'approve']);

    $this->actingAs($owner)->postJson($unapprove)->assertForbidden();
    expect($photo->refresh()->approved_at)->not->toBeNull();

    Auth::forgetGuards();
    $this->get($media)->assertOk();

    $this->actingAs($moderator)->postJson($unapprove)->assertOk()->assertJsonPath('approved', false);
    expect($photo->refresh()->approved_at)->toBeNull();
    Storage::disk('local')->assertExists($files);
    Storage::disk('public')->assertMissing($files);
    $this->assertDatabaseHas('photos_history', ['photo_id' => $photo->id, 'action' => 'unapprove']);

    Auth::forgetGuards();
    $this->get($media)->assertNotFound();
});

function createLiteratureReferenceData(): array
{
    $journal = DB::table('journals')->insertGetId([
        'journal_name_ja' => 'テスト誌', 'journal_name_en' => 'Test Journal', 'journal_code' => 23,
        'category' => 1, 'publisher' => 'Test Publisher', 'url' => '', 'provided_by' => '',
    ]);
    $order = DB::table('orders')->insertGetId(['order_ja' => 'テスト目', 'order' => 'Test Order', 'code' => '001']);

    return [$journal, $order];
}

function createWorkflowMunicipality(int $code): int
{
    return DB::table('municipalities')->insertGetId([
        'municipality_code' => $code, 'municipality_ja' => "テスト市 {$code}", 'municipality_en' => "Test City {$code}",
    ]);
}

function workflowPhotoPayload(): array
{
    return [
        'name' => 'Workflow photo', 'photographer' => 'Test Photographer', 'verified' => '1',
        'image_file' => UploadedFile::fake()->image('workflow.png', 40, 40),
    ];
}


test('upload protection rejects invalid photos before writing either size', function () {
    Storage::fake('local');
    Storage::fake('public');
    Mail::fake();
    $this->actingAs(IsolatedDatabase::userWithRole('User', '001'));
    $factory = UploadedFile::fake();
    $png = $factory->image('test.png', 10, 10)->get();
    foreach ([
        $factory->createWithContent('wrong.jpg', $png),
        $factory->createWithContent('broken.png', substr($png, 0, 32)),
        $factory->image('large.png')->size(2049),
        $factory->image('wide.png', 8193, 1),
    ] as $file) {
        $this->post('/photos/create', [
            'name' => 'Test', 'terms_agreed' => '1', 'verified' => '1',
            'photographer' => 'Test', 'image_file' => $file,
        ])->assertStatus(422)->assertJsonValidationErrors('image_file');
    }
    $this->assertDatabaseCount('photos', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('upload protection serves both photo sizes only to authorized viewers', function () {
    Storage::fake('local');
    Storage::fake('public');
    Mail::fake();
    $owner = IsolatedDatabase::userWithRole('User', '001');
    $other = \App\Models\User::factory()->create();
    foreach (['jpg', 'png', 'bmp'] as $extension) {
        $payload = workflowPhotoPayload() + ['terms_agreed' => '1'];
        $payload['image_file'] = UploadedFile::fake()->image('sample.'.$extension, 8192, 40)->size(2048);
        $this->actingAs($owner)->post('/photos/create', $payload)->assertOk();
        $photo = Photo::latest('id')->firstOrFail();
        foreach ([$photo->url => 800, $photo->thumbnail_url => 200] as $name => $width) {
            $path = 'photos/'.$name;
            Storage::disk('public')->assertMissing($path);
            $bytes = Storage::disk('local')->get($path);
            $info = getimagesizefromstring($bytes);
            expect($info[0])->toBe($width)->and($info[2])->toBe(IMAGETYPE_PNG);
            $url = route('photos.media', ['filename' => $name]);
            $this->actingAs($owner)->get($url)->assertOk()->assertStreamedContent($bytes);
            $this->actingAs($other)->get($url)->assertNotFound();
            Auth::forgetGuards();
            $this->get($url)->assertNotFound();
        }
    }
});

test('profile uploads produce a 200 pixel PNG', function () {
    Storage::fake('local');
    Storage::fake('public');
    $owner = IsolatedDatabase::userWithRole('User', '001');
    $this->actingAs($owner)->post('/mypage/profile', [
        'icon' => UploadedFile::fake()->image('portrait.jpg', 400, 300),
        'show_name' => 'Profile',
    ])->assertOk()->assertJsonPath('res', 0);
    $path = 'profile/'.$owner->fresh()->profile->icon;
    $info = getimagesizefromstring(Storage::disk('public')->get($path));
    expect(array_slice($info, 0, 3))->toBe([200, 150, IMAGETYPE_PNG]);
});

test('approved thumbnail appears in both home mosaics', function () {
    Storage::fake('local');
    $disk = Storage::fake('public');
    Mail::fake();
    $owner = IsolatedDatabase::userWithRole('User', '001');
    $this->actingAs($owner)->post('/photos/create', workflowPhotoPayload() + ['terms_agreed' => '1'])->assertOk();
    $photo = Photo::query()->sole();
    $photo->update(['approved_at' => now(), 'user_id' => \App\Support\HomePhotoMosaic::BACKGROUND_USER_ID]);
    $path = 'photos/'.$photo->thumbnail_url;
    $disk->put($path, Storage::disk('local')->get($path));
    config(['queue.connections.mosaic_test' => [
        'driver' => 'database', 'connection' => 'sqlite', 'table' => 'jobs', 'queue' => 'mosaic',
    ]]);
    \App\Jobs\BuildHomePhotoMosaic::dispatch()->onConnection('mosaic_test');
    $this->assertDatabaseCount('jobs', 1);
    app('queue.worker')->runNextJob('mosaic_test', 'mosaic', new \Illuminate\Queue\WorkerOptions(sleep: 0));
    $this->assertDatabaseCount('jobs', 0);
    foreach ([\App\Support\HomePhotoMosaic::DESKTOP_FILENAME => 2000, \App\Support\HomePhotoMosaic::MOBILE_FILENAME => 400] as $file => $width) {
        $bytes = $disk->get('photos/'.$file);
        expect(array_slice(getimagesizefromstring($bytes), 0, 3))->toBe([$width, 560, IMAGETYPE_JPEG]);
        expect(imagecolorat(imagecreatefromstring($bytes), 10, 430))->toBeLessThan(0x808080);
    }
});
