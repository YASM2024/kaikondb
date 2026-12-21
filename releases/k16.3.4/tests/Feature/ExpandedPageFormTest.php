<?php

namespace Tests\Feature;

use App\Models\ExpandedPage;
use Tests\TestCase;

class ExpandedPageFormTest extends TestCase
{
    public function test_page_details_can_be_saved_edited_and_cleared(): void
    {
        (require database_path('migrations/2025_04_22_091310_create_expanded_pages_table.php'))->up();
        config(['session.driver' => 'array']);
        url()->forceRootUrl('http://localhost');
        $this->withoutMiddleware();

        $details = ['page_type' => 'notice', 'notice_category' => 'system', 'summary' => '概要', 'summary_en' => 'Overview'];
        $this->postJson('/admin/exp/create', $details + [
            'route_name' => 'memo', 'title' => '表題', 'body' => '本文', 'seq' => 1,
        ])->assertJsonPath('res', 0);
        $page = ExpandedPage::sole();
        $this->assertSame($details, $page->only(array_keys($details)));
        $this->view('kaikon::expanded.partials.form-body', [
            'page' => $page, 'seqs' => [1], 'action_type' => 'edit',
        ])->assertSee('value="notice" selected', false)->assertSee('value="system" selected', false)->assertSee('概要')->assertSee('Overview');

        $update = fn ($data) => $this->postJson('/admin/exp/update', ['id' => $page->id] + $data);
        $update(['page_type' => 'invalid'])->assertJsonPath('res', 1);
        $update(['summary_en' => str_repeat('a', 256)])->assertJsonPath('res', 1);
        $update(['notice_category' => 'invalid'])->assertJsonPath('res', 1);
        $update(['open' => 1])->assertJsonPath('res', 0);
        $this->assertSame($details, $page->refresh()->only(array_keys($details)));
        $update(['page_type' => 'expanded_page', 'summary' => null, 'summary_en' => 'Edited'])->assertJsonPath('res', 0);
        $this->assertDatabaseHas('expanded_pages', ['id' => $page->id, 'page_type' => 'expanded_page',
            'notice_category' => null, 'summary' => null, 'summary_en' => 'Edited']);
    }
}
