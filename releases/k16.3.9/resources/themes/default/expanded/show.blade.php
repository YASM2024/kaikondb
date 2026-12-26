<x-kaikon::app-layout>
    <x-slot:additionalStyles>
        <style>
            /* ヘッダの折り返しに合わせて本文の開始位置を確保する */
            body > header { position: sticky; top: 0; z-index: 1030; }
            body > header > nav.fixed-top { position: relative; }
            body > main > hr:first-child { display: none; }
            body > main { padding-top: 1rem; }
            .expanded-title-with-date {
                display: flex;
                align-items: center;
                gap: 1rem;
                overflow-wrap: anywhere;
            }
            .expanded-title-with-date > .expanded-date {
                margin-left: auto;
                white-space: nowrap;
                font: 400 .875rem/1.5 var(--bs-body-font-family);
                letter-spacing: normal;
            }
        </style>
    </x-slot:additionalStyles>

    @slot('header')
    {{ $header }}
    @endslot

    @if ($createdAt)
        <p class="container small text-body-secondary text-end mb-3">
            <span class="expanded-date text-body-secondary">
                <time datetime="{{ $createdAt->toDateString() }}">{{ $createdAt->format(session('locale') === 'en' ? 'M j, Y' : 'Y年n月j日') }}</time>
            </span>
        </p>
    @endif

    <div data-expanded-body>
        {{ \App\Support\ExpandedPageHtml::render($body) }}
    </div>
    @if ($createdAt)
        <script>
            (() => {
                const body = document.querySelector('[data-expanded-body]');
                const title = body.querySelector('h1, h2, h3, h4, h5, h6');
                if (!title) return;

                const row = body.previousElementSibling;
                const date = row.querySelector('.expanded-date');
                const wide = window.matchMedia('(min-width: 768px)');
                function placeDate() {
                    row.hidden = wide.matches;
                    title.classList.toggle('expanded-title-with-date', wide.matches);
                    (wide.matches ? title : row).append(date);
                }
                wide.addEventListener('change', placeDate);
                placeDate();
            })();
        </script>
    @endif
</x-kaikon::app-layout>
