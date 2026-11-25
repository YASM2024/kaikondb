<x-kaikon::app-layout>
    @slot('header')
        メンテナンス管理
    @endslot

    <div class="container py-2">
        <div class="bg-light p-3 p-sm-5 mb-4 rounded">
            <div class="mb-4">
                <a href="{{ route('dashboard') }}">&larr; 管理者メニューへ戻る</a>
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <h2 class="mb-3">アップデート</h2>
            <p class="text-muted small mb-3">
                配置済みのリリースへ切り替えます。実行処理はまだ接続していません。
            </p>
            <button type="button" class="btn btn-primary mb-5" disabled>アップデートを実行</button>

            <h2 class="mb-3">分野別メンテナンス</h2>
            <p class="text-muted small mb-4">
                各分野をメンテナンスモードにすると、一般ユーザーとモデレーターはその分野のページにアクセスできなくなります。
                管理者および開発者は引き続きアクセスできます。ログイン自体はブロックされません。
            </p>

            <div class="row g-4">
                @foreach ($sections as $section)
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <strong>{{ $section['label'] }}</strong>
                                @if ($section['enabled'])
                                    <span class="badge text-bg-warning">メンテナンス中</span>
                                @else
                                    <span class="badge text-bg-success">公開中</span>
                                @endif
                            </div>
                            <div class="card-body">
                                @unless ($section['featureEnabled'])
                                    <p class="text-muted small">この分野は設定上無効（<code>{{ $section['configKey'] }}=0</code>）のため、ルート自体が登録されていません。</p>
                                @endunless

                                <form method="post" action="{{ route('admin.section_maintenance.update') }}">
                                    @csrf
                                    <input type="hidden" name="section" value="{{ $section['key'] }}">

                                    <div class="form-check form-switch mb-3">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            role="switch"
                                            id="enabled-{{ $section['key'] }}"
                                            name="enabled"
                                            value="1"
                                            @checked($section['enabled'])
                                            @disabled(! $section['featureEnabled'])
                                        >
                                        <label class="form-check-label" for="enabled-{{ $section['key'] }}">
                                            メンテナンスモード
                                        </label>
                                    </div>

                                    @foreach (['ja' => '表示メッセージ（日本語）', 'en' => '表示メッセージ（English）'] as $lang => $caption)
                                        <div class="mb-3">
                                            <label class="form-label" for="message-{{ $lang }}-{{ $section['key'] }}">{{ $caption }}</label>
                                            <textarea
                                                class="form-control"
                                                id="message-{{ $lang }}-{{ $section['key'] }}"
                                                name="message_{{ $lang }}"
                                                rows="2"
                                                maxlength="500"
                                                @disabled(! $section['featureEnabled'])
                                            >{{ old('message_'.$lang, $section['message_'.$lang]) }}</textarea>
                                        </div>
                                    @endforeach

                                    @if ($section['updated_at'])
                                        <p class="text-muted small mb-3">
                                            最終更新: {{ $section['updated_at']->format('Y-m-d H:i') }}
                                        </p>
                                    @endif

                                    <button type="submit" class="btn btn-primary" @disabled(! $section['featureEnabled'])>保存</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-kaikon::app-layout>
