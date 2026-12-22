@props([
  'useChartjs' => false,
])
<!DOCTYPE html>
<html lang="ja" data-bs-theme="light">
  <head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $header ?? '' }}｜{{__('settings.ProjectTitle')}}</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="referrer" content="strict-origin-when-cross-origin">

  <link rel="icon" href="{{ url('favicon.ico') }}">
  <link rel="stylesheet" href="{{ \App\Support\Distribution::url('themes/default/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\Distribution::url('themes/default/css/highlight.css') }}">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    integrity="sha512-dPXYcDub/aeb08c63jRq/k6GaKccl256JQy/AnOq7CAnEZ9FzSL9wSbcZkMp4R26vBsMLFYH4kQ67/bbV8XaCQ=="
    crossorigin="anonymous">

  {{ $additionalStyles ?? '' }}

  <link rel="stylesheet" href="{{ \App\Support\Distribution::url('themes/simple/css/theme.css') }}">

@if ($useChartjs)
  @once
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.2.0/chart.min.js"
      integrity="sha512-VMsZqo0ar06BMtg0tPsdgRADvl0kDHpTbugCBBrL55KmucH6hP9zWdLIWY//OTfMnzz6xWQRxQqsUFefwHuHyg=="
      crossorigin="anonymous"></script>
  @endonce
@endif

</head>

<body class="simple-body">

<x-kaikon::site-header />

<main>
@include('kaikon::admin.partials.dashboard-link')
{{ $slot }}
</main>

<x-kaikon::site-footer />

<div id="powered-by" class="small">Powered by <a href="https://github.com/YASM2024/kaikondb/" target="_blank" rel="noopener noreferrer">KAIKON-DB</a></div>

{{ $modal ?? '' }}

  <script src="{{ \App\Support\Distribution::url('js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ \App\Support\Distribution::url('js/highlight.min.js') }}"></script>
  <script>hljs.highlightAll();</script>
  <script>
    window.CONFIG = Object.freeze({
        baseUrl: "{{ config('app.url') }}"
    });
  </script>
  {{ $scripts ?? '' }}

</body>
</html>
