<?php

use App\Support\PhotoFiles;

test('photo paths use the accepted basename', function (string $filename, string $basename, string $relative) {
    expect(PhotoFiles::basename($filename))->toBe($basename)
        ->and(PhotoFiles::relative($filename))->toBe($relative);
})->with([
    'basename' => ['insect_1-2.jpg', 'insect_1-2.jpg', 'photos/insect_1-2.jpg'],
    'slash-separated path' => ['uploads/insect.jpg', 'insect.jpg', 'photos/insect.jpg'],
    'backslash-separated path' => ['uploads\\insect.jpg', 'insect.jpg', 'photos/insect.jpg'],
    'empty name' => ['', '', ''],
    'space in basename' => ['uploads/insect photo.jpg', '', ''],
    'non-ASCII basename' => ['uploads/写真.jpg', '', ''],
]);

test('a missing photo filename has no basename', function () {
    expect(PhotoFiles::basename(null))->toBe('');
});
