<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    IsolatedDatabase::boot($this);
    $this->withoutVite();
});

test('administrative pages enforce role permissions', function (string $path, array $allowedRoles) {
    $this->withHeader('User-Agent', 'KaikondbRouteSmokeTest/1.0');

    $this->get($path)->assertRedirectToRoute('login');

    $roleCodes = [
        'User' => '001',
        'Moderator' => '010',
        'Developer' => '900',
        'Administrator' => '999',
    ];

    foreach ($roleCodes as $roleName => $code) {
        $role = Role::query()->create(['code' => $code, 'name' => $roleName]);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get($path);
        $expected = in_array($roleName, $allowedRoles, true) ? 200 : 403;

        $this->assertSame($expected, $response->getStatusCode(), "GET $path as $roleName");
    }
})->with([
    'user management' => ['/admin/users', ['Administrator']],
    'section maintenance' => ['/admin/section-maintenance', ['Developer', 'Administrator']],
    'order master' => ['/master/order/show', ['Moderator', 'Developer', 'Administrator']],
]);

test('photo management redirect enforces the same roles as the destination', function () {
    if (! Route::has('photos.admin')) {
        $this->markTestSkipped('PHOTOS is disabled');
    }
    Storage::fake('local');
    Storage::fake('public');
    $this->withHeader('User-Agent', 'KaikondbRouteSmokeTest/1.0');
    $this->get('/admin/photos')->assertRedirectToRoute('login');
    $this->actingAs(IsolatedDatabase::userWithRole('User', '001'));
    $this->get('/admin/photos')->assertForbidden();
    $this->get(route('photos.admin'))->assertForbidden();

    foreach (['Moderator' => '010', 'Developer' => '900', 'Administrator' => '999'] as $name => $code) {
        $this->actingAs(IsolatedDatabase::userWithRole($name, $code));
        $this->get('/admin/photos')->assertRedirectToRoute('photos.admin');
        $this->get(route('photos.admin'))->assertOk();
    }
});

test('section maintenance can be enabled without a seeded row and disabled again', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->create(['code' => '999', 'name' => 'Administrator']));
    $this->withHeader('User-Agent', 'KaikondbRouteSmokeTest/1.0');
    $section = ['section' => 'literatures'];
    $this->assertDatabaseMissing('section_maintenances', $section);

    $this->actingAs($admin)->post('/admin/section-maintenance', $section + [
        'enabled' => '1', 'message_ja' => 'Maintenance', 'message_en' => 'Maintenance',
    ])->assertRedirectToRoute('admin.section_maintenance');
    $this->assertDatabaseHas('section_maintenances', $section + ['enabled' => true, 'updated_by' => $admin->id]);

    if (Route::has('literatures')) {
        Auth::logout();
        $this->get('/literatures')->assertStatus(503)->assertSee('Maintenance');
    }

    $this->actingAs($admin)->post('/admin/section-maintenance', $section)
        ->assertRedirectToRoute('admin.section_maintenance');
    $this->assertDatabaseHas('section_maintenances', $section + ['enabled' => false]);
    expect(\App\Support\SectionMaintenanceGate::isEnabled('literatures'))->toBeFalse();
});

test('PDF deletion requires DELETE, a CSRF token and document access', function () {
    if (! Route::has('document.delete')) {
        $this->markTestSkipped('LITERATURES is disabled');
    }

    Storage::fake('local');
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->create(['code' => '999', 'name' => 'Administrator']));
    $moderator = User::factory()->create();
    $moderator->roles()->attach(Role::query()->create(['code' => '010', 'name' => 'Moderator']));
    createRouteSmokePaths($admin);

    $url = route('document.delete', ['file_name' => 'smoke.pdf']);
    $document = DB::table('documents')->where('file_name', 'smoke.pdf')->first();
    $token = str()->random(40);
    $this->withHeader('User-Agent', 'KaikondbRouteSmokeTest/1.0')->withSession(['_token' => $token]);

    // Laravel は通常のテスト実行中に CSRF チェックを省略する。
    $this->app->instance('env', 'local');

    $this->actingAs($admin)->get($url)->assertStatus(405);
    $this->deleteJson($url)->assertStatus(419);
    $this->actingAs($moderator)->deleteJson($url, [], ['X-CSRF-TOKEN' => $token])->assertForbidden();
    Storage::disk('local')->assertExists('documents/smoke.pdf');
    $this->assertNotSoftDeleted('documents', ['id' => $document->id]);

    $this->actingAs($admin)->deleteJson($url, [], ['X-CSRF-TOKEN' => $token])->assertOk();
    Storage::disk('local')->assertMissing('documents/smoke.pdf');
    $this->assertSoftDeleted('documents', ['id' => $document->id]);
});

