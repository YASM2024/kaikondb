<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Tag;
use App\Models\User;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    public function test_management_tabs_profile_and_assignments(): void
    {
        config(['app.key' => bin2hex(random_bytes(16)), 'session.driver' => 'array', 'cache.default' => 'array']);
        url()->forceRootUrl('http://localhost');
        $this->app['env'] = 'testing';
        foreach (['create_users_table', 'add_cols_to_users_table', 'create_roles_table', 'create_profile_table',
            'create_role_user_table', 'create_tags_table', 'create_tag_user_table', 'create_user_login_logs_table',
            'create_literatures_table', 'create_photos_table', 'create_records_table', 'create_specimens_table',
            'create_expanded_pages_table'] as $migration) {
            (require glob(database_path("migrations/*_$migration.php"))[0])->up();
        }
        $admin = User::factory()->create(['is_active' => 1]);
        $member = User::factory()->create(['is_active' => 1]);
        $admin->roles()->attach(Role::create(['code' => '999', 'name' => 'Administrator']));
        Role::create(['code' => '010', 'name' => 'Moderator']);
        $this->actingAs($admin);
        $this->post('/admin/tags', ['name' => '昆虫'])->assertRedirect();
        $tag = Tag::firstOrFail();
        $this->post("/admin/tags/$tag->id", ['name' => '甲虫'])->assertRedirect();
        $this->assertSame('甲虫', $tag->refresh()->name);
        $this->postJson("/admin/users/$admin->id", ['show_name' => '管理者', 'description' => '自己紹介'])->assertJson(['res' => 0]);
        $this->assertTrue($admin->fresh()->isAdmin());
        $this->getJson("/admin/users/$admin->id")->assertJson(['description' => '自己紹介', 'roles' => '999']);
        $this->postJson("/admin/users/$member->id", ['roles' => ['010'], 'tags' => [$tag->id]])->assertJson(['res' => 0]);
        $this->assertTrue($member->tags->contains($tag));
        $this->delete("/admin/tags/$tag->id")->assertSessionHasErrors('tag');
        foreach (['users', 'roles', 'tags'] as $tab) {
            $this->get("/admin/users?tab=$tab")->assertOk()->assertSee('managementRows')->assertSee('Moderator');
        }
        $this->deleteJson("/admin/users/$member->id/purge")->assertJson(['res' => 0]);
        $this->assertSoftDeleted($member);
    }
}
