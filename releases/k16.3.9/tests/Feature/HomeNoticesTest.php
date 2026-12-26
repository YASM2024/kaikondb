<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Support\HomeNotices;
use Illuminate\Support\Facades\Storage;

class HomeNoticesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_legacy_notice_editor_updates_json_and_rejects_stale_changes(): void
    {
        \Tests\Support\IsolatedDatabase::boot($this);
        $this->withoutVite();
        url()->forceRootUrl('http://localhost');
        $this->actingAs(\Tests\Support\IsolatedDatabase::userWithRole('Administrator', '999'));
        config(['home_notices' => []]);
        $url = '/admin/exp/notices';
        $this->get($url)->assertOk()->assertSee('保存して公開');
        $data = ['index' => -1, 'action' => 'save', 'version' => HomeNotices::version([]),
            'date' => '2026-12-18', 'category' => 'update', 'title' => '追加', 'body' => '本文'];
        $this->post($url, $data + ['title_en' => 'Test'])->assertSessionHasErrors('body_en');
        $this->post($url, $data)->assertSessionHas('status');
        $this->get($url)->assertOk()->assertSee('本文');
        $data['index'] = 0;
        $data['title'] = '変更後';
        $this->post($url, $data)->assertSessionHasErrors('version');
        $data['version'] = HomeNotices::version(HomeNotices::all());
        $this->post($url, $data)->assertSessionHas('status');
        $this->get($url)->assertOk()->assertSee('変更後');
        $this->post($url, ['action' => 'delete', 'index' => 0, 'version' => HomeNotices::version(HomeNotices::all())])
            ->assertSessionHas('status');
        $this->assertSame([], HomeNotices::all());
    }

    public function test_page_links_are_independent_of_public_access(): void
    {
        \Tests\Support\IsolatedDatabase::boot($this);
        $this->withoutVite();
        url()->forceRootUrl('http://localhost');
        $page = \App\Models\ExpandedPage::create([
            'route_name' => 'sample', 'title' => 'Sample', 'title_en' => 'Sample',
            'body' => 'Sample body', 'body_en' => 'Sample body', 'open' => 1, 'seq' => 1,
            'page_type' => 'notice', 'notice_category' => 'system',
        ]);
        $this->withoutMiddleware();
        foreach (['both' => [true, true], 'notice' => [false, true],
                  'none' => [false, false], 'expanded_page' => [true, false]] as $type => [$footer, $home]) {
            $this->postJson('/admin/exp/update', ['id' => $page->id, 'page_type' => $type])->assertJsonPath('res', 0);
            $this->assertSame($footer, (new \App\View\Components\SiteFooter)->expandedPages->contains('route_name', 'sample'));
            $this->assertSame($home, str_contains((string) $this->view('kaikon::pages.home-notices'), '/expanded/sample'));
            $this->get('/expanded/sample')->assertOk()->assertSee('Sample body');
        }
    }

    public function test_home_shows_only_published_notices_and_links_to_body(): void
    {
        \Tests\Support\IsolatedDatabase::boot($this);
        $this->withoutVite();
        url()->forceRootUrl('http://localhost');
        app()->setLocale('ja');
        $view = fn () => $this->view('kaikon::pages.home-notices');
        $base = ['page_type' => 'notice', 'open' => 1, 'seq' => 2,
            'title_en' => 'News', 'body' => '<p>本文テスト</p>', 'body_en' => 'Details'];
        foreach ([
            ['route_name' => 'draft', 'title' => '下書き', 'open' => 0],
            ['route_name' => 'info', 'title' => '一般情報', 'page_type' => 'expanded_page'],
        ] as $row) {
            \App\Models\ExpandedPage::create($row + $base);
        }
        $view()->assertSee('現在、お知らせはありません。');
        \App\Models\ExpandedPage::create(['route_name' => 'second', 'title' => '次の表題',
            'summary' => '概要のみ', 'title_en' => 'Second'] + $base);
        \App\Models\ExpandedPage::create(['route_name' => 'first', 'title' => '最初の表題', 'seq' => 1,
            'created_at' => '2026-03-05 12:00:00',
            'summary' => '<script>例</script>', 'summary_en' => 'Overview'] + $base);
        \App\Models\ExpandedPage::create(['route_name' => 'urgent', 'notice_category' => 'important', 'title' => '運営からのお願い', 'seq' => 3] + $base);
        \App\Models\ExpandedPage::create(['route_name' => 'maintenance', 'notice_category' => 'system', 'title' => '接続について', 'seq' => 4] + $base);
        $view()->assertSee('datetime="2026-03-05"', false)
            ->assertSeeInOrder(['その他', '2026年3月5日', '最初の表題', '<script>例</script>', '次の表題', '概要のみ',
            '重要なお知らせ', '運営からのお願い', 'システム情報', '接続について'])
            ->assertDontSee('下書き')->assertDontSee('一般情報')->assertDontSee('本文テスト')
            ->assertSee('href="'.route('expanded_page', 'first').'"', false);
        $this->get('/expanded/first')->assertOk()->assertSee('本文テスト');
        $this->get('/expanded/draft')->assertNotFound();
        app()->setLocale('en');
        $view()->assertSeeInOrder(['Other', 'News', 'Overview', 'Second', '概要のみ', 'Important notice', 'System information']);
    }
}
