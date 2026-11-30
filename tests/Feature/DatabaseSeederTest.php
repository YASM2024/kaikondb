<?php

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Support\Facades\DB;

test('default seed loads municipalities and landmarks from their respective sources', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('municipalities', [
        'municipality_code' => 10006,
        'municipality_ja' => '北海道',
    ]);
    $this->assertDatabaseHas('municipalities', [
        'municipality_code' => 11002,
        'municipality_ja' => '札幌市',
    ]);
    expect(DB::table('landmarks')->count())->toBeGreaterThan(0);
});

test('invalid municipality CSV is rejected before inserting any rows', function (string $header, string $row, string $error) {
    $path = tempnam(sys_get_temp_dir(), 'municipalities-');
    file_put_contents($path, $header."\n01,010006,北海道,,ﾎｯｶｲﾄﾞｳ,\n".$row."\n");

    try {
        expect(fn () => (new MunicipalitySeeder)->run($path))
            ->toThrow(RuntimeException::class, $error);
        $this->assertDatabaseCount('municipalities', 0);
    } finally {
        unlink($path);
    }
})->with(function () {
    $header = '都道府県番号,団体コード,都道府県名（漢字）,市区町村名（漢字）,都道府県名（カナ）,市区町村名（カナ）';

    yield 'wrong header' => ['id,label,lat,lon,pattern,prefecture_ids', '', 'ヘッダーが不正'];
    yield 'wrong number of columns' => [$header, '01,011002,北海道,札幌市', '列数または文字コードが不正'];
    yield 'mismatched prefecture' => [$header, '02,011002,青森県,青森市,ｱｵﾓﾘｹﾝ,ｱｵﾓﾘｼ', '都道府県番号、団体コード、または都道府県名が不正'];
    yield 'duplicate code' => [$header, '01,010006,北海道,,ﾎｯｶｲﾄﾞｳ,', '団体コード 010006 が重複'];
});
