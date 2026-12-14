<?php

use Illuminate\Support\Str;

// Laravel supplies the MySQL defaults. SQLite filenames are relative to share/database.
$database = env('DB_DATABASE', 'database.sqlite');
if (is_string($database) && ! Str::contains($database, ['/', '\\', ':'])) {
    $database = app()->environmentPath().'/database/'.$database;
}

return [
    'default' => env('DB_CONNECTION', 'mysql'),
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => $database,
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],
    ],
];
