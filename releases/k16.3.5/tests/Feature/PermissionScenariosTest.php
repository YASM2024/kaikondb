<?php

declare(strict_types=1);

use App\Models\ExpandedPage;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\IsolatedDatabase;

beforeEach(function () {
    config(['kaikon.TRUSTED_IPS' => ['127.0.0.1']]);
    $this->withHeader('User-Agent', 'KaikondbPermissionTest/1.0');
    $this->withoutVite();
});

test('reports and history require Developer or Administrator across all sections', function () {
    foreach (['Moderator' => '010', 'User' => '001', 'Developer' => '900', 'Administrator' => '999'] as $role => $code) {
        $this->actingAs(IsolatedDatabase::userWithRole($role, $code));
        $allowed = in_array($role, ['Developer', 'Administrator'], true);
        $dashboard = $this->get('/dashboard')->assertOk();
        if ($allowed) {
            $this->get('/admin/statistics')->assertRedirectToRoute('admin.statistics.literatures');
        } else {
            $this->get('/admin/statistics')->assertForbidden();
            $dashboard->assertDontSee('/admin/history/', false)->assertDontSee('/admin/statistics/', false);
        }

        foreach (['literatures' => 'LITERATURES', 'records' => 'INVENTORY', 'specimens' => 'SPECIMENS', 'photos' => 'PHOTOS'] as $section => $flag) {
            if (! config('kaikon.'.$flag)) {
                continue;
            }
            foreach (["/admin/history/$section", "/admin/statistics/$section"] as $path) {
                $this->get($path)->assertStatus($allowed ? 200 : 403);
                if ($allowed) {
                    $dashboard->assertSee($path, false);
                }
            }
            $this->getJson("/admin/history/$section/entries")->assertStatus($allowed ? 200 : 403);
        }
    }
});

test('permission scenarios protect expanded page writes and CSV export', function () {
    $developer = IsolatedDatabase::userWithRole('Developer', '900');
    $moderator = IsolatedDatabase::userWithRole('Moderator', '010');
    $data = ['route_name' => 'reviewpage', 'title' => 'Draft marker', 'body' => 'Private body', 'seq' => 1];
    $this->actingAs($developer)->postJson('/admin/exp/create', $data)->assertOk()->assertJsonPath('res', 0);
    $page = ExpandedPage::query()->sole();
    $before = $page->getAttributes();
    $id = ['id' => $page->id];

    $this->actingAs($moderator);
    $this->get('/admin/exp/export')->assertForbidden()->assertDontSee('Private body');
    $this->postJson('/admin/exp/create', ['route_name' => 'another'] + $data)->assertForbidden();
    $this->postJson('/admin/exp/update', $id + ['title' => 'Changed'])->assertForbidden();
    $this->postJson('/admin/exp/delete', $id)->assertForbidden();
    expect(ExpandedPage::query()->sole()->getAttributes())->toBe($before);

    $this->actingAs($developer);
    $this->postJson('/admin/exp/update', $id + ['title' => 'Reviewed'])->assertOk()->assertJsonPath('res', 0);
    expect($page->refresh()->title)->toBe('Reviewed');
    $csv = $this->get('/admin/exp/export')->assertOk()->streamedContent();
    expect($csv)->toContain('Reviewed')->toContain('Private body');
    $this->postJson('/admin/exp/delete', $id)->assertOk()->assertJsonPath('res', 0);
    expect(ExpandedPage::query()->count())->toBe(0);
});

