@props([
    'header' => '',
    'script' => '',
])

<x-kaikon::app-layout>
    <x-slot:additionalStyles>
        <link rel="stylesheet" href="{{ \App\Support\Distribution::url('themes/default/css/masters.css') }}">
        {{ $styles ?? '' }}
    </x-slot:additionalStyles>

    <x-slot:header>{{ $header }}</x-slot:header>

    {{ $slot }}

    <x-slot:scripts>
        <script src="{{ \App\Support\Distribution::url($script) }}" type="module"></script>
    </x-slot:scripts>
</x-kaikon::app-layout>
