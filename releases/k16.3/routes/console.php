<?php

use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Console\Command;

use App\Jobs\UpdateLiteratureTitlesAndAuthors;
use Database\Seeders\JournalSeeder;
use Database\Seeders\SpecimenTestSeeder;
use Database\Seeders\UserSeeder;

Artisan::command('kaikon-app:test', function () {
    if (! app()->environment('local', 'testing')) {
        $this->error('テストデータの登録は local・testing 環境で実行してください。');

        return Command::FAILURE;
    }

    foreach ([UserSeeder::class, JournalSeeder::class, SpecimenTestSeeder::class] as $seeder) {
        $status = $this->call('db:seed', ['--class' => $seeder]);
        if ($status !== Command::SUCCESS) {
            return $status;
        }
    }

    return Command::SUCCESS;
})->purpose('テスト用のユーザー、雑誌、標本を登録します。');

// スケジュールタスク
// 記事のタイトルと著者を更新するジョブを毎日23:40に実行
Schedule::call(function () {
    if ((int) config('kaikon.LITERATURES', 0) === 1 && (int) config('kaikon.FEATURES.jobs.literature_records_completion', 1) === 1) {
        UpdateLiteratureTitlesAndAuthors::dispatch();
    }
})->dailyAt('23:40');
