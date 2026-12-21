<x-kaikon::app-layout>
    @slot('header')
    開発・ヘルプ
    @endslot
    <style>
    @font-face {
        font-family: 'Anton';
        src: url({{ \App\Support\Distribution::url('fonts/Anton/Anton-Regular.ttf') }}) format('truetype');
    }
    </style>
    <div class="container py-2">
        <div class="text-left bg-light p-3 p-sm-5 mb-4 rounded">
            <h2 class="mb-4">開発・ヘルプ</h2>

            <div class="h5 mt-3 mb-2">システム情報</div>
            <div class="ps-3 d-inline-flex align-items-center">
                <div style="width: 5em; height: 5em;">
                    <x-kaikon::application-logo class="w-20 h-20 fill-current text-gray-500" />
                </div>
                <div class="py-3 ps-3" style="color: #494949;">
                    <div style="font-size: 3em;font-family: Anton; font-weight: 400;">{{ App\Constants\SystemInfo::SERVICE_NAME }}</div>
                    <p class="h5">v{{ App\Constants\SystemInfo::VERSION }}</p><small> (Released at {{ App\Constants\SystemInfo::RELEASED_AT }})</small>
                </div>
            </div>
            
            <div class="h5 mt-3 mb-2">開発リポジトリ</div>
            <div class="mb-4 ps-3"><a href="https://github.com/YASM2024/kaikondb/" target="_blank" rel="noopener noreferrer">https://github.com/YASM2024/kaikondb/</a></div>

            <div class="h5 mt-3 mb-2">使用説明書</div>
            <div class="mb-4 ps-3"><a href="">説明書</a></div>
            
            <h2 class="h5 mt-3 mb-2">協力御礼</h2>
            <p>本システムを支えるソフトウェアやデータ、素材を提供してくださった皆さまに、心より感謝申し上げます。</p>
            <h3 class="h6 fw-bold">システムと画面表示</h3>
            <ul>
                <li><a href="https://laravel.com/" target="_blank" rel="noopener noreferrer">Laravel</a>（アプリケーションの基盤）</li>
                <li><a href="https://image.intervention.io/" target="_blank" rel="noopener noreferrer">Intervention Image</a>（写真ギャラリーの画像処理）</li>
                <li><a href="https://getbootstrap.com/" target="_blank" rel="noopener noreferrer">Bootstrap</a>、<a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener noreferrer">Bootstrap Icons</a>（画面レイアウトと操作用アイコン）</li>
                <li><a href="https://www.chartjs.org/" target="_blank" rel="noopener noreferrer">Chart.js</a>、<a href="https://github.com/chartjs/chartjs-adapter-date-fns" target="_blank" rel="noopener noreferrer">chartjs-adapter-date-fns</a>、<a href="https://date-fns.org/" target="_blank" rel="noopener noreferrer">date-fns</a>（トップ画面のグラフ描画と日付処理）</li>
                <li><a href="https://highlightjs.org/" target="_blank" rel="noopener noreferrer">highlight.js</a>（コードの色分け表示）</li>
                <li><a href="https://tailwindcss.com/" target="_blank" rel="noopener noreferrer">Tailwind CSS</a>、<a href="https://alpinejs.dev/" target="_blank" rel="noopener noreferrer">Alpine.js</a>、<a href="https://axios-http.com/" target="_blank" rel="noopener noreferrer">Axios</a>（認証画面のスタイル、操作、通信）</li>
                <li><a href="https://www.jsdelivr.com/" target="_blank" rel="noopener noreferrer">jsDelivr</a>、<a href="https://cdnjs.com/" target="_blank" rel="noopener noreferrer">cdnjs</a>（ライブラリの配信）</li>
            </ul>
            <h3 class="h6 fw-bold">地図データ</h3>
            <ul>
                <li>行政地図は、国土交通省「<a href="https://nlftp.mlit.go.jp/ksj/" target="_blank" rel="noopener noreferrer">国土数値情報</a>」を加工して作成しました。</li>
            </ul>
            <h3 class="h6 fw-bold">フォント</h3>
            <ul>
                <li><a href="https://fonts.google.com/specimen/Anton" target="_blank" rel="noopener noreferrer">Anton</a>（このページのシステム名）</li>
                <li><a href="https://fonts.bunny.net/family/figtree" target="_blank" rel="noopener noreferrer">Figtree</a>（認証画面、Bunny Fonts 配信）</li>
                <li><a href="https://fonts.google.com/specimen/Noto+Sans+JP" target="_blank" rel="noopener noreferrer">Noto Sans JP</a>、<a href="https://moji.or.jp/ipafont/" target="_blank" rel="noopener noreferrer">IPAゴシック・IPA Pゴシック</a>（同梱の日本語フォント）</li>
            </ul>
            
        </div>
    </div>
</x-kaikon::app-layout>
