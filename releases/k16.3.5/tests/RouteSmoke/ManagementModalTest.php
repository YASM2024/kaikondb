<?php

use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    IsolatedDatabase::boot($this);
    $this->withoutVite();
    $this->withHeader('User-Agent', 'ManagementModalTest/1.0');
    $this->actingAs(IsolatedDatabase::userWithRole('Administrator', '999'));
});

test('each list opens its own create form next to the count', function ($tab, $title, $path) {
    Role::create(['code' => '010', 'name' => 'Moderator']);
    Role::create(['code' => '001', 'name' => 'User']);
    Role::create(['code' => '900', 'name' => 'Developer']);
    User::factory()->create();
    $response = $this->get('/admin/users?tab='.$tab)->assertOk()
        ->assertSeeInOrder(['data-bs-target="#createModal">追加', 'id="countPill"', 'id="createModal"', 'action="'.url($path).'"', $title.'を追加'], false)
        ->assertSee('id="role-999"', false);
    if ($dir = getenv('KAIKON_E2E_HTML')) {
        file_put_contents($dir.'/'.$tab.'.html', $response->getContent());
    }
})->with([['users', 'ユーザ', '/admin/users'], ['roles', 'ロール', '/admin/roles'], ['tags', 'タグ', '/admin/tags']]);

test('custom roles can be assigned and deleted only after unassignment', function () {
    $this->post('/admin/roles', ['code' => '075', 'name' => '担当者'])->assertSessionHasNoErrors();
    $role = Role::whereCode('075')->firstOrFail();
    $member = User::factory()->create();
    $this->post('/admin/users/'.$member->id, ['roles' => ['075']])->assertJson(['res' => 0]);
    $this->get('/admin/users?tab=roles')->assertOk()->assertSee('id="role-075"', false)
        ->assertSeeInOrder([route('admin.roles.delete', $role), 'disabled>', 'bi-trash', '削除', '使用中'], false);
    $this->delete('/admin/roles/'.$role->id)->assertSessionHasErrors('role');
    $this->post('/admin/users/'.$member->id, ['roles' => ['998']])->assertJson(['res' => 1]);
    expect($member->roles->pluck('code')->all())->toEqualCanonicalizing(['001', '075']);
    $this->post('/admin/users/'.$member->id, ['roles' => '[]'])->assertJson(['res' => 0]);
    $this->delete('/admin/roles/'.$role->id)->assertRedirectToRoute('admin.showUsers', ['tab' => 'roles']);
    $this->assertDatabaseMissing('roles', ['id' => $role->id]);
});

test('reserved roles cannot be created or removed', function () {
    $role = Role::create(['code' => '010', 'name' => 'Moderator']);
    $this->delete('/admin/roles/'.$role->id)->assertSessionHasErrors('role');
    $this->post('/admin/roles', ['code' => '999', 'name' => 'Developer'])
        ->assertSessionHasErrorsIn('createRole', ['code', 'name']);
    $this->actingAs(User::factory()->create());
    $this->post('/admin/roles', ['code' => '123', 'name' => '担当者'])->assertForbidden();
    $this->delete('/admin/roles/'.$role->id)->assertForbidden();
});

test('assigned tags survive deletion requests and duplicate errors reopen the modal', function () {
    $this->post('/admin/tags', ['name' => '地域'])->assertSessionHasNoErrors();
    $tag = Tag::whereName('地域')->firstOrFail();
    $member = User::factory()->create();
    $member->tags()->attach($tag);
    $this->from('/admin/users?tab=tags')->post('/admin/tags', ['name' => '地域'])
        ->assertSessionHasErrorsIn('createTag', 'name');
    $response = $this->get('/admin/users?tab=tags')->assertOk()->assertSee('data-reopen', false)
        ->assertSeeInOrder(['data-tag-url', route('admin.tags.delete', $tag), 'disabled>', 'bi-trash', '削除', '使用中'], false);
    if ($dir = getenv('KAIKON_E2E_HTML')) {
        file_put_contents($dir.'/invalid.html', $response->getContent());
    }
    $this->delete('/admin/tags/'.$tag->id)->assertSessionHasErrors('tag');
    expect($member->tags()->count())->toBe(1);
    $member->tags()->detach();
    $this->delete('/admin/tags/'.$tag->id)->assertRedirectToRoute('admin.showUsers', ['tab' => 'tags']);
    $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
});

test('role hierarchy promotes and demotes a different account without stacking ranks', function () {
    $basic = Role::create(['code' => '001', 'name' => 'User']);
    Role::create(['code' => '900', 'name' => 'Developer']);
    Role::create(['code' => '010', 'name' => 'Moderator']);
    $member = User::factory()->create();
    $member->roles()->attach($basic);
    $path = '/admin/users/'.$member->id;
    foreach ([
        [['001', '010'], '010'], [['010', '999'], '999'], [[], '001'],
        [['999'], '999'], [[], '001'], [['010'], '010'], [[], '001'],
        [['900'], '900'], [[], '001'],
    ] as [$roles, $expected]) {
        $this->post($path, ['roles' => json_encode($roles)])->assertJson(['res' => 0]);
        event(new \Illuminate\Auth\Events\Verified($member->fresh()));
        expect($member->roles()->pluck('code')->all())->toBe([$expected]);
        if ($expected === '999') {
            expect(auth()->user()->fresh()->isAdmin())->toBeTrue()
                ->and($member->fresh()->isAdmin())->toBeTrue();
        }
    }
    $admin = auth()->user();
    $this->postJson('/admin/users/'.$admin->id, ['roles' => []])->assertJson(['res' => 1]);
    expect($admin->fresh()->isAdmin())->toBeTrue();
    $this->actingAs($member)->postJson($path, ['roles' => ['999']])->assertForbidden();
    expect($member->fresh()->isAdmin())->toBeFalse();
});
