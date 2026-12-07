<?php

use App\Models\Specimen;

test('specimen images omit empty slots and preserve their order', function (array $attributes, array $expected) {
    expect((new Specimen($attributes))->images)->toBe($expected);
})->with([
    'all slots missing' => [[], []],
    'null and empty slots' => [['image_1' => null, 'image_2' => '', 'image_3' => 'third.jpg'], ['third.jpg']],
    'gap between images' => [['image_1' => 'first.jpg', 'image_3' => 'third.jpg'], ['first.jpg', 'third.jpg']],
    'all slots filled' => [
        ['image_1' => 'first.jpg', 'image_2' => 'second.jpg', 'image_3' => 'third.jpg'],
        ['first.jpg', 'second.jpg', 'third.jpg'],
    ],
]);

test('specimen social account is available when any field is set', function (array $attributes, ?array $expected) {
    expect((new Specimen($attributes))->social_account)->toBe($expected);
})->with([
    'unset fields' => [[], null],
    'empty fields' => [['platform' => '', 'account_name' => '', 'account_url' => ''], null],
    'platform only' => [
        ['platform' => 'Example'],
        ['platform' => 'Example', 'account_name' => null, 'account_url' => null],
    ],
    'account name only' => [
        ['account_name' => 'collector'],
        ['platform' => null, 'account_name' => 'collector', 'account_url' => null],
    ],
    'URL only' => [
        ['account_url' => 'https://example.test/collector'],
        ['platform' => null, 'account_name' => null, 'account_url' => 'https://example.test/collector'],
    ],
]);
