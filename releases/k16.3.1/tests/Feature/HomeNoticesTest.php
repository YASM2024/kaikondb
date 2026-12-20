<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeNoticesTest extends TestCase
{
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
            'summary' => '<script>例</script>', 'summary_en' => 'Overview'] + $base);
        \App\Models\ExpandedPage::create(['route_name' => 'urgent', 'notice_category' => 'important', 'title' => '運営からのお願い', 'seq' => 3] + $base);
        \App\Models\ExpandedPage::create(['route_name' => 'maintenance', 'notice_category' => 'system', 'title' => '接続について', 'seq' => 4] + $base);
        $view()->assertSeeInOrder(['その他', '最初の表題', '<script>例</script>', '次の表題', '概要のみ',
            '重要なお知らせ', '運営からのお願い', 'システム情報', '接続について'])
            ->assertDontSee('下書き')->assertDontSee('一般情報')->assertDontSee('本文テスト')
            ->assertSee('href="'.route('expanded_page', 'first').'"', false);
        $this->get('/expanded/first')->assertOk()->assertSee('本文テスト');
        $this->get('/expanded/draft')->assertNotFound();
        app()->setLocale('en');
        $view()->assertSeeInOrder(['Other', 'News', 'Overview', 'Second', '概要のみ', 'Important notice', 'System information']);
    }
}
