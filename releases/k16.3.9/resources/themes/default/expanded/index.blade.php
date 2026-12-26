<x-kaikon::masters.page header="拡張ページ管理" script="/js/components/expanded/index.js">
    <div class="container py-4">
        <x-kaikon::masters.toolbar title="拡張ページ管理" add-button-id="addPageButton" add-button-label="ページを追加" />
        @if(session('imported'))
            <div class="alert alert-success">{{ session('imported') }}件を取り込みました。</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <x-kaikon::masters.search-card keyword-label="ページ名・ルート名で検索" keyword-placeholder="キーワードを入力"
            keyword-col="col-12 col-md-4" search-col="col-12 col-md-2">
            <x-slot:extraFilters>
                <div class="col-12 col-md-3">
                    <label for="pageTypeFilter" class="form-label">区分</label>
                    <select id="pageTypeFilter" class="form-select">
                        <option value="all">すべて</option>
                        <option value="notice">お知らせ</option>
                        <option value="expanded_page">拡張ページ</option>
                        <option value="both">両方</option>
                        <option value="none">リンクなし</option>
                    </select>
                </div>
            </x-slot:extraFilters>
        </x-kaikon::masters.search-card>
        <p class="small">公開ページのリンク先を切り替えます。拡張ページはフッタ、お知らせはTOPに表示されます。両方OFFでもURLから閲覧できます。</p>
        <x-kaikon::masters.list-card list-title="ページ一覧"
            :subtitle="'カテゴリ名：'.__('settings.ExpandedArea').'（share/config/kaikon.php で変更）'"
            empty-message="該当するページがありません。" tbody-id="pageRows">
            <x-slot:head>
                <th class="text-nowrap px-3 py-3">順序</th>
                <th class="text-nowrap px-3 py-3">ページ名<br>識別子</th>
                <th class="text-nowrap px-3 py-3">{{ __('settings.ExpandedArea') }}</th>
                <th class="text-nowrap px-3 py-3">お知らせ</th>
                <th class="text-nowrap px-3 py-3 d-none d-md-table-cell">ページ本文</th>
                <th class="text-nowrap px-3 py-3 d-none d-md-table-cell">作成年月日</th>
                <th class="text-nowrap px-3 py-3">公開</th>
                <th class="text-nowrap px-3 py-3">操作</th>
            </x-slot:head>
        </x-kaikon::masters.list-card>
        <p class="small text-secondary mt-2">
            区分（page_type）は expanded_page（フッタのみ）、notice（TOPのみ）、both（両方）、none（リンクなし）です。<br>
            お知らせの分類（notice_category）は important（重要なお知らせ）、system（システム情報）、other（その他）です。
            空欄のお知らせは「その他」になります。
        </p>
        <form id="pageExport" method="post" action="{{ route('expanded_page.export') }}">
            @csrf
            <input type="hidden" name="ids">
        </form>
        <form id="pageImport" method="post" action="{{ route('expanded_page.import') }}" enctype="multipart/form-data"
              data-create="{{ route('expanded_page.showCreate') }}"
              data-update="{{ route('expanded_page.update') }}">
            @csrf
        </form>
        <template id="pageTemplate">
            @foreach($expanded_pages as $page)
                <tr @class(['table-secondary' => !$page->open])
                    data-id="{{ $page->id }}" data-open="{{ (int) $page->open }}" data-page-type="{{ $page->page_type }}">
                    <td class="px-3">{{ $page->seq }}</td>
                    <td class="px-3" style="overflow-wrap: anywhere">
                        <strong>{{ $page->title }}</strong>
                        <div class="text-secondary small">{{ $page->route_name }}</div>
                    </td>
                    @foreach(['expanded_page' => __('settings.ExpandedArea'), 'notice' => 'お知らせ'] as $type => $label)
                        @php($enabled = in_array($page->page_type, [$type, 'both'], true))
                        <td class="px-3 text-center">
                            <input type="checkbox" class="form-check-input m-0" data-id="{{ $page->id }}" data-type="{{ $type }}"
                                aria-label="{{ $page->title }}の{{ $label }}" @checked($enabled)>
                        </td>
                    @endforeach
                    <td class="px-3 text-break d-none d-md-table-cell">{{ Str::limit(Str::squish(strip_tags($page->body)), 80) }}</td>
                    <td class="px-3 text-nowrap d-none d-md-table-cell">{{ $page->created_at?->format('Y年n月j日') ?? '—' }}</td>
                    <td class="px-3">
                        <button type="button" data-id="{{ $page->id }}" class="btn btn-sm text-nowrap {{ $page->open ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                            title="公開状態を切り替え">{{ $page->open ? '公開' : '非公開' }}</button>
                    </td>
                    <td class="px-3 text-nowrap">
                        <div class="actionIcons">
                            <a href="{{ route('expanded_page.showEdit', $page->route_name) }}" target="_blank" rel="noopener"
                                class="actionButton text-secondary text-decoration-none" title="編集" aria-label="編集">
                                <i class="bi bi-pencil-square"></i>
                                <span class="actionLabel">編集</span>
                            </a>
                            <a href="{{ route('expanded_page.preview', $page->route_name) }}" target="_blank" rel="noopener"
                                class="actionButton text-primary text-decoration-none" title="プレビュー" aria-label="プレビュー">
                                <i class="bi bi-box-arrow-up-right"></i>
                                <span class="actionLabel">プレビュー</span>
                            </a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </template>
    </div>
</x-kaikon::masters.page>
