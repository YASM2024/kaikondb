<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use App\Support\HomePhotoMosaic;

class BuildHomePhotoMosaic implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('home-photo-mosaic'))
                ->releaseAfter(5)
                ->expireAfter(120),
        ];
    }

    public function handle(HomePhotoMosaic $mosaic): void
    {
        $mosaic->build();
    }
}
