@php
    [$action, $bag, $fields] = match ($tab) {
        'users' => ['admin.users.store', 'createUser', [
            'name' => 'ユーザ名', 'email' => 'メールアドレス',
            'password' => '初期パスワード', 'password_confirmation' => '初期パスワード（確認）',
        ]],
        'roles' => ['admin.roles.store', 'createRole', ['code' => 'ロールコード（数字3桁）', 'name' => 'ロール名']],
        'tags' => ['admin.tags.save', 'createTag', ['name' => 'タグ名']],
    };
    $formErrors = $errors->getBag($bag);
@endphp
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createTitle" aria-hidden="true"
     @if($formErrors->any()) data-reopen @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="post" action="{{ route($action) }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="createTitle">{{ $tabs[$tab] }}を追加</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
            </div>
            <div class="modal-body">
                @if($tab === 'users')
                    <p class="text-secondary small">本人がログインすると認証メールが送信されます。認証後に「編集」からロールと担当タグを設定できます。</p>
                @elseif($tab === 'roles')
                    <p class="text-secondary small">追加したロールはユーザに割り当てられます。操作権限は付与されません。</p>
                @endif
                @foreach($fields as $field => $label)
                    <div class="mb-3">
                        <label class="form-label" for="create-{{ $field }}">{{ $label }}</label>
                        <input id="create-{{ $field }}" name="{{ $field }}" required
                               class="form-control @if($formErrors->has($field)) is-invalid @endif"
                               @if(str_starts_with($field, 'password'))
                                   type="password" autocomplete="new-password"
                               @else
                                   type="{{ $field === 'email' ? 'email' : 'text' }}" autocomplete="off"
                                   value="{{ $formErrors->any() ? old($field) : '' }}"
                                   @if($field === 'code') inputmode="numeric" pattern="[0-9]{3}" maxlength="3"
                                   @else maxlength="255" @endif
                               @endif>
                        @if($formErrors->has($field))
                            <div class="invalid-feedback">{{ $formErrors->first($field) }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">キャンセル</button>
                <button type="submit" class="btn btn-primary">追加する</button>
            </div>
        </form>
    </div>
</div>
