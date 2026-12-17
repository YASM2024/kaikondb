<?php

use App\Support\AssetStore;
use App\Support\Distribution;
use Illuminate\Support\Facades\File;
use Tests\Support\IsolatedDatabase;

beforeEach(function () {
    config(['kaikon.TRUSTED_IPS' => ['127.0.0.1'], 'app.test_distribution' => true]);
    $this->withHeader('User-Agent', 'KaikonDistributionTest');
    $this->withoutVite();
    $this->temp = sys_get_temp_dir().'/kaikon-assets-'.bin2hex(random_bytes(8));
    $release = basename(base_path());
    $this->dir = $this->temp.'/build/'.$release;
    $this->meta = $this->temp.'/distribution/'.$release;
    $this->stage = $this->temp.'/stage';
    $this->store = new AssetStore($release, $this->dir, $this->meta);
    File::makeDirectory($this->stage.'/assets', 0755, true);
    $this->prepare = function (string $name, array $imports = []) use ($release) {
        $file = 'assets/'.$name.'.js';
        File::put($this->stage.'/'.$file, $name);
        $manifest = json_encode(['src' => ['file' => $file, 'dynamicImports' => $imports]]);
        File::put($this->stage.'/manifest.json', $manifest);
        $payload = json_encode(['release' => $release, 'entries' => ['js/a.js' => $file],
            'viteHash' => hash('sha256', $manifest),
            'hashes' => [$file => hash('sha256', $name)]]);
        File::put($this->stage.'/candidate.json', json_encode([
            'payload' => $payload, 'id' => hash('sha256', $payload), 'built' => '2026-01-01',
        ]));
    };
    ($this->prepare)('one');
    $this->store->publish($this->stage);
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

test('a shared hot file cannot switch the release to development scripts', function () {
    $this->app->usePublicPath($this->temp);
    File::put($this->temp.'/hot', 'http://localhost:5173');
    expect(Distribution::isHot())->toBeFalse();
    expect(Distribution::url('js/a.js'))->toEndWith('/assets/one.js');
    File::delete($this->meta.'/distribution.json');
    // A new request resolves the manifest again instead of reusing the scoped build.
    app()->instance(Distribution::class, new Distribution($this->temp, $this->temp));
    expect(fn () => Distribution::url('js/a.js'))->toThrow(RuntimeException::class);
});

test('missing files or bad manifests preserve the last working distribution', function () {
    ($this->prepare)('two');
    $this->store->publish($this->stage);
    File::delete($this->dir.'/'.$this->store->resolve()['folder'].'assets/two.js');
    expect($this->assets->status()['error'])->toContain('欠落');
    expect(Distribution::url('js/a.js'))->toEndWith('/assets/one.js');
    File::put($this->meta.'/distribution.json', '{}');
    expect($this->assets->refresh($this->postData['revision'], 1))->toBeFalse();
    expect($this->assets->status()['entries']['js/a.js'])->toBe('assets/one.js');
});

test('a request rejects changed contents and never substitutes shared originals', function () {
    File::put($this->dir.'/'.$this->store->resolve()['folder'].'assets/one.js', 'bad');
    app()->instance(Distribution::class, new Distribution($this->temp, $this->temp));
    expect(fn () => Distribution::url('js/a.js'))->toThrow(RuntimeException::class);
    expect(fn () => Distribution::url('themes/default/css/addstyle.css'))->toThrow(RuntimeException::class);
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
    $lock = fopen($this->meta.'/publish.lock', 'c');
    expect(flock($lock, LOCK_EX | LOCK_NB))->toBeTrue();
    try {
        expect($this->assets->refresh($this->postData['revision'], 1))->toBeFalse();
        expect(fn () => $this->store->publish($this->stage))->toThrow(RuntimeException::class);
    } finally {
        fclose($lock);
    }
    expect($this->assets->status()['last'])->toContain('失敗');
    expect(Distribution::url('js/a.js'))->toBe($before);
});

test('a mismatched Vite manifest blocks rotation without replacing the verified URL', function () {
    $before = Distribution::url('js/a.js');
    ($this->prepare)('two');
    $this->store->publish($this->stage);
    $file = $this->meta.'/distribution.json';
    $index = json_decode(File::get($file), true);
    $index['manifest'] = '[]';
    File::put($file, json_encode($index));
    expect($this->assets->status()['error'])->toContain('マニフェスト');
    expect($this->assets->refresh($this->postData['revision'], 1))->toBeFalse();
    expect(Distribution::url('js/a.js'))->toBe($before);
});

test('broken imports and interrupted copies never displace a verified generation', function () {
    $before = $this->store->resolve();
    ($this->prepare)('two', ['missing.js']);
    expect(fn () => $this->store->publish($this->stage))->toThrow(RuntimeException::class, 'モジュール');
    ($this->prepare)('two');
    File::put($this->stage.'/assets/two.js', 'wrong');
    expect(fn () => $this->store->publish($this->stage))->toThrow(RuntimeException::class, '内容不一致');
    File::put($this->meta.'/distribution.json.interrupted.tmp', 'partial');
    expect($this->store->resolve()['revision'])->toBe($before['revision']);
    expect(File::directories($this->dir))->toHaveCount(1);
});

test('a staged copy for another release cannot replace this release', function () {
    $before = $this->store->resolve();
    $wrong = new AssetStore('k999', $this->dir, $this->meta);
    expect(fn () => $wrong->publish($this->stage))->toThrow(RuntimeException::class, '版');
    expect($this->store->resolve()['revision'])->toBe($before['revision']);
});

test('a damaged generation is never promoted to previous during repair', function () {
    $first = $this->store->resolve();
    ($this->prepare)('two');
    $this->store->publish($this->stage);
    $second = $this->store->resolve();
    File::put($this->dir.'/'.$second['folder'].'assets/two.js', 'bad');
    expect($this->store->resolve()['revision'])->toBe($first['revision']);
    expect($this->assets->status()['recovered'])->toBeTrue();
    ($this->prepare)('three');
    $this->store->publish($this->stage);
    expect(File::get($this->meta.'/previous.json'))->toBe($first['raw']);
    expect(File::get($this->dir.'/'.$first['folder'].'assets/one.js'))->toBe('one');
    expect(File::get($this->dir.'/'.$second['folder'].'assets/two.js'))->toBe('bad');
});

if (getenv('KAIKON_ASSET_STAGE')) {
    test('render real templates before and after rotating an isolated Vite build', function () {
        $stage = realpath(getenv('KAIKON_ASSET_STAGE'));
        expect($stage)->toBeString()->not->toBe(realpath(public_path()));
        $assets = new Distribution($stage.'/public', $stage.'/storage/app/private');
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
