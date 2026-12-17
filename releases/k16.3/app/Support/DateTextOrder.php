<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

final class DateTextOrder
{
    public static function descending(Builder $query): Builder
    {
        [$column, $tieBreaker] = match ($query->getModel()::class) {
            \App\Models\Photo::class => ['photos.date', 'photos.id'],
            \App\Models\Specimen::class => ['specimens.collection_date_text', 'specimens.id'],
        };
        $connection = $query->getQuery()->getConnection();
        $column = $connection->getQueryGrammar()->wrap($column);
        $sqlite = $connection->getDriverName() === 'sqlite';

        // ISO、スラッシュ、日本語の日付表記を比較する。期間は開始日を使う。
        $date = "TRIM(COALESCE($column, ''))";
        foreach (['/', '年', '月', '〜', '～'] as $separator) {
            $date = "REPLACE($date, '$separator', '-')";
        }
        $date = "REPLACE($date, '日', '')";

        $year = "SUBSTR($date, 1, 4)";
        $yearSeparator = "SUBSTR($date, 5, 1)";
        $rest = "SUBSTR($date, 6)";
        $separator = "INSTR($rest, '-')";
        $month = "(CASE WHEN $separator > 0 THEN SUBSTR($rest, 1, $separator - 1) ELSE $rest END)";
        $dayRest = "SUBSTR($rest, $separator + 1)";
        $daySeparator = "INSTR($dayRest, '-')";
        $day = "(CASE WHEN $daySeparator > 0 THEN SUBSTR($dayRest, 1, $daySeparator - 1) ELSE $dayRest END)";

        $validYear = self::digits($year, $sqlite);
        $validMonth = self::digits($month, $sqlite);
        $validDay = self::digits($day, $sqlite);
        $yearNumber = "CAST($year AS DECIMAL(8,0))";
        $monthNumber = "CAST($month AS DECIMAL(8,0))";
        $dayNumber = "CAST($day AS DECIMAL(8,0))";

        // 年月日が足りない場合は、同じ年・月内の具体的な日付の後ろに置く。
        $monthKey = "CASE WHEN LENGTH($month) BETWEEN 1 AND 2 AND $validMonth "
            ."AND $monthNumber BETWEEN 1 AND 12 THEN $monthNumber ELSE 0 END";
        $dayKey = "CASE WHEN $separator > 0 AND LENGTH($day) BETWEEN 1 AND 2 AND $validDay "
            ."AND $dayNumber BETWEEN 1 AND 31 THEN $dayNumber ELSE 0 END";

        return $query->orderByRaw(
            "CASE WHEN LENGTH($year) = 4 AND $validYear AND $yearSeparator IN ('', '-') "
            ."THEN $yearNumber * 10000 + ($monthKey) * 100 + CASE WHEN ($monthKey) > 0 THEN ($dayKey) ELSE 0 END "
            .'ELSE 0 END DESC'
        )->orderByDesc($tieBreaker);
    }

    private static function digits(string $value, bool $sqlite): string
    {
        return $sqlite ? "$value NOT GLOB '*[^0-9]*'" : "$value REGEXP '^[0-9]+$'";
    }
}

