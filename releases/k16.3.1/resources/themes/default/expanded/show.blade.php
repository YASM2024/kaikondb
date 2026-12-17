<x-kaikon::app-layout>
    @slot('header')
    {{ $header }}
    @endslot

    {{ \App\Support\ExpandedPageHtml::render($body) }}
</x-kaikon::app-layout>
