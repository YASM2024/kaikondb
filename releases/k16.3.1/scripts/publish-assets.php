<?php

use App\Support\AssetStore;

require dirname(__DIR__).'/app/Support/AssetStore.php';

$version = basename(dirname(__DIR__));
$share = getenv('KAIKON_ASSET_STAGE') ?: dirname(__DIR__, 3).'/share';
$store = new AssetStore($version, $share.'/public/build/'.$version, $share.'/storage/app/private/distribution/'.$version);
$store->publish($argv[1] ?? throw new RuntimeException('配布候補を指定してください。'));
