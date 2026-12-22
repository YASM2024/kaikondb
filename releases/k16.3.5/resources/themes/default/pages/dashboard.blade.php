@php
    $roles = \Illuminate\Support\Facades\Auth::user()->roles->pluck('name')->toArray();
@endphp
<x-kaikon::app-layout>
    @slot('header')
    管理者メニュー
    @endslot
    <div class="container py-2">
        <div class="text-left bg-light p-3 p-sm-5 mb-4 rounded">
            <h2 class="mb-4">管理者メニュー</h2>

            <div class="row">
                @if (isset($roles) && is_null($roles))
                <div class="col border-top border-left">
                <!-- ロール未設定 -->
                <a href="./">ユーザ認証を行ってください。</a>
                </div>
                @else
                <!-- ロール設定済 -->
                @if (auth()->user()->canModerate())
                @if(config('kaikon.LITERATURES')==1)
                <div class="col-sm-6 col-md-4">
                    <h5 class="my-1 px-0 ps-3 py-3 me-3 bg-secondary text-light">文献データ管理</h5>
                    <ul class="icon-list ps-3">
                        <li class="text-muted d-flex align-items-start mb-1"><a href="{{route('literature.create')}}">データ追加</a></li>
                        <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.literatures.io') }}">データ一括管理</a></li>
                        @if (auth()->user()->canManageContent())
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.history.literatures') }}">履歴</a></li>
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.statistics.literatures') }}">統計</a></li>
                        @endif
                    </ul>
                </div>
                @endif

                @if (config('kaikon.SPECIMENS')==1)
                <div class="col-sm-6 col-md-4">
                    <h5 class="my-1 px-0 ps-3 py-3 me-3 bg-secondary text-light">標本情報管理</h5>
                    <ul class="icon-list ps-3">
                        <li class="d-flex align-items-start mb-1"><a href="{{ route('specimen.create') }}">データ追加</a></li>
                        <li class="d-flex align-items-start mb-1"><a href="">データ一括管理</a></li>
                        @if (auth()->user()->canManageContent())
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.history.specimens') }}">履歴</a></li>
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.statistics.specimens') }}">統計</a></li>
                        @endif
                    </ul>
                </div>
                @endif

                @if(config('kaikon.INVENTORY')==1)
                <div class="col-sm-6 col-md-4">
                    <h5 class="my-1 px-0 ps-3 py-3 me-3 bg-secondary text-light">分布データ管理</h5>
                    <ul class="icon-list ps-3">
                        <li class="text-muted d-flex align-items-start mb-1"><a href="{{route('record.create')}}">データ追加</a></li>
                        <li class="d-flex align-items-start mb-1"><a href="">データ一括管理</a></li>
                        @if (auth()->user()->canManageContent())
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.history.records') }}">履歴</a></li>
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.statistics.records') }}">統計</a></li>
                        @endif
                    </ul>
                </div>
                @endif
                @endif

                @if(config('kaikon.PHOTOS')==1)
                <div class="col-sm-6 col-md-4">
                    <h5 class="my-1 px-0 ps-3 py-3 me-3 bg-secondary text-light">昆虫写真管理</h5>
                    <ul class="icon-list ps-3">
                        @if (auth()->user()->canModerate())
                        <li class="d-flex align-items-start mb-1"><a href="{{ route('photos.admin') }}">投稿承認・取下げ</a></li>
                        @if (auth()->user()->canManageContent())
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.history.photos') }}">履歴</a></li>
                            <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.statistics.photos') }}">統計</a></li>
                        @endif
                        @endif
                        <li class="d-flex align-items-start mb-1"><a href="./photos/download">メタデータダウンロード</a></li>
                    </ul>
                </div>
                @endif

                @if (auth()->user()->canManageContent())
                <!-- ゆくゆくは moderator に開放する予定 -->
                <div class="col-sm-6 col-md-4">
                    <h5 class="my-1 px-0 ps-3 py-3 me-3 bg-secondary text-light">マスタ管理</h5>
                    <ul class="icon-list ps-3">
                        <li class="d-flex align-items-start mb-1"><a href="./master/taxon">分類マスタ(目/科/種)</a></li>
                        <li class="d-flex align-items-start mb-1"><a href="./master/municipality/show">市町村マスタ</a></li>
                        <li class="d-flex align-items-start mb-1"><a href="./master/journal/show">雑誌情報マスタ</a></li>
                        @if(config('kaikon.INVENTORY')==1)
                        <li class="d-flex align-items-start mb-1"><a href="{{ route('landmarkMaster') }}">登録地点マスタ</a></li>
                        @endif
                    </ul>
                </div>
                @endif

                @if (auth()->user()->canManageContent())
                <div class="col-sm-6 col-md-4">
                    <h5 class="my-1 px-0 ps-3 py-3 me-3 bg-secondary text-light">システム管理</h5>
                    <ul class="icon-list ps-3">
                        <li class="d-flex align-items-start mb-1"><a href="{{route('expanded_page.index')}}">拡張ページ管理</a></li>
                        @if (auth()->user()->isAdmin())
                        <li class="d-flex align-items-start mb-1"><a href="{{route('admin.showUsers')}}">ユーザ・ロール・タグ管理</a></li>
                        @endif
                        <li class="d-flex align-items-start mb-1"><a href="{{ route('admin.section_maintenance') }}">メンテナンス管理</a></li>
                        <li class="d-flex align-items-start mb-1"><a href="{{route('admin.config')}}">設定値一覧</a></li>
                    </ul>
                </div>
                @endif
                @endif

            </div>

        </div>
    </div>
</x-kaikon::app-layout>
