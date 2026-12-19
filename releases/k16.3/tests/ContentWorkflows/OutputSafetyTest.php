<?php

use App\Models\ExpandedPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    IsolatedDatabase::boot($this);
    $this->withoutVite();
    $this->withHeader('User-Agent', 'KaikondbOutputSafetyTest/1.0');
});

test('photo filters bind Japanese text and quotes and paginate tied sort keys consistently', function () {
    if (! Route::has('photos.admin.entries')) {
        $this->markTestSkipped('PHOTOS is disabled');
    }
    Storage::fake('local');
    Storage::fake('public');
    $owner = IsolatedDatabase::userWithRole('Moderator', '010');
    $this->actingAs($owner);
    $term = "蝶のO'Neil";
    $ids = [];
    foreach (range(0, 25) as $i) {
        $id = DB::table('photos')->insertGetId([
            'code' => "sample-$i", 'url' => "photo-$i.png", 'thumbnail_url' => "thumb-$i.png",
            'photo_title' => $i ? sprintf("記録 %s %02d", $term, $i) : '別の記録',
            'user_id' => $owner->id, 'photographer' => 'Test', 'date' => '', 'place' => '',
            'memo' => '', 'heart' => 0, 'random_sp_id' => 0, 'delpass' => 'unused', 'error_count' => 0,
            'created_at' => '2026-01-01 12:00:00',
        ]);
        if ($i) {
            $ids[] = $id;
        }
    }
    $search = fn (array $options) => $this->getJson(route('photos.admin.entries', ['species' => $term] + $options));
    foreach (['asc' => $ids, 'desc' => array_reverse($ids)] as $dir => $expected) {
        $options = ['sort' => 'photo_title', 'dir' => $dir];
        $first = $search($options)->assertOk()->assertJsonPath('total', 25)->assertJsonCount(24, 'data');
        $last = $search($options + ['page' => 2])->assertOk()->assertJsonCount(1, 'data');
        expect([...$first->json('data.*.id'), ...$last->json('data.*.id')])->toBe($expected);
    }
    DB::enableQueryLog();
    $fallback = $search(['sort' => 'unknown', 'dir' => 'asc'])->assertOk();
    $queries = collect(DB::getQueryLog())->filter(fn ($entry) => in_array('%'.$term.'%', $entry['bindings'], true));
    DB::disableQueryLog();
    expect($queries)->not->toBeEmpty();
    foreach ($queries as $entry) {
        expect($entry['query'])->not->toContain($term);
    }
    expect($fallback->json('data.*.id'))->toBe(array_slice(array_reverse($ids), 0, 24));
    $invalidDirection = $search(['sort' => 'photo_title', 'dir' => 'unknown'])->assertOk();
    expect($invalidDirection->json('data.*.id'))->toBe($fallback->json('data.*.id'));
    $search(['sort' => 'created_at', 'page' => 2])->assertOk()->assertJsonPath('data.0.id', $ids[0]);
    $search(['dir' => ['asc']])->assertUnprocessable();
});

test('expanded page markup preserves safe links and table structure without extra attributes', function () {
    $source = '<table><tr><td colspan="2" rowspan="0">資料</td></tr></table>'
        .'<a href="https://example.test/a?x=1&amp;y=2">Web</a>'
        .'<a href="mailto:info@example.test">Mail</a><a href="#notes">Notes</a>'
        .'<img src="//example.test/icon.png" alt="画像"><p>&lt;本文&gt;</p>';
    $html = \App\Support\ExpandedPageHtml::render($source)->toHtml();
    expect($html)->toContain('<td colspan="2">資料</td>')
        ->toContain('href="https://example.test/a?x=1&amp;y=2"')
        ->toContain('href="mailto:info@example.test"')->toContain('href="#notes"')
        ->toContain('画像<p>&lt;本文&gt;</p>')->not->toContain('<img');
    expect(\App\Support\ExpandedPageHtml::render($html)->toHtml())->toBe($html);
});

test('expanded pages preserve Bootstrap classes and filter unrelated names', function () {
    $classes = 'rounded bg-danger-subtle alert alert-danger border-start border-4 '
        .'justify-content-md-between col-xxl-6 text-bg-primary visually-hidden ssj text-left';
    $source = '<div class="'.$classes.'  unknown com">Notice</div>';
    expect(\App\Support\ExpandedPageHtml::render($source)->toHtml())
        ->toBe('<div class="'.$classes.'">Notice</div>');
});

