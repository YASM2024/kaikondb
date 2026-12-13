<?php

namespace Tests\Feature;

use App\Models\ExpandedPage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ExpandedPageCsvTest extends TestCase
{
    public function test_round_trip_and_invalid_batch(): void
    {
        config(['database.default' => 'csv_test', 'database.connections.csv_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        (require database_path('migrations/2025_04_22_091310_create_expanded_pages_table.php'))->up();
        config(["session.driver" => "array"]);
        url()->forceRootUrl('http://localhost');
        $this->withoutMiddleware();
        $data = ['route_name' => 'memo', 'title' => '調査', 'title_en' => 'Memo',
            'body' => "<p>日本語,\n\"abc\"</p>", 'body_en' => '', 'seq' => 1, 'open' => 0];
        $page = ExpandedPage::create($data);
        $csv = $this->get('/admin/exp/export')->assertOk()->streamedContent();
        $import = fn ($text) => $this->post('/admin/exp/import', [
            'csv' => UploadedFile::fake()->createWithContent('pages.csv', $text),
        ]);
        $page->update(['title' => '変更']);
        $import($csv . "developer,test,test,,,2,1\n")->assertSessionHasErrors('csv');
        $this->assertSame('変更', $page->refresh()->title);
        $import($csv . "new,test,test,,,2,1\n")->assertSessionHas('imported', 2);
        $this->assertDatabaseHas('expanded_pages', ['id' => $page->id] + $data);
        $this->assertDatabaseCount('expanded_pages', 2);
    }
}


