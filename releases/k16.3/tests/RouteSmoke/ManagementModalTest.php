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
    $response = $this->get('/admin/users?tab='.$tab)->assertOk()
        ->assertSeeInOrder(['data-bs-target="#createModal">追加', 'id="countPill"', 'id="createModal"', 'action="'.url($path).'"', $title.'を追加'], false)
        ->assertDontSee('id="role-999"', false);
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
    $this->post('/admin/users/'.$member->id, ['roles' => ['999']])->assertJson(['res' => 1]);
    expect($member->roles->pluck('code')->all())->toBe(['075']);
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
