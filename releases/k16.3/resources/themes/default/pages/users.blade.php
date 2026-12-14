<x-kaikon::masters.page header="ユーザ・ロール・タグ管理" script="/js/components/admin/users/index.js" script-version="20261214-2">
    @php
        $tabs = ['users' => 'ユーザ', 'roles' => 'ロール', 'tags' => 'タグ'];
        $tab = array_key_exists((string) request('tab'), $tabs) ? request('tab') : 'users';
        $items = match ($tab) { 'roles' => $roles, 'tags' => $tags, default => $users };
    @endphp
    <div class="container py-4" id="admin-users-app" data-api-base="{{ route('admin.showUsers') }}"
         data-self="{{ auth()->id() }}" data-wait-image="{{ url('/storage/img/wait.png') }}"
         data-profile-dir="{{ url('/storage/profile') }}">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
            <h1 class="h3 mb-1">ユーザ・ロール・タグ管理</h1>
            <a href="{{ request()->fullUrl() }}" class="btn btn-outline-secondary">再読込</a>
        </div>
        <nav class="nav nav-tabs mb-3">
            @foreach($tabs as $key => $label)
                <a class="nav-link @if($tab === $key) active @endif" href="{{ route('admin.showUsers', ['tab' => $key]) }}">{{ $label }}</a>
            @endforeach
        </nav>
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @if(session('notice'))
            <div class="alert alert-success">{{ session('notice') }}</div>
        @endif
        <x-kaikon::masters.search-card :keyword-label="$tab === 'users' ? 'ユーザ名・表示名・ロール・タグで検索' : $tabs[$tab].'を検索'"
            keyword-placeholder="キーワードを入力" :show-status-filter="$tab === 'users'" />
        <div class="card shadow-sm border-0">
            <x-kaikon::masters.list-header :list-title="$tabs[$tab].'一覧'"
                :subtitle="match ($tab) {
                    'users' => '編集からプロフィール・ロール・担当タグを変更できます。',
                    'roles' => '標準ロールと使用中のロールは削除できません。',
                    'tags' => '使用中のタグは削除できません。',
                }">
                <x-slot:csv>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">追加</button>
                        <span class="badge text-bg-primary rounded-pill" id="countPill">{{ $items->count() }}件</span>
                    </div>
                </x-slot:csv>
            </x-kaikon::masters.list-header>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr>
                        @foreach($tab === 'users' ? ['ユーザ名', '表示名', 'ロール', '担当タグ', '状態', '操作'] : ['ID', $tabs[$tab].'名', '所属ユーザ', '操作'] as $heading)
                            <th class="text-nowrap p-3">{{ $heading }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody id="managementRows">
                    @if($tab === 'users')
                        @foreach($users as $user)
                            <tr data-status="{{ $user->email_verified_at ? (int) $user->is_active : 'pending' }}">
                                <td class="p-3">{{ $user->name }}</td>
                                <td class="p-3">{{ $user->profile?->show_name ?? '—' }}</td>
                                <td class="p-3">{{ $user->roles->implode('name', ' / ') }}</td>
                                <td class="p-3">{{ $user->tags->implode('name', '、') }}</td>
                                <td class="p-3 text-nowrap">
                                    @if($user->email_verified_at)
                                        <div class="form-check form-switch">
                                            <input class="form-check-input form-check-custom" id="index-{{ $user->id }}" type="checkbox" role="switch"
                                                @checked($user->is_active) @disabled($user->id == auth()->id())>
                                            <label for="index-{{ $user->id }}">{{ $user->is_active ? '有効' : '無効' }}</label>
                                        </div>
                                    @else
                                        未認証
                                    @endif
                                </td>
                                <td class="p-3"><button class="btn btn-sm btn-outline-primary text-nowrap" data-user-id="{{ $user->id }}">編集</button></td>
                            </tr>
                        @endforeach
                    @else
                        @foreach($items as $item)
                            <tr>
                                <td class="p-3">{{ $item->code ?? $item->id }}</td>
                                <td class="p-3">
                                    @if($tab === 'tags')
                                        <div class="d-flex gap-2">
                                            <form method="post" class="d-flex gap-2" action="{{ route('admin.tags.save', $item) }}">
                                                @csrf
                                                <input class="form-control form-control-sm" style="min-width:10rem" name="name" aria-label="タグ名" value="{{ $item->name }}" maxlength="255" required>
                                                <button class="btn btn-sm btn-outline-primary text-nowrap">保存</button>
                                            </form>
                                        </div>
                                    @else
                                        {{ $item->name }}
                                    @endif
                                </td>
                                <td class="p-3">
                                    @forelse($users->filter(fn ($user) => $user->{$tab}->contains($item)) as $member)
                                        <button class="btn btn-sm btn-outline-secondary mb-1" data-user-id="{{ $member->id }}">{{ $member->name }}</button>
                                    @empty
                                        <span class="text-secondary">未割当</span>
                                    @endforelse
                                </td>
                                <td class="p-3 text-nowrap">
                                    @php
                                        $inUse = ($tab === 'roles' ? $usedRoleIds : $usedTagIds)->has($item->id);
                                        $protected = $tab === 'roles' && $item->isSystemRole();
                                    @endphp
                                    <form method="post" action="{{ route('admin.'.$tab.'.delete', $item) }}"
                                          onsubmit="return confirm('この{{ $tabs[$tab] }}を削除しますか？')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" @disabled($inUse || $protected)>削除</button>
                                        @if($inUse || $protected)
                                            <small class="text-secondary">{{ $protected ? '標準ロール' : '使用中' }}</small>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                    </tbody>
                </table>
                <div id="emptyBox" class="p-3 text-secondary" hidden>該当するデータがありません。</div>
            </div>
        </div>
    </div>
    @include('kaikon::pages.management-create-modal')
    @include('kaikon::pages.user-modal')
</x-kaikon::masters.page>
