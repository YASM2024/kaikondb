<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MunicipalitySeeder extends Seeder
{
    private const CSV_HEADER = [
        '都道府県番号', '団体コード', '都道府県名（漢字）',
        '市区町村名（漢字）', '都道府県名（カナ）', '市区町村名（カナ）',
    ];

    public function run(?string $csvPath = null): void
    {
        $csvPath ??= __DIR__.'/data/000925835.csv';
        if (!is_readable($csvPath)) {
            throw new RuntimeException("自治体CSVを読み込めません: {$csvPath}");
        }

        $handle = fopen($csvPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException("自治体CSVを開けません: {$csvPath}");
        }

        $rows = [];
        $codes = [];
        $line = 1;
        try {
            if (fread($handle, 3) !== "\xEF\xBB\xBF") {
                rewind($handle);
            }
            if (fgetcsv($handle, escape: '') !== self::CSV_HEADER) {
                throw new RuntimeException("自治体CSVのヘッダーが不正です: {$csvPath}");
            }

            while (($row = fgetcsv($handle, escape: '')) !== false) {
                $line++;
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== count(self::CSV_HEADER) || !mb_check_encoding($row, 'UTF-8')) {
                    throw new RuntimeException("自治体CSVの{$line}行目の列数または文字コードが不正です: {$csvPath}");
                }

                [$prefecture, $code, $prefectureName, $municipalityName] = array_map('trim', $row);
                if (!preg_match('/^(0[1-9]|[1-3][0-9]|4[0-7])$/D', $prefecture)
                    || !preg_match('/^[0-9]{6}$/D', $code)
                    || !str_starts_with($code, $prefecture)
                    || $prefectureName === '') {
                    throw new RuntimeException("自治体CSVの{$line}行目の都道府県番号、団体コード、または都道府県名が不正です: {$csvPath}");
                }
                if (isset($codes[$code])) {
                    throw new RuntimeException("自治体CSVの{$line}行目の団体コード {$code} が重複しています: {$csvPath}");
                }

                $codes[$code] = true;
                $rows[] = [
                    'municipality_code' => $code,
                    'municipality_ja' => $municipalityName === '' ? $prefectureName : $municipalityName,
                    'municipality_en' => '',
                    'status' => '1',
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            throw new RuntimeException("自治体CSVにデータ行がありません: {$csvPath}");
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('municipalities')->insert($chunk);
            }
        });
    }
}
