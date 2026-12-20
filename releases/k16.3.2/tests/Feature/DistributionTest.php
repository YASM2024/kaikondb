<?php

use App\Support\Distribution;
use Illuminate\Support\Facades\File;
use Tests\Support\IsolatedDatabase;

beforeEach(function () {
    config(['kaikon.TRUSTED_IPS' => ['127.0.0.1'], 'app.test_distribution' => true]);
    $this->withHeader('User-Agent', 'KaikonDistributionTest');
    $this->withoutVite();
    $this->temp = sys_get_temp_dir().'/kaikon-assets-'.bin2hex(random_bytes(8));
    $this->dir = $this->temp.'/build/'.basename(base_path());
    File::makeDirectory($this->dir.'/assets', 0755, true);
    $this->publish = function (string $name) {
        $file = 'assets/'.$name.'.js';
        File::put($this->dir.'/'.$file, $name);
        File::put($this->dir.'/manifest.json', '{}');
        $payload = json_encode(['entries' => ['js/a.js' => $file],
            'viteHash' => hash('sha256', '{}'),
            'hashes' => [$file => hash('sha256', $name)]]);
        File::put($this->dir.'/distribution.json', json_encode([
            'payload' => $payload, 'id' => hash('sha256', $payload), 'built' => '2026-01-01',
        ]));
    };
    ($this->publish)('one');
    $this->assets = new Distribution($this->temp, $this->temp);
    app()->instance(Distribution::class, $this->assets);
    $this->postData = ['revision' => $this->assets->status()['revision'], 'confirm' => 1];
});

afterEach(function () {
    File::deleteDirectory($this->temp);
});

test('only verified administrators and developers rotate all asset URLs once', function ($role, $code, $allowed) {
    if ($role) {
        $this->actingAs(IsolatedDatabase::userWithRole($role, $code));
    }
    $before = Distribution::url('js/a.js');
    $response = $role && ! $allowed ? $this->postJson('/admin/config/assets', $this->postData)
        : $this->post('/admin/config/assets', $this->postData);
    if (! $allowed) {
        $role ? $response->assertForbidden() : $response->assertRedirect();
        expect($this->assets->status())->not->toHaveKey('last');
        expect(Distribution::url('js/a.js'))->toBe($before);
        return;
    }
    $response->assertRedirect(route('admin.config'));
    $after = Distribution::url('js/a.js');
    expect($after)->not->toBe($before);
    $this->post('/admin/config/assets', $this->postData);
    expect($this->assets->status()['last'])->toContain('失敗');
    expect(Distribution::url('js/a.js'))->toBe($after);
    expect(File::get($this->temp.parse_url($before, PHP_URL_PATH)))->toBe('one');
    expect(File::get($this->temp.parse_url($after, PHP_URL_PATH)))->toBe('one');
})->with([[null,null,false], ['User','001',false], ['Moderator','010',false],
    ['Developer','900',true], ['Administrator','999',true]]);

test('missing files or bad manifests preserve the last working distribution', function () {
    File::copy($this->dir.'/distribution.json', $this->dir.'/previous.json');
    ($this->publish)('two');
    File::delete($this->dir.'/assets/two.js');
    expect($this->assets->status()['error'])->toContain('欠落');
    expect(Distribution::url('js/a.js'))->toEndWith('/assets/one.js');
    File::put($this->dir.'/distribution.json', '{}');
    expect($this->assets->refresh($this->postData['revision'], 1))->toBeFalse();
    expect($this->assets->status()['entries']['js/a.js'])->toBe('assets/one.js');
});

test('an unchecked confirmation and an unverified account cannot publish', function () {
    $user = IsolatedDatabase::userWithRole('Developer', '900');
    $this->actingAs($user)->postJson('/admin/config/assets', ['revision' => $this->postData['revision']])
        ->assertUnprocessable();
    $user->email_verified_at = null;
    $this->postJson('/admin/config/assets', $this->postData)->assertForbidden();
    expect($this->assets->status())->not->toHaveKey('last');
});

test('a cross-site post without a CSRF token cannot rotate the distribution', function () {
    $this->actingAs(IsolatedDatabase::userWithRole('Administrator', '999'));
    // Laravel normally bypasses request forgery checks during tests.
    $this->app['env'] = 'csrf-test';
    try {
        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->postJson('/admin/config/assets', $this->postData)->assertStatus(419);
    } finally {
        $this->app['env'] = 'testing';
    }
    expect($this->assets->status())->not->toHaveKey('last');
});

test('failure during publication does not switch the active URL', function () {
    $before = Distribution::url('js/a.js');
    $id = $this->assets->status()['id'];
    mkdir($this->dir.'/generation-'.$id.'.json');
    expect($this->assets->refresh($this->postData['revision'], 1))->toBeFalse();
    expect($this->assets->status()['last'])->toContain('失敗');
    expect(Distribution::url('js/a.js'))->toBe($before);
});

test('a mismatched Vite manifest blocks rotation without replacing the verified URL', function () {
    $before = Distribution::url('js/a.js');
    File::put($this->dir.'/manifest.json', '[]');
    expect($this->assets->status()['error'])->toContain('マニフェスト');
    expect($this->assets->refresh($this->postData['revision'], 1))->toBeFalse();
    expect(Distribution::url('js/a.js'))->toBe($before);
});

test('login uses the legacy Vite build before the first release build', function () {
    File::delete($this->dir.'/distribution.json');
    $legacy = dirname($this->dir);
    File::makeDirectory($legacy.'/assets');
    foreach (['css', 'js'] as $ext) {
        $manifest["resources/$ext/app.$ext"] = ['file' => "assets/app-test.$ext"];
        File::put($legacy."/assets/app-test.$ext", 'test');
    }
    File::put($legacy.'/manifest.json', json_encode($manifest));
    app()->instance(Distribution::class, new Distribution($this->temp, $this->temp));
    $this->get('/login')->assertOk()
        ->assertSee('/build/assets/app-test.css', false)
        ->assertSee('/build/assets/app-test.js', false);
});

if (getenv('KAIKON_ASSET_STAGE')) {
    test('render real templates before and after rotating an isolated Vite build', function () {
        $stage = realpath(getenv('KAIKON_ASSET_STAGE'));
        expect($stage)->toBeString()->not->toBe(realpath(public_path()));
        $assets = new Distribution($stage, $this->temp);
        app()->instance(Distribution::class, $assets);
        $admin = IsolatedDatabase::userWithRole('Administrator', '999');
        foreach (['old', 'new'] as $version) {
            Auth::forgetGuards();
            session()->flush();
            foreach (['login', 'photos', 'admin/config'] as $path) {
                if ($path === 'admin/config') {
                    $this->actingAs($admin);
                }
                $response = $this->get('/'.$path)->assertOk()->assertSee('/build/', false);
                File::put($stage.'/'.$version.'-'.basename($path).'.html', $response->getContent());
            }
            $page = $this->view('kaikon::pages.welcome', [
                'literatures_count' => 1, 'species_count' => 2,
                'literatures_last_update' => '2026.12.15', 'species_last_update' => '2026.12.15',
                'homeMosaic' => [],
            ]);
            File::put($stage.'/'.$version.'-home.html', (string) $page);
            if ($version === 'old') {
                expect($assets->refresh($assets->status()['revision'], $admin->id))->toBeTrue();
            }
        }
    });
}
