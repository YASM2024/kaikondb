<?php

use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

test('moderators can open registration from search and directly', function ($page, $resource) {
    if (! Route::has($page)) {
        $this->markTestSkipped($page.' is disabled');
    }
    IsolatedDatabase::boot($this);
    $this->withoutVite();
    $this->withHeader('User-Agent', 'RegistrationTabsTest/1.0');
    $this->get('/'.$page)->assertOk()->assertDontSee('id="tab-post"', false);
    $this->actingAs(IsolatedDatabase::userWithRole('Moderator', '010'));
    $search = $this->get('/'.$page)->assertOk()->assertSee('id="tab-post"', false);
    $create = $this->get('/'.$resource.'/create')->assertOk()->assertSee('type="submit"', false);
    if ($dir = getenv('KAIKON_E2E_HTML')) {
        file_put_contents($dir.'/'.$page.'.html', $search->getContent());
        file_put_contents($dir.'/'.$resource.'-create.html', $create->getContent());
    }
})->with([['literatures', 'literatures'], ['specimens', 'specimens'], ['species', 'records']]);
