<x-kaikon::app-layout>
    <x-slot:additionalStyles>
        <link rel="stylesheet" href="{{ \App\Support\Distribution::url('themes/default/css/photos.css') }}">
        {{ $styles ?? '' }}
    </x-slot:additionalStyles>

    <x-slot:header>{{ $header }}</x-slot:header>

    {{ $slot }}

    <x-slot:scripts>
        <script src="{{ \App\Support\Distribution::url('js/paginationMessage.js') }}"></script>
        <script src="{{ \App\Support\Distribution::url('js/nextPageLoader.js') }}"></script>
        @include('kaikon::photos.partials.config')
        <script type="module" src="{{ \App\Support\Distribution::url('js/components/photos/init.js') }}"></script>
    </x-slot:scripts>
</x-kaikon::app-layout>
