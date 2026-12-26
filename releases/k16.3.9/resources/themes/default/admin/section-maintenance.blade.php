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
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            @if ($webUpdate !== null)
                @include('kaikon::admin.release-update')
            @endif

            <h2 class="mb-3">分野別メンテナンス</h2>
            <p class="text-muted small mb-4">
                各分野をメンテナンスモードにすると、一般ユーザーとモデレーターはその分野のページにアクセスできなくなります。
                管理者および開発者は引き続きアクセスできます。ログイン自体はブロックされません。
            </p>

            <div class="list-group">
                @foreach ($sections as $section)
                    <details class="list-group-item py-2" @if($errors->any() && old('section') === $section['key']) open @endif>
                        <summary class="py-1">
                            <strong class="ms-1 me-2">{{ $section['label'] }}</strong>
                            @if (! $section['featureEnabled'])
                                <span class="badge text-bg-secondary">設定で無効</span>
                            @elseif ($section['enabled'])
                                <span class="badge text-bg-warning">メンテナンス中</span>
                            @else
                                <span class="badge text-bg-success">公開中</span>
                            @endif
                        </summary>
                        <div class="border-top pt-3 mt-2">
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
                                        @checked(old('section') === $section['key'] ? (bool) old('enabled') : $section['enabled'])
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
                                        >{{ old('section') === $section['key'] ? old('message_'.$lang) : $section['message_'.$lang] }}</textarea>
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
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</x-kaikon::app-layout>
