<?php

namespace Tests\Feature;

use App\Models\ExpandedPage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ExpandedPageCsvTest extends TestCase
{
    public function test_list_displays_each_page_type(): void
    {
        \Tests\Support\IsolatedDatabase::boot($this);
        url()->forceRootUrl('http://localhost');
        $this->withoutVite();
        $this->actingAs(\Tests\Support\IsolatedDatabase::userWithRole('Administrator', '999'));
        foreach (['notice', 'expanded_page', 'both', 'none'] as $index => $type) {
            ExpandedPage::create(['route_name' => 'sample'.$index, 'title' => '見本'.$index,
                'title_en' => 'Example', 'body' => '本文', 'body_en' => 'Body',
                'seq' => $index + 1, 'open' => 0, 'page_type' => $type]);
        }
        $response = $this->get('/admin/exp')->assertOk()->assertSeeInOrder([
            'id="pageTypeFilter"', 'value="all">すべて', 'value="notice">お知らせ', 'value="expanded_page">拡張ページ',
            'data-page-type="notice"', '見本0',
            'data-page-type="expanded_page"', '見本1',
            'data-page-type="both"', '見本2',
            'data-page-type="none"', '見本3',
        ], false);
        preg_match_all('/<input type="checkbox"[^>]*data-type="(expanded_page|notice)"[^>]*?(\schecked)?>/', $response->getContent(), $checkboxes);
        $this->assertSame(array_merge(...array_fill(0, 4, ['expanded_page', 'notice'])), $checkboxes[1]);
        $this->assertSame([false, true, true, false, true, true, false, false], array_map('boolval', $checkboxes[2]));
    }

    public function test_round_trip_and_invalid_batch(): void
    {
        (require database_path('migrations/2025_04_22_091310_create_expanded_pages_table.php'))->up();
        config(["session.driver" => "array"]);
        url()->forceRootUrl('http://localhost');
        $this->withoutMiddleware();
        $data = ['route_name' => 'memo', 'title' => '調査', 'title_en' => 'Memo',
            'page_type' => 'notice', 'notice_category' => 'important', 'summary' => "概要,\n補足", 'summary_en' => 'A "memo"',
            'body' => "<p>日本語,\n\"abc\"</p>", 'body_en' => '', 'seq' => 1, 'open' => 0];
        $page = ExpandedPage::create($data);
        $csv = $this->get('/admin/exp/export')->assertOk()->streamedContent();
        $import = fn ($text) => $this->post('/admin/exp/import', [
            'csv' => UploadedFile::fake()->createWithContent('pages.csv', $text),
        ]);
        $legacy = "route_name,title,title_en,body,body_en,seq,open";
        $this->assertStringStartsWith("\xEF\xBB\xBF".$legacy.",page_type,summary,summary_en,notice_category\n", $csv);
        $page->update(['title' => '変更', 'page_type' => 'expanded_page', 'summary' => null, 'summary_en' => null]);
        $import($csv . "developer,test,test,,,2,1,notice,,,other\n")->assertSessionHasErrors('csv');
        $import($csv . "new,test,test,,,2,1,invalid,,,other\n")->assertSessionHasErrors('csv');
        $import($csv . "new,test,test,,,2,1,notice,,".str_repeat('a', 256).",other\n")->assertSessionHasErrors('csv');
        $import($csv . "new,test,test,,,2,1,notice,,,invalid\n")->assertSessionHasErrors('csv');
        $this->assertSame('変更', $page->refresh()->title);
        $import($csv . "new,test,test,,,2,1,expanded_page,,,\n")->assertSessionHas('imported', 2);
        $this->assertDatabaseHas('expanded_pages', ['id' => $page->id] + $data);
        $this->assertDatabaseCount('expanded_pages', 2);
        $filtered = $this->post('/admin/exp/export', ['ids' => (string) $page->id])
            ->assertOk()->streamedContent();
        $this->assertSame($csv, $filtered);
        $this->post('/admin/exp/export', ['ids' => ''])->assertSessionHasErrors('ids');
        $this->post('/admin/exp/export', ['ids' => '1,invalid'])->assertSessionHasErrors('ids');
        $this->assertDatabaseHas('expanded_pages', ['route_name' => 'new', 'summary' => null, 'summary_en' => null]);
        $import($legacy.",page_type,summary,summary_en\nmemo,変更,Memo,,,1,0,notice,概要,Overview\n")->assertSessionHas('imported', 1);
        $this->assertSame('important', $page->refresh()->notice_category);
        $import($csv)->assertSessionHas('imported', 1);
        $import($legacy."\nmemo,変更,Memo,,,1,0\n")->assertSessionHas('imported', 1);
        $this->assertDatabaseHas('expanded_pages', ['route_name' => 'memo', 'title' => '変更',
            'page_type' => 'notice', 'notice_category' => 'important', 'summary' => $data['summary'], 'summary_en' => $data['summary_en']]);
    }
}


