<?php

declare(strict_types=1);

// These GET routes change application data and belong in isolated feature tests.
const MUTATING_GET_ROUTES = [
    'literatures/documents/{file_name}/delete',
    'verify-email/{id}/{hash}',
];

const EXPECTED_REDIRECTS = [
    '/admin/photos' => '/photos/admin',
    '/admin/statistics' => '/admin/statistics/literatures',
    '/master/taxon' => '/master/taxon/order',
];

const GUEST_ROUTES = ['login', 'register', 'forgot-password', 'reset-password/{token}'];

function readJsonFile(string $file): array
{
    $contents = @file_get_contents($file);
    $value = $contents === false ? null : json_decode(ltrim($contents, "\xEF\xBB\xBF"), true);
    if (!is_array($value)) {
        fwrite(STDERR, "Could not read JSON file: $file" . PHP_EOL);
        exit(2);
    }

    return $value;
}

const PUBLIC_API_ROUTES = [
    'literatures' => ['/literatures/search'],
    'specimens' => ['/specimens/search'],
    'inventory' => ['/species/search', '/records/search', '/landmarks'],
    'photos' => ['/photos/search'],
];

$usage = <<<'USAGE'
Usage: php tests/check_api.php BASE_URL [--section NAME]... [--path PATH]... [--timeout SECONDS]
       php tests/check_api.php BASE_URL --routes ROUTES.json [--fixtures FIXTURES.json] [--timeout SECONDS]
Export routes with: php artisan route:list --json --except-vendor
Set KAIKON_TEST_COOKIE to the Cookie header from a signed-in test account.
Fixtures map Laravel URI templates to concrete paths, e.g. {"upper-taxa": "/upper-taxa?order_id=1"}.
Sections: literatures, specimens, inventory, photos (default: all).
Use --path to add a route with concrete test IDs or query parameters.
Example: php tests/check_api.php http://127.0.0.1:8000 --section inventory --path "/upper-taxa?order_id=1"
USAGE;

$timeout = 10.0;
$baseUrl = null;
$sections = [];
$extraPaths = [];
$routeFile = null;
$fixtureFile = null;

for ($i = 1; $i < $argc; $i++) {
    $argument = $argv[$i];

    if (in_array($argument, ['--help', '-h'], true)) {
        fwrite(STDOUT, $usage . PHP_EOL);
        exit(0);
    }

    if ($argument === '--timeout') {
        $value = $argv[++$i] ?? '';
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value <= 0) {
            fwrite(STDERR, "--timeout must be a finite positive number." . PHP_EOL);
            exit(2);
        }
        $timeout = (float) $value;
    } elseif ($argument === '--routes' || $argument === '--fixtures') {
        $file = $argv[++$i] ?? '';
        if ($file === '' || str_starts_with($file, '--')) {
            fwrite(STDERR, "$argument requires a JSON file." . PHP_EOL);
            exit(2);
        }
        if ($argument === '--routes') {
            $routeFile = $file;
        } else {
            $fixtureFile = $file;
        }
    } elseif ($argument === '--section') {
        $section = $argv[++$i] ?? '';
        if (!isset(PUBLIC_API_ROUTES[$section])) {
            fwrite(STDERR, "Select a section listed in --help." . PHP_EOL);
            exit(2);
        }
        $sections[] = $section;
    } elseif ($argument === '--path') {
        $path = $argv[++$i] ?? '';
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')
            || str_contains($path, '\\') || str_contains($path, '#')
            || preg_match('/[\x00-\x20\x7f]/', $path)) {
            fwrite(STDERR, "--path must be a URL path starting with one slash." . PHP_EOL);
            exit(2);
        }
        $extraPaths[] = $path;
    } elseif ($baseUrl === null && !str_starts_with($argument, '-')) {
        $baseUrl = $argument;
    } else {
        fwrite(STDERR, $usage . PHP_EOL);
        exit(2);
    }
}

$parts = parse_url($baseUrl ?? '');
if (!in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
    || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment'])
    || isset($parts['user']) || isset($parts['pass'])
    || preg_match('/[\x00-\x20\x7f]/', $baseUrl ?? '')) {
    fwrite(STDERR, "Supply the HTTP(S) base URL of the test environment." . PHP_EOL);
    exit(2);
}

if (($routeFile !== null && ($sections !== [] || $extraPaths !== []))
    || ($routeFile === null && $fixtureFile !== null)) {
    fwrite(STDERR, $usage . PHP_EOL);
    exit(2);
}

