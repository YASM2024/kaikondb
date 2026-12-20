<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JsonException;
use RuntimeException;

class LandmarkSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const CSV_HEADERS = ['id', 'label', 'lat', 'lon', 'pattern', 'prefecture_ids'];

    /**
     * @var list<string>
     */
    private const PATTERNS = ['mountain', 'urban'];

    /**
     * prefecture_ids は都道府県ごとに1行へ展開する。
     * 地図と地点マスタは prefecture_id 単位で読むため、県境の地点は同じ code の行を県の数だけ入れる。
     */
    public function run(): void
    {
        $dataDir = __DIR__.'/data';
        $this->validateDataFiles($dataDir);

        $sortOrder = [];
        foreach ($this->landmarksJsonFiles($dataDir) as $jsonPath) {
            $this->insertLandmarksJson($jsonPath, $sortOrder);
        }
    }

    /**
     * @param  array<int, int>  $sortOrder
     */
    private function insertLandmarksJson(string $path, array &$sortOrder): void
    {
        $raw = file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) $raw) ?? (string) $raw;
        $data = json_decode($raw, true);
        $filenamePrefectureId = $this->filenamePrefectureId(basename($path));

        foreach ($data['points'] as $point) {
            $code = trim($point['id']);
            $prefectureIds = $point['prefecture_ids'] ?? [$filenamePrefectureId];
            foreach ($prefectureIds as $value) {
                $prefectureId = (int) $value;
                $order = $sortOrder[$prefectureId] ?? 0;
                $sortOrder[$prefectureId] = $order + 1;

                DB::table('landmarks')->insert([
                    'prefecture_id' => $prefectureId,
                    'code' => $code,
                    'label' => trim($point['label']),
                    'lat' => (float) $point['lat'],
                    'lon' => (float) $point['lon'],
                    'pattern' => $point['pattern'],
                    'sort_order' => $order,
                ]);
            }
        }
    }

    /**
     * data ディレクトリの取り込み対象を検証する。
     * 対象は *landmarks*.json すべてと、更新日時が最新の *landmarks*.csv 1件。
     * id はその全体で一意にする。
     *
     * @throws RuntimeException
     */
    private function validateDataFiles(string $dataDir): void
    {
        $seenIds = [];

        foreach ($this->landmarksJsonFiles($dataDir) as $path) {
            $this->validateLandmarksJson($path, $seenIds);
        }

        $csvPath = $this->resolveLatestFile($dataDir, '*landmarks*.csv');
        if ($csvPath !== null) {
            $this->validateLandmarksCsv($csvPath, $seenIds);
        }
    }

    /**
     * @param  array<string, string>  $seenIds
     */
    private function validateLandmarksJson(string $path, array &$seenIds): void
    {
        $base = basename($path);
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("{$base} を読めません。");
        }

        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (! mb_check_encoding($raw, 'UTF-8')) {
            throw new RuntimeException("{$base} は UTF-8 にしてください。");
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException("{$base} を JSON として読めません。");
        }

        if (! is_array($data) || ! array_key_exists('points', $data)) {
            throw new RuntimeException("{$base} に points がありません。");
        }
        if (! is_array($data['points']) || ! array_is_list($data['points']) || $data['points'] === []) {
            throw new RuntimeException("{$base} の points は1件以上の配列にしてください。");
        }

        $filenamePrefectureId = $this->filenamePrefectureId($base);

        foreach ($data['points'] as $index => $point) {
            $where = "{$base} の points[{$index}]";
            if (! is_array($point) || array_is_list($point)) {
                throw new RuntimeException("{$where} はオブジェクトにしてください。");
            }

            $this->validatePoint($point, $where, $seenIds, $filenamePrefectureId, false);
        }
    }

    /**
     * @param  array<string, string>  $seenIds
     */
    private function validateLandmarksCsv(string $path, array &$seenIds): void
    {
        $base = basename($path);
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("{$base} を読めません。");
        }
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (! mb_check_encoding($raw, 'UTF-8')) {
            throw new RuntimeException("{$base} は UTF-8 にしてください。");
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException("{$base} を開けません。");
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '\\');
            if ($header === false) {
                throw new RuntimeException("{$base} にヘッダがありません。");
            }

            $columns = $this->csvColumnIndex($header, $base);
            $dataRows = 0;
            $rowNumber = 1;

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $rowNumber++;
                if ($this->isBlankCsvRow($row)) {
                    continue;
                }
                if (count($row) !== count(self::CSV_HEADERS)) {
                    throw new RuntimeException("{$base} の {$rowNumber} 行目の列数がヘッダと一致しません。");
                }

                $dataRows++;
                $where = "{$base} の {$rowNumber} 行目";
                $this->validatePoint([
                    'id' => $row[$columns['id']],
                    'label' => $row[$columns['label']],
                    'lat' => $row[$columns['lat']],
                    'lon' => $row[$columns['lon']],
                    'pattern' => $row[$columns['pattern']],
                    'prefecture_ids' => $row[$columns['prefecture_ids']],
                ], $where, $seenIds, null, true);
            }

            if ($dataRows === 0) {
                throw new RuntimeException("{$base} に地点がありません。");
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<string, mixed>  $point
     * @param  array<string, string>  $seenIds
     */
    private function validatePoint(
        array $point,
        string $where,
        array &$seenIds,
        ?int $filenamePrefectureId,
        bool $fromCsv
    ): void {
        $this->rememberId($point['id'] ?? null, $where, $seenIds);
        $this->validateLabel($point['label'] ?? null, $where);
        $this->validateCoordinate($point['lat'] ?? null, $where, 'lat', -90, 90, $fromCsv);
        $this->validateCoordinate($point['lon'] ?? null, $where, 'lon', -180, 180, $fromCsv);
        $this->validatePattern($point['pattern'] ?? null, $where);
        $this->validatePrefectureIds($point['prefecture_ids'] ?? null, $where, $filenamePrefectureId, $fromCsv);
    }

    /**
     * @param  array<string, string>  $seenIds
     */
    private function rememberId(mixed $value, string $where, array &$seenIds): void
    {
        if (! is_string($value)) {
            throw new RuntimeException("{$where} の id がありません。");
        }

        $id = trim($value);
        if (preg_match('/^[a-z0-9_]{1,16}$/', $id) !== 1) {
            throw new RuntimeException("{$where} の id は半角の英小文字・数字・アンダースコアで1〜16文字にしてください。");
        }
        if (isset($seenIds[$id])) {
            throw new RuntimeException("{$where} の id {$id} は {$seenIds[$id]} と重複しています。");
        }

        $seenIds[$id] = $where;
    }

    private function validateLabel(mixed $value, string $where): void
    {
        if (! is_string($value)) {
            throw new RuntimeException("{$where} の label がありません。");
        }

        $label = trim($value);
        if ($label === '') {
            throw new RuntimeException("{$where} の label が空です。");
        }
        if (mb_strlen($label) > 255) {
            throw new RuntimeException("{$where} の label は255文字以内にしてください。");
        }
    }

    private function validateCoordinate(
        mixed $value,
        string $where,
        string $field,
        float $min,
        float $max,
        bool $fromCsv
    ): void {
        if ($fromCsv) {
            if (! is_string($value) || preg_match('/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/', trim($value)) !== 1) {
                throw new RuntimeException("{$where} の {$field} は数値で指定してください。");
            }
            $number = (float) trim($value);
        } elseif (is_int($value) || is_float($value)) {
            $number = (float) $value;
        } else {
            throw new RuntimeException("{$where} の {$field} は数値で指定してください。");
        }

        if (! is_finite($number) || $number < $min || $number > $max) {
            throw new RuntimeException("{$where} の {$field} は {$min}〜{$max} の範囲で指定してください。");
        }
    }

    private function validatePattern(mixed $value, string $where): void
    {
        if (! is_string($value) || ! in_array($value, self::PATTERNS, true)) {
            throw new RuntimeException("{$where} の pattern は mountain または urban にしてください。");
        }
    }

    private function validatePrefectureIds(
        mixed $raw,
        string $where,
        ?int $filenamePrefectureId,
        bool $fromCsv
    ): void {
        if ($fromCsv) {
            if (! is_string($raw)) {
                throw new RuntimeException("{$where} の prefecture_ids がありません。");
            }
            $raw = $this->splitCsvPrefectureIds($raw, $where);
        }

        if ($raw === null) {
            if ($filenamePrefectureId === null) {
                throw new RuntimeException("{$where} に prefecture_ids がありません。");
            }

            return;
        }

        if (! is_array($raw) || $raw === []) {
            throw new RuntimeException("{$where} の prefecture_ids は1件以上の都道府県IDにしてください。");
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = $this->parsePrefectureIdValue($value, $where);
            if (isset($ids[$id])) {
                throw new RuntimeException("{$where} の prefecture_ids で {$id} が重複しています。");
            }
            $ids[$id] = $id;
        }

        if ($filenamePrefectureId !== null && array_values($ids) !== [$filenamePrefectureId]) {
            throw new RuntimeException("{$where} の prefecture_ids がファイル名の都道府県番号 {$filenamePrefectureId} と一致しません。");
        }
    }

    /**
     * @return list<string>
     */
    private function splitCsvPrefectureIds(string $cell, string $where): array
    {
        $cell = trim($cell);
        if ($cell === '') {
            return [];
        }

        $parts = [];
        foreach (explode(',', $cell) as $part) {
            $part = trim($part);
            if ($part === '') {
                throw new RuntimeException("{$where} の prefecture_ids の区切りが不正です。");
            }
            $parts[] = $part;
        }

        return $parts;
    }

    private function parsePrefectureIdValue(mixed $value, string $where): int
    {
        if (is_int($value)) {
            $id = $value;
        } elseif (is_string($value) && preg_match('/^\d+$/', $value) === 1) {
            $id = (int) $value;
        } else {
            throw new RuntimeException("{$where} の prefecture_ids に整数以外が含まれています。");
        }

        if ($id < 1 || $id > 47) {
            throw new RuntimeException("{$where} の prefecture_id {$id} は1〜47の範囲外です。");
        }

        return $id;
    }

    private function filenamePrefectureId(string $basename): ?int
    {
        if (preg_match('/^(\d+)_/', $basename, $matches) !== 1) {
            return null;
        }

        $id = (int) $matches[1];
        if ($id < 1 || $id > 47) {
            throw new RuntimeException("{$basename} の都道府県番号 {$id} は1〜47の範囲外です。");
        }

        return $id;
    }

    /**
     * @param  list<string|null>  $header
     * @return array<string, int>
     */
    private function csvColumnIndex(array $header, string $basename): array
    {
        if (isset($header[0]) && is_string($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]) ?? $header[0];
        }

        $names = [];
        foreach ($header as $cell) {
            if (! is_string($cell)) {
                throw new RuntimeException("{$basename} のヘッダは id,label,lat,lon,pattern,prefecture_ids にしてください。");
            }
            $names[] = trim($cell);
        }

        $expected = self::CSV_HEADERS;
        $sortedNames = $names;
        sort($expected);
        sort($sortedNames);
        if ($sortedNames !== $expected) {
            throw new RuntimeException("{$basename} のヘッダは id,label,lat,lon,pattern,prefecture_ids にしてください。");
        }

        return array_flip($names);
    }

    /**
     * @param  list<string|null>  $row
     */
    private function isBlankCsvRow(array $row): bool
    {
        foreach ($row as $cell) {
            if ($cell !== null && trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function landmarksJsonFiles(string $dataDir): array
    {
        $files = array_values(array_filter(
            glob($dataDir.'/*landmarks*.json') ?: [],
            'is_file'
        ));
        sort($files, SORT_STRING);

        return $files;
    }

    private function resolveLatestFile(string $dataDir, string $pattern): ?string
    {
        $files = array_values(array_filter(glob($dataDir.'/'.$pattern) ?: [], 'is_file'));
        if ($files === []) {
            return null;
        }

        usort($files, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $files[0];
    }
}
