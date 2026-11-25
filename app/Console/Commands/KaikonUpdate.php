<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class KaikonUpdate extends Command
{
    protected $signature = 'kaikon:update';

    protected $description = 'リリースの配置と current の切替（未実装）';

    public function handle(): int
    {
        $this->warn('kaikon:update は未実装です。ファイルの配置や current の切替は行っていません。');

        return self::SUCCESS;
    }
}