$exitCode = 0;
$checks = [];
$cookie = '';
if ($routeFile === null) {
    $paths = $extraPaths;
    foreach ($sections ?: array_keys(PUBLIC_API_ROUTES) as $section) {
        $paths = array_merge($paths, PUBLIC_API_ROUTES[$section]);
    }
    foreach (array_unique($paths) as $path) {
        $checks[] = [$path, false];
    }
} else {
    $cookie = getenv('KAIKON_TEST_COOKIE') ?: '';
    if (trim($cookie) === '' || preg_match('/[\x00-\x1f\x7f]/', $cookie)) {
        fwrite(STDERR, "Set KAIKON_TEST_COOKIE to a valid test-session Cookie header." . PHP_EOL);
        exit(2);
    }

    $routes = readJsonFile($routeFile);
    $fixtures = $fixtureFile === null ? [] : readJsonFile($fixtureFile);
    if (!array_is_list($routes) || $routes === []) {
        fwrite(STDERR, "Expected a non-empty Laravel route:list JSON array." . PHP_EOL);
        exit(2);
    }

    foreach ($routes as $route) {
        if (!is_array($route) || !is_string($route['uri'] ?? null) || !is_string($route['method'] ?? null)) {
            fwrite(STDERR, "Invalid Laravel route entry." . PHP_EOL);
            exit(2);
        }

        $uri = ltrim($route['uri'], '/');
        $methods = $route['method'];
        if (!in_array('GET', explode('|', $methods), true)) {
            fwrite(STDOUT, "SKIP $methods /$uri: requires a separate request scenario" . PHP_EOL);
            continue;
        }
        if (in_array($uri, MUTATING_GET_ROUTES, true) || !empty($route['domain'])) {
            fwrite(STDOUT, "SKIP GET /$uri: changes data or requires a specific domain" . PHP_EOL);
            continue;
        }

        $requiresFixture = str_contains($uri, '{') || $uri === 'upper-taxa';
        $path = $fixtures[$uri] ?? ($requiresFixture ? null : "/$uri");
        if ($path === null) {
            fwrite(STDOUT, "SKIP GET /$uri: supply a fixture path" . PHP_EOL);
            $exitCode = 1;
            continue;
        }

        $pattern = preg_replace('/\\\\\{[^}]+\\\\\}/', '[^/?#]+', preg_quote("/$uri", '~'));
        if (!is_string($path) || preg_match('/[\x00-\x20\x7f]/', $path)
            || str_starts_with($path, '//') || str_contains($path, '\\')
            || !preg_match("~^$pattern(?:\\?[^#]*)?$~D", $path)) {
            fwrite(STDERR, "Invalid fixture path for GET /$uri." . PHP_EOL);
            exit(2);
        }
        $checks[] = [$path, !in_array($uri, GUEST_ROUTES, true)];
    }
    if ($checks === []) {
        fwrite(STDERR, "No GET routes to check." . PHP_EOL);
        exit(1);
    }
}

foreach ($checks as [$path, $sendCookie]) {
    $headers = [
        'Accept: ' . ($routeFile === null ? 'application/json' : '*/*'),
        'User-Agent: KaikondbApiCheck/1.0',
    ];
    if ($sendCookie) {
        $headers[] = 'Cookie: ' . $cookie;
    }
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => $headers,
            'timeout' => $timeout,
            'follow_location' => 0,
            'ignore_errors' => true,
        ],
    ]);
    $response = @fopen(rtrim($baseUrl, '/') . $path, 'rb', false, $context);
    if ($response === false) {
        fwrite(STDERR, "FAIL GET $path: request failed" . PHP_EOL);
        $exitCode = 1;
        continue;
    }

    $metadata = stream_get_meta_data($response);
    fclose($response);

    $status = null;
    $location = null;
    foreach ($metadata['wrapper_data'] ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+([1-5][0-9]{2})(?:\s|$)/', $header, $match)) {
            $status = (int) $match[1];
        } elseif (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, 9));
        }
    }

    $passed = $status !== null && $status >= 200 && $status < 300;
    $expectedLocation = EXPECTED_REDIRECTS[parse_url($path, PHP_URL_PATH)] ?? null;
    if ($routeFile !== null && $expectedLocation !== null && $location !== null
        && in_array($status, [301, 302, 303, 307, 308], true)) {
        $sitePath = rtrim($parts['path'] ?? '', '/');
        $passed = parse_url($location, PHP_URL_PATH) === $sitePath . $expectedLocation;
    }
    $label = $passed ? 'PASS' : 'FAIL';
    $result = $status === null ? 'no HTTP status received' : "HTTP $status";
    fwrite(STDOUT, "$label GET $path: $result" . PHP_EOL);
    if (!$passed) {
        $exitCode = 1;
    }
}

exit($exitCode);