test('public and administrative GET routes return their expected responses', function () {

    Storage::fake('local');
    Storage::fake('public');

    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->create(['code' => '999', 'name' => 'Administrator']));
    $unverified = User::factory()->unverified()->create();

    $paths = createRouteSmokePaths($admin);
    $routesRequiringSeparateScenarios = [
        'literatures/documents/{file_name}/delete',
        'verify-email/{id}/{hash}',
    ];
    $expectedRedirects = [
        '/lang/ja' => '/',
        '/admin/photos' => '/photos/admin',
        '/admin/statistics' => '/admin/statistics/literatures',
        '/master/taxon' => '/master/taxon/order',
    ];

    $checked = [];
    $failures = [];

    $routes = Route::getRoutes();
    foreach ($routes as $route) {
        $uri = $route->uri();
        if (! in_array('GET', $route->methods(), true)
            || ! in_array('web', $route->gatherMiddleware(), true)
            || $route->getDomain() !== null
            || in_array($uri, $routesRequiringSeparateScenarios, true)) {
            continue;
        }

        $requests = $paths[$uri] ?? (str_contains($uri, '{') ? [] : ['/'.ltrim($uri, '/')]);
        if ($requests === []) {
            $failures[] = "GET /{$uri}: テスト用パスが未定義";
            continue;
        }

        Auth::forgetGuards();
        if ($uri === 'verify-email') {
            $this->actingAs($unverified);
        } elseif (in_array('auth', $route->gatherMiddleware(), true)) {
            $this->actingAs($admin);
        }

        foreach ($requests as $requestPathWithQuery) {
            $requestUrl = url($requestPathWithQuery);
            $matched = $routes->match(\Illuminate\Http\Request::create($requestUrl));
            // phpinfo() はレスポンスを返す前に出力するため、テストログから除く。
            if ($uri === 'admin/phpinfo') {
                ob_start();
            }

            try {
                $response = $this->get($requestUrl, [
                    'Referer' => url('/'),
                    'User-Agent' => 'KaikondbRouteSmokeTest/1.0',
                ]);
            } finally {
                if ($uri === 'admin/phpinfo') {
                    ob_end_clean();
                }
            }

            if ($uri === 'records/{literature_species}/edit' && ($dir = getenv('KAIKON_E2E_HTML'))) {
                $response->assertOk()->assertSee('js/components/records/create/edit.js', false);
                file_put_contents($dir.'/record-edit.html', $response->getContent());
            }
            $checked[] = $uri;
            $status = $response->getStatusCode();
            $requestPath = parse_url($requestUrl, PHP_URL_PATH);
            $expectedRedirect = $expectedRedirects[$requestPath] ?? null;
            if ($matched->uri() === 'admin/history/{type}') {
                $expectedRedirect = $requestPath;
            }
            $locationPath = parse_url((string) $response->headers->get('Location'), PHP_URL_PATH) ?: '/';
            $valid = $expectedRedirect === null
                ? $status >= 200 && $status < 300
                : $response->isRedirect()
                    && $locationPath === $expectedRedirect;

            if (! $valid) {
                $detail = $expectedRedirect === null ? 'expected 2xx' : "expected redirect to $expectedRedirect";
                $failures[] = "GET $requestPath: HTTP $status ($detail)";
            }
        }
    }

    expect($checked)->toContain('admin/users', 'admin/section-maintenance', 'master/taxon/order');
    if (Route::has('familyMaster') && Route::has('speciesMaster')) {
        $this->actingAs($admin);
        foreach ([
            ['/master/family/show', ['order_id']],
            ['/master/family/show?order_id=0', ['order_id']],
            ['/master/species/show', ['family_id', 'keyword']],
            ['/master/species/show?keyword=%20', ['family_id', 'keyword']],
        ] as [$path, $fields]) {
            $this->get($path, ['User-Agent' => 'KaikondbRouteSmokeTest/1.0'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors($fields);
        }
    }

    if ((int) config('kaikon.INVENTORY') === 1) {
        $record = DB::table('records')->first();
        DB::table('records')->insert([
            'literature_id' => $record->literature_id,
            'species_id' => $record->species_id,
            'municipality_id' => $record->municipality_id,
            'user_id' => $record->user_id,
        ]);

        $this->get('/summary', ['User-Agent' => 'KaikondbRouteSmokeTest/1.0'])
            ->assertOk()
            ->assertDownload('summary.csv')
            ->assertContent(
                '"order","order_ja","family","family_ja","count"'."\n"
                .'"Test Order","テスト目","Testidae","テスト科","1"'."\n"
            );
    }

    $this->assertSame([], $failures, implode(PHP_EOL, $failures));
});

function createRouteSmokePaths(User $admin): array
{
    $journal = DB::table('journals')->insertGetId([
        'journal_name_ja' => 'テスト誌', 'journal_name_en' => 'Test Journal', 'journal_code' => 1,
        'category' => 1, 'publisher' => 'Test', 'url' => '', 'provided_by' => '',
    ]);
    $literature = DB::table('literatures')->insertGetId([
        'code' => 1, 'random_id' => 'smoke-literature', 'author' => 'Test Author',
        'year' => 2020, 'title' => 'Test Literature', 'vol_no' => '1', 'journal_id' => $journal,
        'page' => '1', 'language_id' => 1, 'inventory' => 1, 'user_id' => $admin->id,
    ]);
    $municipality = DB::table('municipalities')->insertGetId([
        'municipality_code' => 1, 'municipality_ja' => 'テスト市', 'municipality_en' => 'Test City',
    ]);
    $order = DB::table('orders')->insertGetId(['order_ja' => 'テスト目', 'order' => 'Test Order', 'code' => '001']);
    $family = DB::table('families')->insertGetId([
        'family_ja' => 'テスト科', 'family' => 'Testidae', 'code' => '001001', 'order_id' => $order,
    ]);
    $species = DB::table('speciess')->insertGetId([
        'species_ja' => 'テスト種', 'ginus' => 'Testus', 'species' => 'Testus example',
        'code' => '001001001', 'order_id' => $order, 'family_id' => $family, 'random_key' => 'smoke-species',
    ]);
    $record = DB::table('records')->insertGetId([
        'literature_id' => $literature, 'species_id' => $species,
        'municipality_id' => $municipality, 'user_id' => $admin->id,
    ]);
    $license = DB::table('licenses')->insertGetId(['code' => 'TEST', 'name' => 'Test License']);
    $specimen = DB::table('specimens')->insertGetId([
        'user_id' => $admin->id, 'license_id' => $license, 'is_public' => true,
    ]);
    $photo = DB::table('photos')->insertGetId([
        'code' => 'smoke', 'url' => 'smoke.png', 'thumbnail_url' => 'smoke-thumb.png',
        'photo_title' => 'Test Photo', 'date' => '', 'place' => '', 'photographer' => 'Test',
        'user_id' => $admin->id, 'memo' => '', 'heart' => 0, 'random_sp_id' => '0',
        'approved_at' => now(), 'delpass' => 'unused', 'error_count' => 0,
    ]);
    Storage::disk('public')->put('photos/smoke.png', base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII='
    ));
    Storage::disk('local')->put('documents/smoke.pdf', "%PDF-1.4\n%%EOF\n");
    DB::table('documents')->insert([
        'literature_id' => $literature, 'file_name' => 'smoke.pdf',
        'display_title' => 'Test Document', 'user_id' => $admin->id,
    ]);
    DB::table('expanded_pages')->insert([
        'route_name' => 'smoke-page', 'title' => 'テストページ', 'title_en' => 'Test Page',
        'body' => '<h2>テスト</h2>', 'body_en' => '<h2>Test</h2>', 'seq' => 1, 'open' => true,
    ]);
    DB::table('profiles')->insert([
        ['user_id' => -1, 'show_name' => 'Anonymous', 'description' => '', 'icon' => ''],
        ['user_id' => $admin->id, 'show_name' => 'Test Admin', 'description' => '', 'icon' => ''],
    ]);

    $paths = [
        'lang/{lang}' => ['/lang/ja'],
        'reset-password/{token}' => ['/reset-password/smoke-token?email=smoke%40example.test'],
        'expanded/{route_name}' => ['/expanded/smoke-page'],
        'literatures/{id}/show' => ['/literatures/smoke-literature/show'],
        'literatures/{id}/species' => ['/literatures/smoke-literature/species'],
        'literatures/{id}/edit' => ['/literatures/smoke-literature/edit'],
        'literatures/{id}/delete' => ['/literatures/smoke-literature/delete'],
        'literatures/{id}/documents' => ["/literatures/$literature/documents?literature_id=$literature"],
        'literatures/documents/{document_id}' => ['/literatures/documents/smoke.pdf'],
        'specimens/{id}' => ["/specimens/$specimen"],
        'species/{id}/show' => ['/species/smoke-species/show'],
        'records/{id}/show' => ["/records/$record/show"],
        'records/{literature_species}/edit' => ["/records/smoke-literature_{$species}/edit"],
        'upper-taxa' => ["/upper-taxa?order_id=$order"],
        'master/family/show' => ["/master/family/show?order_id=$order"],
        'master/species/show' => ["/master/species/show?family_id=$family", '/master/species/show?keyword=Testus'],
        'photos/{id}/show' => ["/photos/$photo/show"],
        'photos/media/{filename}' => ['/photos/media/smoke.png'],
        'users/{id}' => ["/users/{$admin->id}"],
        'admin/users/{id}' => ["/admin/users/{$admin->id}"],
        'admin/exp/{route_name}/edit' => ['/admin/exp/smoke-page/edit'],
        'admin/exp/{route_name}/preview' => ['/admin/exp/smoke-page/preview'],
        'master/municipality/show/{id}' => ["/master/municipality/show/$municipality"],
        'master/municipality/delete-screening/{id}' => ["/master/municipality/delete-screening/$municipality"],
        'master/journal/show/{id}' => ["/master/journal/show/$journal"],
        'master/journal/edit/{id}' => ["/master/journal/edit/$journal"],
        'master/journal/delete-screening/{id}' => ["/master/journal/delete-screening/$journal"],
    ];

    foreach (['literatures', 'records', 'specimens', 'photos'] as $type) {
        $paths['admin/history/{type}'][] = "/admin/history/$type";
        $paths['admin/history/{type}/entries'][] = "/admin/history/$type/entries";
    }

    return $paths;
}


