<?php

use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

test('master pages provide a CSV download control on an empty database', function () {
    IsolatedDatabase::boot($this);
    $this->withoutVite();
    $this->actingAs(IsolatedDatabase::userWithRole('Administrator', '999'));
    $paths = ['order' => 'taxon/order', 'family' => 'taxon/family?order_id=1',
        'species' => 'taxon/species?family_id=1', 'journal' => 'journal/show',
        'municipality' => 'municipality/show'];
    if (config('kaikon.INVENTORY')) {
        $paths['landmark'] = 'landmark/show';
    }
    foreach ($paths as $key => $path) {
        $response = $this->get('/master/'.$path)->assertOk()->assertSee('id="csvDownloadButton"', false);
        if ($dir = getenv('KAIKON_E2E_HTML')) {
            file_put_contents($dir.'/master-'.$key.'.html', $response->getContent());
        }
    }
});
