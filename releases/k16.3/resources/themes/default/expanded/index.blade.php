<x-kaikon::masters.page header="拡張ページ管理" script="/js/components/expanded/index.js">
    <div class="container py-4">
        <x-kaikon::masters.toolbar title="拡張ページ管理" add-button-id="addPageButton" add-button-label="ページを追加" />
        <a class="btn btn-outline-primary mb-3" href="{{ route('expanded_page.notices') }}">トップページのお知らせを編集</a>
        @if(session('imported'))
            <div class="alert alert-success">{{ session('imported') }}件を取り込みました。</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <x-kaikon::masters.search-card keyword-label="ページ名・ルート名で検索" keyword-placeholder="キーワードを入力" />
        <x-kaikon::masters.list-card list-title="ページ一覧"
            :subtitle="'カテゴリ名：'.__('settings.ExpandedArea').'（config/kaikon.php で変更）'"
            empty-message="該当するページがありません。" tbody-id="pageRows">
            <x-slot:head>
                @foreach(['順序', 'ページ名', 'ページ本文', '公開', '操作'] as $label)
                    <th class="text-nowrap px-3 py-3">{{ $label }}</th>
                @endforeach
            </x-slot:head>
        </x-kaikon::masters.list-card>
        <p class="small text-secondary mt-2">CSVは全件出力します。取込はUTF-8形式で、公開（open）は1、非公開は0を指定してください。</p>
        <form id="pageImport" method="post" action="{{ route('expanded_page.import') }}" enctype="multipart/form-data"
              data-export="{{ route('expanded_page.export') }}" data-create="{{ route('expanded_page.showCreate') }}"
              data-update="{{ route('expanded_page.update') }}">
            @csrf
        </form>
        <template id="pageTemplate">
            @foreach($expanded_pages as $page)
                <tr data-open="{{ (int) $page->open }}">
                    <td class="px-3">{{ $page->seq }}</td>
                    <td class="px-3 text-break">
                        <strong>{{ $page->title }}</strong>
                        <div class="text-secondary small">{{ $page->route_name }}</div>
                    </td>
                    <td class="px-3 text-break">{{ Str::limit(Str::squish(strip_tags($page->body)), 80) }}</td>
                    <td class="px-3">
                        <button type="button" data-id="{{ $page->id }}" class="btn btn-sm text-nowrap {{ $page->open ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                            title="公開状態を切り替え">{{ $page->open ? '公開' : '非公開' }}</button>
                    </td>
                    <td class="px-3 text-nowrap">
                        <a href="{{ route('expanded_page.showEdit', $page->route_name) }}" target="_blank" rel="noopener" title="編集" aria-label="編集"><i class="bi bi-pencil-square"></i></a>
                        <a href="{{ route('expanded_page.preview', $page->route_name) }}" target="_blank" rel="noopener" class="ms-2" title="プレビュー" aria-label="プレビュー"><i class="bi bi-box-arrow-up-right"></i></a>
                    </td>
                </tr>
            @endforeach
        </template>
    </div>
</x-kaikon::masters.page>
