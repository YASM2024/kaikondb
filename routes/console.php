<?php

use Illuminate\Support\Facades\Schedule;

use App\Jobs\UpdateLiteratureTitlesAndAuthors;

// スケジュールタスク
// 記事のタイトルと著者を更新するジョブを毎日23:40に実行
Schedule::call(function () {
    if ((int) config('kaikon.LITERATURES', 0) === 1 && (int) config('kaikon.FEATURES.jobs.literature_records_completion', 1) === 1) {
        UpdateLiteratureTitlesAndAuthors::dispatch();
    }
})->dailyAt('23:40');
