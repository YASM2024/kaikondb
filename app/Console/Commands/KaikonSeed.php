<?php

namespace App\Console\Commands;

use Database\Seeders\KaikonSeeder;
use Illuminate\Console\Command;

class KaikonSeed extends Command
{
    protected $signature = 'kaikon:seed';

    protected $description = '初期データを投入します。';

    public function handle(): int
    {
        return $this->call('db:seed', [
            '--class' => KaikonSeeder::class,
            '--force' => true,
        ]);
    }
}