test('expanded tabs and accordion controls reference only local panels', function () {
    $source = '<nav class="nav nav-tabs" role="tablist">'
        .'<button id="first" class="nav-link active" data-bs-toggle="tab" data-bs-target="#one" aria-controls="one">One</button>'
        .'<a class="nav-link" data-toggle="pill" href="#two">Two</a></nav>'
        .'<div class="tab-content"><div id="one" class="tab-pane fade show active" aria-labelledby="first">A</div>'
        .'<div id="two" class="tab-pane">B</div></div>'
        .'<div id="group" class="accordion"><a data-bs-toggle="collapse" href="#details" aria-expanded="false">More</a>'
        .'<div class="accordion-collapse collapse" id="details" data-bs-parent="#group">Details</div></div>'
        .'<button onclick="bad()" data-bs-toggle="collapse" data-bs-target="#outside">Bad</button>'
        .'<a data-toggle="tab" data-target="#one,body" data-parent="#outside">Bad</a>';
    $html = \App\Support\ExpandedPageHtml::render($source)->toHtml();
    expect($html)->toContain('<nav class="nav nav-tabs" role="tablist">', 'type="button"', 'aria-controls="expanded-one"',
        'data-bs-toggle="tab" data-bs-target="#expanded-one"', 'aria-labelledby="expanded-first"',
        'data-bs-toggle="pill" data-bs-target="#expanded-two"', 'class="tab-pane fade show active"',
        'data-bs-toggle="collapse" data-bs-target="#expanded-details"', 'aria-expanded="false"',
        'class="accordion-collapse collapse"', 'data-bs-parent="#expanded-group"')
        ->not->toContain('onclick', 'outside', ',body');
});

test('expanded CSS stays inside the body and keeps local anchors', function () {
    $source = '<style>body, div > .photo {display:flex;position:fixed;gap:1rem}'
        .'@media (min-width: 50em) {#notes {display:none}}'
        .'[data-secret] {display:block} .photo {width:url(/track)}</style>'
        .'<form><style>div {visibility:hidden}</style></form>'
        .'<div><img class="photo" src="/sample.jpg" style="width:100%;height:expression(bad)">'
        .'<a href="#notes">link</a><p id="notes">text</p></div>';
    $html = \App\Support\ExpandedPageHtml::render($source)->toHtml();
    expect($html)->toBe('<style>[data-expanded-body] body{display:flex;gap:1rem}'
        .'[data-expanded-body] div>[data-expanded-class~="photo"]{display:flex;gap:1rem}'
        .'@media (min-width:50em){[data-expanded-body] #expanded-notes{display:none}}</style>'
        .'<div><img data-expanded-class="photo" style="width:100%" src="/sample.jpg">'
        .'<a href="#expanded-notes">link</a><p id="expanded-notes">text</p></div>');
});

test('expanded content is filtered on display for public and preview in both languages', function () {
    $body = '<h2 class="mb-4 unknown">調査 &amp; 記録</h2><p style="color:red"><strong>観察</strong>'
        .'<a href="/photos" title="一覧" data-extra="omit">写真</a>'
        .'<a href="ftp://example.test/">資料</a><img src="/sample.jpg" alt="標本"></p>'
        .'<div class="row d-none d-md-flex unknown"><div class="col-md-6">管理運営</div></div>'
        .'<div class="d-md-none">管理運営</div>'
        .'<style>/* layout */ .phone {display:none} @media screen and (max-width: 767px) {'
        .'.phone { display:block !important } #desktop { display:none } }'
        .'body, .phone {position:fixed;background-image:url(https://invalid.test/bg)}'
        .'@import "https://invalid.test/css";</style>'
        .'<div class="phone" style="max-width: 100%;position:fixed" onclick="bad()">小画面用</div>'
        .'<div id="desktop">大画面用</div>'
        .'<aside>補足</aside><form>除外するフォーム</form>';
    $page = ExpandedPage::create(['route_name' => 'fieldnotes', 'open' => 1, 'seq' => 1,
        'title' => '資料 <標本>', 'title_en' => 'Notes', 'body' => $body, 'body_en' => 'English '.$body]);
    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    foreach (['ja', 'en'] as $language) {
        foreach ([false, true] as $preview) {
            auth()->forgetGuards();
            if ($preview) {
                $this->actingAs($admin);
            }
            $path = $preview ? '/admin/exp/fieldnotes/preview' : '/expanded/fieldnotes';
            $response = $this->withSession(['locale' => $language])->get($path)->assertOk();
            $html = $response->getContent();
            if ($dir = getenv('KAIKON_E2E_HTML')) {
                file_put_contents($dir.'/expanded-'.$language.($preview ? '-preview' : '').'.html', $html);
                file_put_contents($dir.'/detail.html', view('kaikon::photos.partials.modal-detail')->render());
            }
            $response->assertSee('<h2 class="mb-4">調査 &amp; 記録', false)
                ->assertSee('max-width:100%', false)->assertSee('display:block!important', false)
                ->assertDontSee('invalid.test')->assertDontSee('onclick="bad()"', false)
                ->assertDontSee('position:fixed', false)
                ->assertSee('<div class="row d-none d-md-flex"><div class="col-md-6">管理運営</div></div>', false)
                ->assertSee('<div class="d-md-none">管理運営</div>', false)
                ->assertSee('<strong>観察</strong>', false)->assertSee('href="/photos"', false)
                ->assertSee('alt="標本"', false)->assertSee('補足')
                ->assertDontSee('color:red', false)->assertDontSee('data-extra="omit"', false)
                ->assertDontSee('ftp://example.test/', false)->assertDontSee('除外するフォーム');
            if ($language === 'en') {
                $response->assertSee('English ');
            }
            if ($preview) {
                $response->assertSee('【プレビュー】');
            }
        }
    }
    expect($page->refresh()->body)->toBe($body);
    expect($page->body_en)->toBe('English '.$body);
});
