<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="shortcut icon" href="{{ \App\Support\Distribution::url('themes/default/assets/favicon.ico') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @if (\Illuminate\Support\Facades\Vite::isRunningHot() || (app()->runningUnitTests() && ! config('app.test_distribution')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <link rel="stylesheet" href="{{ \App\Support\Distribution::url('resources/css/app.css') }}">
            <script type="module" src="{{ \App\Support\Distribution::url('resources/js/app.js') }}"></script>
        @endif
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div>
                <a href="{{ route('home') }}" style="display: flex; align-items: center;">
                    <x-kaikon::application-logo class="w-20 h-20 fill-current text-gray-500" style="padding: 0.6em 0;" />
                    <span style="font-size: 1.4em; font-weight: bold;">{{ config('app.name', 'Laravel') }}</span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
