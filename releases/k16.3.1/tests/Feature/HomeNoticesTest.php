<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeNoticesTest extends TestCase
{
    public function test_empty_notices(): void
    {
        app()->setLocale('ja');
        config(['home_notices' => []]);
        $this->view('kaikon::pages.home-notices')
            ->assertSee('現在、お知らせはありません。')->assertDontSee('<details', false);
    }

    public function test_home_notices_are_prioritized_and_escaped(): void
    {
        app()->setLocale('ja');
        config(['kaikon.LITERATURES' => 1, 'home_notices' => [
            ['category' => 'update', 'date' => '2026-12-15',
                'ja' => ['title' => '文献追加', 'body' => '18件']],
            ['category' => 'system', 'date' => '2026-12-17',
                'ja' => ['title' => '定期保守', 'body' => '夜間']],
            ['category' => 'important', 'date' => '2026-12-14',
                'ja' => ['title' => '脆弱性対応 <b>', 'body' => '<script>alert(1)</script>'],
                'en' => ['title' => 'Security update', 'body' => 'Resolved']],
        ]]);

        \Tests\Support\IsolatedDatabase::boot($this);
        $this->withoutVite();
        $page = $this->view('kaikon::pages.welcome', [
            'literatures_count' => 1, 'species_count' => 2,
            'literatures_last_update' => '2026.12.15', 'species_last_update' => '2026.12.15',
            'homeMosaic' => [],
        ]);
        $page->assertSeeInOrder(['id="myCarousel"', '重要なお知らせ', '脆弱性対応 &lt;b&gt;',
            '&lt;script&gt;alert(1)&lt;/script&gt;', 'システム情報', '更新情報', 'id="ModalLiteratureChart"'], false)
            ->assertDontSee('<script>alert(1)</script>', false);

        if ($file = getenv('KAIKON_NOTICE_HTML')) {
            file_put_contents($file, (string) $page);
        }

        app()->setLocale('en');
        $this->view('kaikon::pages.home-notices')
            ->assertSeeInOrder(['Important notice', 'Security update', 'Resolved', 'System information', '定期保守', 'Updates']);
    }
}
