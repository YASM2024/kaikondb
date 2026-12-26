<section class="mb-5" aria-labelledby="release-update-heading">
    <h2 id="release-update-heading" class="mb-3">アップデート</h2>
    @if (! $webUpdate['enabled'])
        <p class="text-muted">
            {{ !empty($webUpdate['unavailable']) ? '更新情報を読み取れません。CLI で状態を確認してください。' : 'Web アップデートは未設定です。管理 README の設定手順を確認してください。' }}
        </p>
    @else
        @php
            $updateState = $webUpdate['state'];
            $updateStatus = $updateState['status'] ?? null;
            $updateWaiting = (bool) $webUpdate['request'];
            $updateBlocked = $updateWaiting || in_array($updateStatus, ['running', 'recovery_required'], true);
            $statusText = match ($updateStatus) {
                'running' => '処理中。停止が疑われる場合は CLI で確認してください。',
                'ready' => '事前検査に合格しました。',
                'completed' => '切り替えとワーカー再起動通知が完了しました。',
                'failed' => '処理に失敗しました。管理プロセスのログを確認してください。',
                'recovery_required' => 'CLI での復旧確認が必要です。メンテナンスを維持してください。',
                'acknowledged' => 'CLI で復旧確認が記録されました。',
                default => null,
            };
            $stageText = match ($updateState['stage'] ?? null) {
                'check' => '事前検査・承認内容の確認',
                'maintenance' => '全体メンテナンスとワーカー停止の確認',
                'recheck' => '更新先とバックアップの再検査',
                'publish' => '公開ファイルの展開',
                'published' => '公開ファイルの展開完了',
                'cache' => '設定キャッシュの生成と再検査',
                'migrate' => '共有 DB のマイグレーション',
                'switch' => '稼働版の切り替え・起動検査',
                'switched', 'queue_restart' => '切り替え済み・ワーカー再起動通知',
                'done' => '完了',
                default => null,
            };
        @endphp

        <p>稼働版 <strong>{{ $webUpdate['current'] }}</strong></p>
        @if ($updateWaiting)
            <p role="status">管理プロセスの実行待ちです。この画面を再読み込みすると状態を確認できます。</p>
        @endif
        @if ($statusText)
            <div class="alert {{ in_array($updateStatus, ['failed', 'recovery_required'], true) ? 'alert-warning' : 'alert-info' }}" role="status">
                <p class="mb-1">{{ $statusText }}</p>
                <ul class="mb-0">
                    @if (isset($updateState['to']))<li>更新先 {{ $updateState['to'] }}</li>@endif
                    @if (isset($updateState['backup']))<li>バックアップ {{ $updateState['backup'] }}</li>@endif
                    @if ($stageText && $updateStatus !== 'ready')<li>工程 {{ $stageText }}</li>@endif
                    @if (isset($updateState['updated_at']))<li>最終記録 {{ $updateState['updated_at'] }}</li>@endif
                </ul>
                @if ($updateStatus === 'recovery_required' && ($updateState['stage'] ?? null) === 'queue_restart')
                    <p class="mt-2 mb-0">新版へ切り替え済みです。ワーカーの再起動を運用側で確認してください。</p>
                @endif
            </div>
        @endif
        @if ($updateStatus === 'ready' && !$updateWaiting)
            <div class="mb-3">
                <p class="mb-1">切り替え {{ $updateState['from'] }} → {{ $updateState['to'] }}</p>
                @if ($updateState['bundle'])
                    <p class="mb-1 text-break">検査済み配布物 <code>{{ $updateState['bundle'] }}</code></p>
                @endif
                @if ($updateState['pending'])
                    <p class="mb-1">未適用のマイグレーション</p>
                    <ul>
                        @foreach ($updateState['pending'] as $migration)
                            <li><code>{{ $migration }}</code></li>
                        @endforeach
                    </ul>
                @else
                    <p class="mb-1">未適用のマイグレーションはありません。</p>
                @endif
            </div>
            @if ($updateState['actor'] === (int) auth()->id() && $updateState['from'] === $webUpdate['current'])
                <form method="post" action="{{ route('admin.release.apply') }}" class="mb-4">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $updateState['id'] }}">
                    <p>検査完了から30分以内に承認してください。実行前に全体メンテナンスへ入り、キューワーカー・定期処理・外部からの書き込みを停止し、進行中の処理を完了させてください。</p>
                    <div class="form-check mb-2">
                        <input type="checkbox" name="compatible" id="release-compatible" class="form-check-input" value="1" required>
                        <label for="release-compatible" class="form-check-label">直前のバックアップ、書き込みの停止、新旧両版の互換性を確認しました。</label>
                    </div>
                    @if ($updateState['pending'])
                        <div class="form-check mb-2">
                            <input type="checkbox" name="migrate" id="release-migrate" class="form-check-input" value="1" required>
                            <label for="release-migrate" class="form-check-label">表示されたマイグレーションを共有 DB に適用します。</label>
                        </div>
                    @endif
                    <div class="form-check mb-3">
                        <input type="checkbox" name="switch" id="release-switch" class="form-check-input" value="1" required>
                        <label for="release-switch" class="form-check-label">{{ $updateState['to'] }} への切り替えを承認します。</label>
                    </div>
                    <button type="submit" class="btn btn-primary">アップデートを実行</button>
                </form>
            @endif
        @endif
        @if (!$updateBlocked && $webUpdate['targets'])
            <form method="post" action="{{ route('admin.release.inspect') }}">
                @csrf
                <div class="mb-2">
                    <label for="release-target" class="form-label">更新先</label>
                    <select name="to" id="release-target" class="form-select" required>
                        @foreach ($webUpdate['targets'] as $target)
                            <option value="{{ $target }}" @selected(old('to') === $target)>{{ $target }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label for="release-backup" class="form-label">稼働版のバックアップ ID</label>
                    <input name="backup" id="release-backup" type="text" value="{{ old('backup') }}" maxlength="100" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-outline-primary">事前検査を依頼</button>
            </form>
        @elseif (!$updateBlocked)
            <p>配置済みの新版はありません。</p>
        @endif
    @endif
</section>
