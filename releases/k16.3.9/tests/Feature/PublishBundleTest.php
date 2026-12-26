<?php

use App\Support\Distribution;
use Illuminate\Support\Facades\File;

it('checks the bundle before publishing and never replaces existing files', function () {
    $public = sys_get_temp_dir().'/kaikon-'.bin2hex(random_bytes(8));
    mkdir($public);
    try {
        $distribution = new Distribution($public);
        $root = $public.'/build/'.basename(base_path());
        $id = $distribution->prepare();
        expect(is_dir($root))->toBeFalse();
        expect(fn () => $distribution->prepare('changed'))->toThrow(RuntimeException::class);
        expect(is_dir($root))->toBeFalse();
        expect($distribution->prepare($id))->toBe($id);
        expect($distribution->status()['id'])->toBe($id);
        file_put_contents($root.'/custom.txt', 'keep');
        expect($distribution->prepare($id))->toBe($id);
        expect(file_get_contents($root.'/custom.txt'))->toBe('keep');
        $asset = glob($root.'/assets/*.js')[0];
        file_put_contents($asset, 'modified');
        expect(fn () => $distribution->prepare($id))->toThrow(RuntimeException::class);
        expect(file_get_contents($asset))->toBe('modified');
    } finally {
        File::deleteDirectory($public);
    }
});
