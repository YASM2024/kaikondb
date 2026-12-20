<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    IsolatedDatabase::boot($this);
    $this->withHeader('User-Agent', 'KaikondbSearchResultsTest/1.0');
});

test('literature search sorts by publication year descending', function () {
    if (! Route::has('literatures')) {
        $this->markTestSkipped('LITERATURES is disabled');
    }

    $user = User::factory()->create();
    $journal = DB::table('journals')->insertGetId([
        'journal_name_ja' => 'テスト誌', 'journal_name_en' => 'Test Journal', 'journal_code' => 1,
        'category' => 1, 'publisher' => 'Test', 'url' => '', 'provided_by' => '',
    ]);

    $order = DB::table('orders')->insertGetId(['code' => '001', 'order' => 'Test Order', 'order_ja' => 'テスト目']);

    // 発行年と登録順を変え、ID順の実装ではテストが失敗するようにする。
    foreach ([2015, 2024, 2020] as $year) {
        $literature = DB::table('literatures')->insertGetId([
            'code' => $year, 'author' => 'Search Fixture',
            'title' => "Search Fixture $year", 'random_id' => "search-$year",
            'year' => $year, 'vol_no' => '1', 'page' => '1', 'journal_id' => $journal,
            'language_id' => 1, 'inventory' => 0, 'user_id' => $user->id,
        ]);
        DB::table('literature_order')->insert(['literature_id' => $literature, 'order_id' => $order]);
    }

    $response = $this->getJson('/literatures/search?keyword=Search%20Fixture')
        ->assertOk()->assertJsonPath('error', false);

    expect(array_column($response->json('data'), 'random_id'))
        ->toBe(['search-2024', 'search-2020', 'search-2015']);
});

test('specimen search sorts public specimens by collection date descending', function () {
    if (! Route::has('specimens')) {
        $this->markTestSkipped('SPECIMENS is disabled');
    }

    $user = User::factory()->create();
    $license = DB::table('licenses')->insertGetId(['code' => 'TEST', 'name' => 'Test License']);
    $publicIds = [];
    foreach (['2024-2-1〜2024-2-3', '2024/12/1', '2024年6月', '不明'] as $date) {
        $publicIds[] = DB::table('specimens')->insertGetId([
            'user_id' => $user->id, 'license_id' => $license, 'is_public' => true,
            'species' => 'Search Fixture', 'collection_date_text' => $date,
        ]);
    }
    DB::table('specimens')->insert([
        'user_id' => $user->id, 'license_id' => $license, 'is_public' => false,
        'species' => 'Search Fixture', 'collection_date_text' => '2025',
    ]);

    $response = $this->getJson('/specimens/search?q=Search%20Fixture')->assertOk();

    expect(array_column($response->json('data'), 'id'))->toBe([$publicIds[1], $publicIds[2], $publicIds[0], $publicIds[3]]);
    expect(array_column($response->json('data'), 'license_name'))->toBe(array_fill(0, 4, 'Test License'));
});

test('photo search sorts approved photos by capture date descending', function () {
    if (! Route::has('photos')) {
        $this->markTestSkipped('PHOTOS is disabled');
    }

    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->create();
    $approvedIds = [];
    foreach (['2024-2-1', '2024/12/1', '2024年6月3日', '不明', '2025-01-01'] as $index => $date) {
        $approved = $index < 4;
        $id = DB::table('photos')->insertGetId([
            'code' => "search-$date", 'url' => "search-$index.png", 'thumbnail_url' => "thumb-$index.png",
            'photo_title' => 'Search Fixture', 'date' => $date, 'place' => '', 'photographer' => 'Test',
            'user_id' => $user->id, 'memo' => '', 'heart' => 0, 'random_sp_id' => '0',
            'approved_at' => $approved ? now() : null, 'delpass' => 'unused', 'error_count' => 0,
        ]);
        if ($approved) {
            $approvedIds[] = $id;
        }
    }

    $response = $this->getJson('/photos/search?keyword=Search%20Fixture')
        ->assertOk()->assertJsonPath('error', false);

    expect(array_column($response->json('data'), 'id'))->toBe([$approvedIds[1], $approvedIds[2], $approvedIds[0], $approvedIds[3]]);
});

test('distribution record search sorts by literature publication year descending', function () {
    if (! Route::has('species')) {
        $this->markTestSkipped('INVENTORY is disabled');
    }

    $user = User::factory()->create();
    $journal = DB::table('journals')->insertGetId([
        'journal_name_ja' => 'テスト誌', 'journal_name_en' => 'Test Journal', 'journal_code' => 1,
        'category' => 1, 'publisher' => 'Test', 'url' => '', 'provided_by' => '',
    ]);
    $order = DB::table('orders')->insertGetId(['code' => '001', 'order' => 'Test Order', 'order_ja' => 'テスト目']);
    $family = DB::table('families')->insertGetId([
        'code' => '001001', 'family' => 'Test Family', 'family_ja' => 'テスト科', 'order_id' => $order,
    ]);
    $species = DB::table('speciess')->insertGetId([
        'code' => '001001001', 'ginus' => 'Test', 'species' => 'Species',
        'species_ja' => 'テスト種', 'order_id' => $order, 'family_id' => $family, 'random_key' => 'search-record-species',
    ]);
    $municipality = DB::table('municipalities')->insertGetId([
        'municipality_code' => 1, 'municipality_ja' => 'テスト市', 'municipality_en' => 'Test City',
    ]);

    foreach ([2015, 2024, 2020, 2025, 2026] as $year) {
        $literature = DB::table('literatures')->insertGetId([
            'code' => $year, 'year' => $year, 'author' => 'Test', 'title' => "Test $year",
            'random_id' => "record-reference-$year", 'journal_id' => $journal, 'vol_no' => '1', 'page' => '1',
            'language_id' => 1, 'inventory' => 1, 'user_id' => $user->id, 'deleted_at' => $year === 2026 ? now() : null,
        ]);
        DB::table('records')->insert([
            'literature_id' => $literature, 'species_id' => $species,
            'municipality_id' => $municipality, 'user_id' => $user->id, 'deleted_at' => $year === 2025 ? now() : null,
        ]);
    }

    $response = $this->getJson('/records/search')->assertOk();
    expect(array_column($response->json('data'), 'publication_year'))->toBe([2024, 2020, 2015]);

    $response = $this->getJson('/species/search-record-species/show')->assertOk();
    expect(array_column($response->json('literatures'), 'code'))
        ->toBe(['record-reference-2024', 'record-reference-2020', 'record-reference-2015']);
});

