<x-kaikon::masters.page header="ユーザ・ロール・タグ管理" script="/js/components/admin/users/index.js">
    @php
        $tabs = ['users' => 'ユーザ', 'roles' => 'ロール', 'tags' => 'タグ'];
        $tab = array_key_exists((string) request('tab'), $tabs) ? request('tab') : 'users';
        $items = match ($tab) { 'roles' => $roles, 'tags' => $tags, default => $users };
        $roleAbbreviations = ['999' => 'Adm', '900' => 'Dev', '010' => 'Mod', '001' => 'Usr'];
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
                    'users' => 'ユーザ名・アイコンからプロフィール・ロール・担当タグを変更できます。',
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
                            <th @class(['text-nowrap', $tab === 'users' ? 'px-2 py-3 px-lg-3' : 'p-3', 'd-none d-lg-table-cell' => $tab === 'users' && in_array($heading, ['表示名', '操作'], true)])>{{ $heading }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody id="managementRows">
                    @if($tab === 'users')
                        @foreach($users as $user)
                            <tr data-status="{{ $user->email_verified_at ? (int) $user->is_active : 'pending' }}">
                                <td class="px-2 py-3 px-lg-3 text-break">
                                    <button type="button" class="btn btn-link d-flex align-items-center gap-2 p-0 text-start"
                                        data-edit-user="{{ $user->id }}" title="編集">
                                        <img src="{{ url('storage/profile/'.($user->profile?->icon ?: 'anonymousIcon.svg')) }}"
                                            width="32" height="32" class="rounded-circle object-fit-cover flex-shrink-0" loading="lazy" alt="">
                                        <span>
                                            {{ $user->name }}
                                            @if(filled($user->profile?->show_name))
                                                <small class="d-block d-lg-none text-secondary">（{{ $user->profile->show_name }}）</small>
                                            @endif
                                        </span>
                                    </button>
                                </td>
                                <td class="px-2 py-3 px-lg-3 d-none d-lg-table-cell">{{ $user->profile?->show_name ?? '—' }}</td>
                                <td class="px-2 py-3 px-lg-3">
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($user->roles as $role)
                                            <span class="badge text-bg-secondary" title="{{ $role->name }}">
                                                <span aria-hidden="true">{{ $roleAbbreviations[$role->code] ?? \Illuminate\Support\Str::limit($role->name, 4) }}</span>
                                                <span class="visually-hidden">{{ $role->name }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-2 py-3 px-lg-3">{{ $user->tags->implode('name', '、') }}</td>
                                <td class="px-2 py-3 px-lg-3 text-nowrap">
                                    @if($user->email_verified_at)
                                        @php
                                            $action = $user->is_active ? '無効化' : '再有効化';
                                        @endphp
                                        <button type="button" data-toggle-user="{{ $user->id }}"
                                            class="actionButton {{ $user->is_active ? 'text-danger' : 'text-success' }} {{ $user->id == auth()->id() ? 'opacity-50' : '' }}"
                                            title="{{ $action }}" aria-label="{{ $action }}" @disabled($user->id == auth()->id())>
                                            <i class="bi {{ $user->is_active ? 'bi-slash-circle' : 'bi-arrow-clockwise' }}"></i>
                                            <span class="actionLabel">{{ $action }}</span>
                                        </button>
                                    @else
                                        未認証
                                    @endif
                                </td>
                                <td class="px-2 py-3 px-lg-3 d-none d-lg-table-cell">
                                    <button type="button" class="actionButton text-secondary" data-user-id="{{ $user->id }}" title="編集" aria-label="編集">
                                        <i class="bi bi-pencil"></i>
                                        <span class="actionLabel">編集</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        @foreach($items as $item)
                            <tr>
                                <td class="p-3">{{ $item->code ?? $item->id }}</td>
                                <td class="p-3">{{ $item->name }}</td>
                                <td class="p-3">
                                    @forelse($users->filter(fn ($user) => $user->{$tab}->contains($item)) as $member)
                                        <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 mb-1"
                                            data-user-id="{{ $member->id }}">
                                            <img src="{{ url('storage/profile/'.($member->profile?->icon ?: 'anonymousIcon.svg')) }}"
                                                width="24" height="24" class="rounded-circle object-fit-cover flex-shrink-0" loading="lazy" alt="">
                                            <span>{{ $member->name }}</span>
                                        </button>
                                    @empty
                                        <span class="text-secondary">未割当</span>
                                    @endforelse
                                </td>
                                <td class="p-3 text-nowrap">
                                    @php
                                        $inUse = ($tab === 'roles' ? $usedRoleIds : $usedTagIds)->has($item->id);
                                        $protected = $tab === 'roles' && $item->isSystemRole();
                                    @endphp
                                    @if($tab === 'tags')
                                        <button type="button" class="actionButton text-secondary" title="編集" aria-label="編集"
                                                data-bs-toggle="modal" data-bs-target="#createModal"
                                                data-tag-url="{{ route('admin.tags.save', $item) }}" data-tag-name="{{ $item->name }}">
                                            <i class="bi bi-pencil"></i>
                                            <span class="actionLabel">編集</span>
                                        </button>
                                    @endif
                                    @if($protected)
                                        <small class="text-secondary">標準ロール</small>
                                    @else
                                        <form class="d-inline" method="post" action="{{ route('admin.'.$tab.'.delete', $item) }}"
                                              onsubmit="return confirm('この{{ $tabs[$tab] }}を削除しますか？')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="actionButton text-danger" title="削除" aria-label="削除" @disabled($inUse)>
                                                <i class="bi bi-trash"></i>
                                                <span class="actionLabel">削除</span>
                                            </button>
                                            @if($inUse)
                                                <small class="text-secondary">使用中</small>
                                            @endif
                                        </form>
                                    @endif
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
