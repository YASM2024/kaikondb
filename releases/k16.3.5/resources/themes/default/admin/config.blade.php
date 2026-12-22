<x-kaikon::app-layout>
    @slot('header')
        設定値一覧
    @endslot

    <div class="container py-2">
        <div class="bg-light p-3 p-sm-5 mb-4 rounded">
            <div class="mb-4">
                <a href="{{ route('dashboard') }}">&larr; 管理者メニューへ戻る</a>
            </div>

            <h2 class="mb-4">設定値一覧</h2>
            <section class="bg-white border rounded p-3 mb-4" aria-labelledby="asset-heading">
                <h3 id="asset-heading" class="h5">静的ファイルの配布</h3>
                @if (session('assetResult'))
                    <p role="status">{{ session('assetResult') }}</p>
                @endif
                <dl class="mb-3">
                    <dt>ビルド識別子</dt>
                    <dd class="text-break"><code>{{ $distribution['id'] ?? '未配布' }}</code></dd>
                    <dt>最終更新</dt>
                    <dd>{{ $distribution['updated'] ?? $distribution['built'] ?? '未確認' }}</dd>
                    <dt>反映状況</dt>
                    <dd>{{ $distribution['error'] ?? '反映済み（全ファイル照合済み）' }}</dd>
                    <dt>直近の操作</dt>
                    <dd>{{ $distribution['last'] ?? '操作履歴なし' }}</dd>
                </dl>
                @unless (isset($distribution['error']))
                    <form method="POST" action="{{ route('admin.config.assets') }}">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $distribution['revision'] }}">
                        <label class="d-block mb-2">
                            <input type="checkbox" name="confirm" value="1" required>
                            全利用者が次回のページ読込時にJS・CSSなどを再取得します。開いている画面には影響しません。
                        </label>
                        <button class="btn btn-primary" type="submit">静的ファイルの再取得を促す</button>
                    </form>
                @endunless
            </section>

            @foreach ($sectionGroups as $groupName => $sections)
                <h4 class="mb-3 mt-4">{{ $groupName }}</h4>

                @if ($groupName === '設定値')
                    <p class="text-muted small mb-4">
                        テーマ、英語のプロジェクト名、各分野の表示、対象都道府県、情報提供フォーム、ジョブ・リスナーは <code>share/config/kaikon.php</code> で変更します。<br>
                        日本語のプロジェクト名、管理者名・メールアドレス、サイトURL、無操作タイムアウトは <code>share/.env</code> で変更します。<br>
                        設定やルートをキャッシュしている場合は、変更後に該当するキャッシュを再作成してください。
                    </p>
                @endif

                @foreach ($sections as $sectionName => $rows)
                    <h5 class="my-1 px-0 ps-3 py-3 me-3 bg-secondary text-light">{{ $sectionName }}</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th class="d-none d-md-table-cell" style="width: 25%;">項目</th>
                                    <th class="d-none d-md-table-cell" style="width: 20%;">キー</th>
                                    <th class="d-md-none">項目（キー）</th>
                                    <th>値</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="d-none d-md-table-cell fw-semibold">{{ $row['label'] }}</td>
                                        <td class="d-none d-md-table-cell"><code class="small">{{ $row['key'] }}</code></td>
                                        <td class="d-md-none">
                                            <span class="fw-semibold">{{ $row['label'] }}</span><br>
                                            <code class="small">（{{ $row['key'] }}）</code>
                                        </td>
                                        <td class="text-break" style="white-space: pre-line;">{{ $row['value'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</x-kaikon::app-layout>
