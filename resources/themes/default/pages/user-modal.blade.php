<!-- モーダルの設定 -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="userLabel">ユーザ・プロフィール編集</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div>
                    <div class="row px-2">
                        <div class="col-12 col-sm-4">
                            <div class="image-container">
                                <img id="userIcon" src="{{ url('/') }}/storage/profile/anonymousIcon.svg" class="rounded-circle object-fit-cover d-block mb-2" width="112" height="112" alt="プロフィール画像">
                                <button type="button" class="btn btn-outline-secondary btn-sm mb-3" id="editIcon">画像を変更</button>
                            </div>
                            <div class="d-none" data-field="id"></div>
                        </div>
                        <div class="col ps-sm-0 zebra-container">
                            <div class="row py-2 zebra">
                                <div class="h3 flex-grow-1" data-field="name" id="name"></div>
                            </div>
                            <div class="row py-2 zebra">
                                <div class="col-4">表示名</div>
                                <div class="col-8 px-0 d-inline-flex align-items-center">
                                    <input class="form-control me-2" data-field="show_name" aria-label="表示名" maxlength="255">
                                </div>
                            </div>
                            <div class="row py-2 zebra">
                                <div class="col-4">メール</div>
                                <div class="col-8 px-0 d-inline-flex align-items-center">
                                    <input class="form-control me-2" data-field="email" aria-label="メール" type="email">
                                </div>
                            </div>
                            <div class="row py-2 zebra">
                                <label class="col-4" for="description">自己紹介</label>
                                <div class="col-8 ps-0">
                                    <textarea class="form-control" id="description" data-field="description" rows="4" maxlength="255"></textarea>
                                </div>
                            </div>
                            <div class="row py-2 zebra" id="statusRow">
                                <div class="col-4">ステータス</div>
                                <div class="col-8 px-0">
                                    <div class="form-check form-switch" data-field="is_active">
                                        <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="is_active">
                                        <label class="form-check-label cursor-pointer" id="statusLabel" for="is_active"></label>
                                    </div>
                                </div>
                            </div>
                            <div class="row py-2 zebra" id="rolesRow">
                                <div class="col-4">権限</div>
                                <div class="col-8 px-0 d-inline-flex align-items-center">
                                    <div class="mx-2" name="editBtn" data-field="roles">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input cursor-pointer" type="checkbox" name="roles[]" id="role-001" value="001">
                                            <label class="form-check-label cursor-pointer" for="role-001">User</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input cursor-pointer" type="checkbox" name="roles[]" id="role-010" value="010">
                                            <label class="form-check-label cursor-pointer" for="role-010">Moderator</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input cursor-pointer" type="checkbox" name="roles[]" id="role-900" value="900">
                                            <label class="form-check-label cursor-pointer" for="role-900">Developer</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row py-2 zebra d-none" id="tagsRow">
                                <div class="col-4">担当タグ</div>
                                <div class="col-8 px-0 d-inline-flex align-items-center flex-wrap">
                                    <div class="mx-2" data-field="tags">
                                        @foreach($tags as $tag)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input cursor-pointer" type="checkbox" name="tags[]" id="tag-{{ $tag->id }}" value="{{ $tag->id }}">
                                            <label class="form-check-label cursor-pointer" for="tag-{{ $tag->id }}">{{ $tag->name }}</label>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="row py-2 zebra">
                                <div class="col-4">ログイン</div>
                                <div class="col-8 px-0" data-field="last_login"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <!-- 左寄せグループ -->
                <div>
                </div>

                <!-- 右寄せグループ（横並び） -->
                <div class="d-flex align-items-center gap-3">
                    <button id="submit" class="btn btn-primary">保存</button>
                    <button id="delete" type="button" class="btn btn-sm btn-danger">削除</button>
                </div>
            </div>

        </div><!-- /.modal-content -->
    </div><!-- /.modal-dialog -->
</div><!-- /.modal -->
