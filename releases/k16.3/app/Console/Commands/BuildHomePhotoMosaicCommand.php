<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Support\HomePhotoMosaic;

class BuildHomePhotoMosaicCommand extends Command
{
    protected $signature = 'kaikon:build-home-mosaic';

    protected $description = 'トップページの背景モザイク（デスクトップ用とスマホ用）を生成する';

    public function handle(HomePhotoMosaic $mosaic): int
    {
        $mosaic->build();
        $this->info('home mosaic built');

        return self::SUCCESS;
    }
}
