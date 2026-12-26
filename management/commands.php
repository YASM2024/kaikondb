<?php

use Management\Commands\KaikonAdmin;
use Management\Commands\KaikonBackup;
use Management\Commands\KaikonRestore;
use Management\Commands\KaikonRollback;
use Management\Commands\KaikonUpdate;
use Management\Commands\KaikonVersion;
use Management\Commands\KaikonWebUpdate;

return [
    'kaikon:admin' => KaikonAdmin::class,
    'kaikon:version' => KaikonVersion::class,
    'kaikon:update' => KaikonUpdate::class,
    'kaikon:web-update' => KaikonWebUpdate::class,
    'kaikon:rollback' => KaikonRollback::class,
    'kaikon:backup' => KaikonBackup::class,
    'kaikon:restore' => KaikonRestore::class,
];