test('permission scenarios protect photo rows history and both files from a non-owner', function (string $role, string $code) {
    if (! Route::has('photo.show')) {
        $this->markTestSkipped('PHOTOS is disabled');
    }
    Mail::fake();
    Bus::fake();
    $local = Storage::fake('local');
    $public = Storage::fake('public');
    $owner = IsolatedDatabase::userWithRole($role, $code);
    $other = User::factory()->create();
    $other->roles()->attach($owner->roles()->firstOrFail());
    $this->actingAs($owner)->post('/photos/create', [
        'name' => 'Secret title', 'photographer' => 'owner', 'verified' => '1',
        'terms_agreed' => '1', 'image_file' => UploadedFile::fake()->image('test.png'),
    ])->assertOk()->assertJsonPath('result', 'success');
    $photo = Photo::query()->sole();
    $id = ['id' => $photo->id];
    $this->postJson('/photos/edit', $id + ['photo_title' => 'Edited title'])->assertJsonPath('result', 'success');
    expect($photo->refresh()->photo_title)->toBe('Edited title');
    $this->get('/photos/download')->assertOk()->assertDownload('photos.csv')->assertSee('Edited title');
    $before = $photo->getAttributes();
    $files = $local->allFiles('photos');
    expect($files)->toHaveCount(2);
    $bytes = array_map($local->get(...), $files);

    $this->actingAs($other);
    $detail = $this->getJson('/photos/'.$photo->id.'/show');
    if (in_array($role, ['Moderator', 'Administrator'], true)) {
        $detail->assertOk();
    } else {
        $detail->assertNotFound()->assertDontSee('Edited title');
    }
    foreach (['edit', 'delete'] as $operation) {
        $this->postJson('/photos/'.$operation, $id + ['photo_title' => 'Changed'])
            ->assertExactJson(['result' => 'error']);
        expect(Photo::query()->sole()->getAttributes())->toBe($before);
        $this->assertDatabaseCount('photos_history', 2);
        expect($local->allFiles('photos'))->toBe($files);
        expect(array_map($local->get(...), $files))->toBe($bytes);
        expect($public->allFiles('photos'))->toBeEmpty();
    }

    $this->actingAs($owner)->postJson('/photos/delete', $id)->assertJsonPath('result', 'success');
    $this->assertDatabaseMissing('photos', $id);
    // A physical deletion clears the history FK via nullOnDelete.
    $this->assertDatabaseCount('photos_history', 3);
    $this->assertDatabaseHas('photos_history', [
        'photo_id' => null, 'action' => 'delete', 'saved_by_user_id' => $owner->id,
        'photo_title' => 'Edited title', 'user_id' => $owner->id,
    ]);
    $local->assertMissing($files);
    $public->assertMissing($files);
})->with([
    'User only' => ['User', '001'],
    'Moderator only' => ['Moderator', '010'],
    'Administrator only' => ['Administrator', '999'],
]);

test('developer manages content but cannot administer accounts or their assignments', function () {
    Route::get('/test/development-preview', fn () => response()->noContent())
        ->middleware(['web', 'auth', 'verified', 'isDeveloper']);
    $developer = IsolatedDatabase::userWithRole('Developer', '900');
    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    $before = $admin->fresh()->getAttributes();
    $this->actingAs($developer);
    $this->get('/test/development-preview')->assertNoContent();
    $this->get('/admin/users')->assertForbidden();
    $this->getJson('/admin/users/'.$admin->id)->assertForbidden()->assertDontSee($admin->email);
    $this->postJson('/admin/users/'.$admin->id, ['roles' => [], 'is_active' => false])->assertForbidden();
    $this->deleteJson('/admin/users/'.$admin->id.'/purge')->assertForbidden();
    $this->postJson('/admin/roles', ['name' => 'Test', 'code' => '077'])->assertForbidden();
    $this->postJson('/admin/tags', ['name' => 'Test'])->assertForbidden();
    expect($admin->fresh()->getAttributes())->toBe($before)
        ->and($admin->roles()->pluck('name')->all())->toBe(['Administrator']);
    $this->get('/dashboard')->assertOk()->assertDontSee(route('admin.showUsers'), false)
        ->assertSee('マスタ管理')->assertSee('メンテナンス管理');
    $this->get('/master/taxon/order')->assertOk();
    $this->get('/admin/history/literatures')->assertOk();
    $this->get('/admin/section-maintenance')->assertOk();
    $this->actingAs($admin)->get('/test/development-preview')->assertForbidden();

    // Older installations assigned all standard roles to the initial administrator.
    $admin->roles()->attach($developer->roles()->firstOrFail());
    $this->actingAs($admin->fresh())->get('/admin/users')->assertOk();
});
