<?php

$release = trim(file_get_contents(__DIR__.'/current'));
if (!preg_match('/\Ak\d+(?:\.\d+)*\z/', $release)) {
    throw new RuntimeException('Invalid release in current');
}

$base = __DIR__.'/releases/'.$release;
if (!is_file($base.'/artisan') || !is_file($base.'/vendor/autoload.php') || !is_file($base.'/bootstrap/app.php')) {
    throw new RuntimeException('Incomplete release: '.$release);
}

return $base;