test('admin menu destinations have a single dashboard link before page content', function (string $name) {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->create(['code' => '999', 'name' => 'Administrator']));
    $html = $this->actingAs($admin)->withHeader('User-Agent', 'KaikondbRouteSmokeTest/1.0')
        ->get(route($name))->assertOk()->getContent();

    if ($dir = getenv('KAIKON_E2E_HTML')) {
        file_put_contents($dir.'/dashboard-'.$name.'.html', $html);
    }
    $main = explode('</main>', explode('<main>', $html)[1])[0];
    $link = '<a href="'.route('dashboard').'">&larr; 管理者メニューへ戻る</a>';
    expect(substr_count($main, '管理者メニューへ戻る'))->toBe(1);
    expect(trim(strip_tags(explode($link, $main)[0])))->toBe('');
    expect($main)->toContain($link);
})->with([
    'literature.create',
    'specimen.create',
    'record.create',
    'admin.literatures.io',
    'photos.admin',
    'taxon.order',
    'municipalityMaster',
    'journalMaster',
    'landmarkMaster',
    'expanded_page.index',
    'admin.showUsers',
    'admin.history.literatures',
    'admin.history.specimens',
    'admin.history.records',
    'admin.history.photos',
    'admin.statistics.literatures',
    'admin.statistics.specimens',
    'admin.statistics.records',
    'admin.statistics.photos',
    'admin.section_maintenance',
    'admin.config',
]);

