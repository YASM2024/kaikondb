<x-kaikon::app-layout>
    @slot('header')
    {{ $header }}
    @endslot

    <div data-expanded-body>
        {{ \App\Support\ExpandedPageHtml::render($body) }}
    </div>
</x-kaikon::app-layout>
