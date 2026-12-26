<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

test('taxon API results, selectors and CSV downloads follow code order', function () {
    IsolatedDatabase::boot($this);
    $this->withoutVite();
    $this->withHeader('User-Agent', 'KaikondbTaxonOrderTest/1.0');

    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    $otherOrder = DB::table('orders')->insertGetId(['code' => '002', 'order' => 'Other', 'order_ja' => '他の目']);
    $order = DB::table('orders')->insertGetId(['code' => '001', 'order' => 'Target', 'order_ja' => '対象目']);
    $otherFamily = createTaxonOrderFamily($order, '001002');
    $family = createTaxonOrderFamily($order, '001001');
    $separateFamily = createTaxonOrderFamily($otherOrder, '002001');

    $species = [];
    foreach ([
        ['002001001', $otherOrder, $separateFamily, 'Taxon C'],
        ['001002001', $order, $otherFamily, 'Taxon B'],
        ['001001002', $order, $family, 'Taxon A'],
        ['001001001', $order, $family, 'Taxon Z'],
    ] as [$code, $orderId, $familyId, $name]) {
        $species[$code] = DB::table('speciess')->insertGetId([
            'code' => $code, 'order_id' => $orderId, 'family_id' => $familyId,
            'species_ja' => $name, 'ginus' => 'Taxon', 'species' => $name, 'random_key' => $code,
        ]);
    }

    $this->actingAs($admin);
    foreach ([
        ['/master/order/show', ['001', '002']],
        ['/master/order/show_enabled', ['001', '002']],
        ["/master/family/show?order_id=$order", ['001001', '001002']],
        ["/master/species/show?family_id=$family", ['001001001', '001001002']],
        ['/master/species/show?keyword=Taxon', ['001001001', '001001002', '001002001', '002001001']],
    ] as [$url, $codes]) {
        $response = $this->getJson($url)->assertOk();
        expect(array_column($response->json(), 'code'))->toBe($codes);
    }

    foreach ([
        ['/master/order/download', 2, ['Target', 'Other']],
        ['/master/family/download', 1, ['001001', '001002', '002001']],
        ['/master/species/download', 4, ['001001001', '001001002', '001002001', '002001001']],
    ] as [$url, $column, $values]) {
        $response = $this->get($url)->assertOk();
        $rows = explode("\n", trim($response->getContent()));
        array_shift($rows);
        $actual = array_map(fn (string $row): string => str_getcsv($row, ',', '"', '')[$column], $rows);
        expect($actual)->toBe($values);
    }

    if (! Route::has('species') || ! Route::has('literatures')) {
        return;
    }

    $journal = DB::table('journals')->insertGetId([
        'journal_name_ja' => 'テスト誌', 'journal_name_en' => 'Test Journal', 'journal_code' => 1,
        'category' => 1, 'publisher' => 'Test', 'url' => '', 'provided_by' => '',
    ]);
    $literature = DB::table('literatures')->insertGetId([
        'code' => 1, 'author' => 'Test', 'title' => 'Test', 'year' => 2024, 'random_id' => 'taxon-order-test',
        'journal_id' => $journal, 'vol_no' => '1', 'page' => '1', 'language_id' => 1,
        'inventory' => 1, 'user_id' => $admin->id,
    ]);
    foreach ([$otherOrder, $order] as $orderId) {
        DB::table('literature_order')->insert(['literature_id' => $literature, 'order_id' => $orderId]);
    }
    $municipality = DB::table('municipalities')->insertGetId([
        'municipality_code' => 1, 'municipality_ja' => 'テスト市', 'municipality_en' => 'Test City',
    ]);
    foreach ($species as $speciesId) {
        DB::table('records')->insert([
            'literature_id' => $literature, 'species_id' => $speciesId, 'municipality_id' => $municipality,
            'user_id' => $admin->id,
        ]);
    }

    foreach ([
        ['/species/search', 'order_id', [$order, $otherOrder]],
        ["/species/search?category=order&code=$order", 'code', ['001001', '001002']],
        ['/species/search?category=family&code=001001', 'random_key', ['001001001', '001001002']],
        ['/species/search?keyword=Taxon', 'random_key', ['001001001', '001001002', '001002001', '002001001']],
    ] as [$url, $field, $values]) {
        $response = $this->getJson($url)->assertOk();
        expect(array_column($response->json('data'), $field))->toBe($values);
    }

    foreach (['/species', '/literatures'] as $url) {
        $response = $this->get($url)->assertOk();
        expect($response->viewData('orders')->pluck('order_id')->all())->toBe([$order, $otherOrder]);
        foreach (['searchPostTabs', 'form', 'keyword'] as $id) {
            expect(substr_count($response->getContent(), 'id="'.$id.'"'))->toBe(1);
        }
        if ($url === '/literatures') {
            $response->assertSeeInOrder(['id="keyword"', 'name="order_id"', 'name="journal_code"'], false);
        }
        if ($url === '/species') {
            $response->assertSeeInOrder([
                'id="searchPostTabs"', 'id="keyword"', 'id="order-list"',
                'data-order-id="'.$order.'" data-count="3"',
                'data-order-id="'.$otherOrder.'" data-count="1"',
            ], false);
        }
    }

    $response = $this->get('/literatures/taxon-order-test/species')->assertOk();
    $groups = $response->viewData('groupedSpecies');
    expect($groups->keys()->all())->toBe([$order, $otherOrder]);
    expect($groups[$order]->keys()->all())->toBe([$family, $otherFamily]);
    expect($groups[$order][$family]->pluck('code')->values()->all())->toBe(['001001001', '001001002']);
});

function createTaxonOrderFamily(int $order, string $code): int
{
    return DB::table('families')->insertGetId([
        'order_id' => $order, 'code' => $code, 'family' => "Test $code", 'family_ja' => "テスト科 $code",
    ]);
}