test('upload protection validates PDF structure and keeps documents private', function () {
    Storage::fake('local');
    Storage::fake('public');
    $admin = IsolatedDatabase::userWithRole('Administrator', '999');
    $other = IsolatedDatabase::userWithRole('Moderator', '010');
    createRouteSmokePaths($admin);
    $this->withHeader('User-Agent', 'KaikondbRouteSmokeTest/1.0')->actingAs($admin);
    $url = route('document.upload', ['id' => 'smoke-literature']);
    $factory = \Illuminate\Http\UploadedFile::fake();
    $pdf = "%PDF-1.4\n";
    $xref = "xref\n0 4\n0000000000 65535 f \n";
    foreach (['/Type /Catalog /Pages 2 0 R', '/Type /Pages /Kids [3 0 R] /Count 1',
        '/Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources <<>>'] as $index => $obj) {
        $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
        $pdf .= ($index + 1)." 0 obj\n<< $obj >>\nendobj\n";
    }
    $pdf .= $xref."trailer\n<< /Root 1 0 R /Size 4 >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    foreach ([
        $factory->createWithContent('broken.pdf', substr($pdf, 0, -12)),
        $factory->createWithContent('wrong.txt', $pdf),
        $factory->createWithContent('large.pdf', $pdf)->size(51201),
    ] as $file) {
        $this->postJson($url, ['document_file' => $file])->assertStatus(422)->assertJsonValidationErrors('document_file');
    }
    $this->assertDatabaseCount('documents', 1);
    expect(Storage::disk('local')->allFiles('documents'))->toBe(['documents/smoke.pdf']);
    config(['filesystems.default' => 'public']);
    $name = $this->postJson($url, ['document_file' => $factory->createWithContent('ok.pdf', $pdf)->size(51200)])
        ->assertOk()->json('file_name');
    Storage::disk('local')->assertExists('documents/'.$name);
    Storage::disk('public')->assertMissing('documents/'.$name);
    $open = route('document.open', ['document_id' => $name]);
    $this->get($open)->assertOk()->assertStreamedContent($pdf);
    $this->get(route('document.open', ['document_id' => 'smoke.pdf']))->assertOk();
    $this->actingAs($other)->get($open)->assertForbidden();
});
