<x-kaikon::app-layout>
    <x-slot:header>お知らせ管理</x-slot:header>
    <div class="container py-4" style="max-width: 900px">
        <a href="{{ route('expanded_page.index') }}">← 拡張ページ管理に戻る</a>
        <h1 class="h3 mt-3">トップページのお知らせ</h1>
        <p>保存するとすぐに公開されます。重要なお知らせを優先し、日付の新しい順に表示します。</p>
        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        @foreach([-1 => []] + $items as $index => $item)
            @php
                $retry = (string) old('index') === (string) $index;
                $value = fn ($name, $default) => $retry ? old($name) : $default;
            @endphp
            <details class="border rounded mb-3" @if($retry || !$items) open @endif>
                <summary class="p-3 bg-light fw-bold">
                    @if($index === -1)
                        ＋ お知らせを追加
                    @else
                        {{ $item['date'] }}　{{ __('home_notices.'.$item['category']) }}　{{ $item['ja']['title'] }}
                    @endif
                </summary>
                <form method="post" action="{{ route('expanded_page.notices.save') }}" class="p-3">
                    @csrf
                    <input type="hidden" name="version" value="{{ $retry ? old('version') : $version }}">
                    <input type="hidden" name="index" value="{{ $index }}">
                    <div class="row g-3">
                        <label class="col-sm-6">日付
                            <input class="form-control" type="date" required name="date" value="{{ $value('date', $item['date'] ?? today()->toDateString()) }}">
                        </label>
                        <label class="col-sm-6">区分
                            <select class="form-select" name="category">
                                @foreach(['update', 'system', 'important'] as $category)
                                    <option value="{{ $category }}" @selected($value('category', $item['category'] ?? 'update') === $category)>{{ __('home_notices.'.$category) }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    @foreach(['ja' => '', 'en' => '_en'] as $lang => $suffix)
                        @if($suffix)
                            <p class="small text-secondary mt-3 mb-0">英語は任意です。見出しと本文を両方空欄にすると日本語を表示します。</p>
                        @endif
                        <label class="d-block mt-3">見出し（{{ $suffix ? '英語' : '日本語' }}）
                            <input class="form-control" name="title{{ $suffix }}" maxlength="255" @required(!$suffix)
                                   value="{{ $value('title'.$suffix, $item[$lang]['title'] ?? '') }}">
                        </label>
                        <label class="d-block mt-3">本文（{{ $suffix ? '英語' : '日本語' }}）
                            <textarea class="form-control" name="body{{ $suffix }}" rows="4" maxlength="10000" @required(!$suffix)>{{ $value('body'.$suffix, $item[$lang]['body'] ?? '') }}</textarea>
                        </label>
                    @endforeach
                    <div class="d-flex justify-content-between mt-3">
                        <button class="btn btn-primary" name="action" value="save">保存して公開</button>
                        @if($index !== -1)
                            <button class="btn btn-outline-danger" name="action" value="delete" formnovalidate
                                    onclick="return confirm('このお知らせを削除しますか？')">削除</button>
                        @endif
                    </div>
                </form>
            </details>
        @endforeach
    </div>
</x-kaikon::app-layout>
