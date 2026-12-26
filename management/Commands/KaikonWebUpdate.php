<?php

namespace Management\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Management\Services\ReleaseManager;
use Management\Services\ReleaseUpdate;
use Management\Services\RestoreManager;
use Management\Services\WebUpdateStore;
use RuntimeException;
use Throwable;

class KaikonWebUpdate extends Command
{
    protected $signature = 'kaikon:web-update {action : run, status または acknowledge}';

    protected $description = '管理画面の更新申請を処理し、状態と復旧結果を確認';

    private const APPROVAL_WINDOW = 1800;

    public function handle(ReleaseManager $releases, ReleaseUpdate $update, RestoreManager $restore, WebUpdateStore $store): int
    {
        try {
            if (! $store->enabled()) {
                throw new RuntimeException('Web アップデートの受付ディレクトリがありません。');
            }

            return match ($this->argument('action')) {
                'status' => $this->showStatus($store, $releases),
                'run' => $this->runPending($store, $releases, $update, $restore),
                'acknowledge' => $this->acknowledge($store, $releases),
                default => self::INVALID,
            };
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }

    private function showStatus(WebUpdateStore $store, ReleaseManager $releases): int
    {
        $this->line(json_encode([
            'current' => $this->current($releases),
            'state' => $store->state(),
            'request' => $store->request(),
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }

    private function acknowledge(WebUpdateStore $store, ReleaseManager $releases): int
    {
        $observed = $store->state();
        if (! in_array($observed['status'] ?? null, ['running', 'recovery_required'], true)) {
            throw new RuntimeException('復旧確認が必要な実行はありません。');
        }
        if (! $this->input->isInteractive()
            || ! $this->confirm('稼働版、DB、公開ファイル、ワーカーの状態を確認し、必要な復旧を完了しましたか？')) {
            return self::FAILURE;
        }

        return $releases->exclusive(fn () => $store->locked(function () use ($store, $releases, $observed): int {
            $state = $store->state();
            if ($state !== $observed) {
                throw new RuntimeException('復旧確認中に状態が変わりました。status を確認してください。');
            }
            if ($store->request()) {
                $store->consume();
            }
            $store->save(array_replace($state, ['status' => 'acknowledged', 'current' => $releases->current()]));

            return self::SUCCESS;
        }));
    }

    private function runPending(
        WebUpdateStore $store, ReleaseManager $releases, ReleaseUpdate $update, RestoreManager $restore
    ): int {
        if (! $store->request()) {
            return self::SUCCESS;
        }

        return $releases->exclusive(function () use ($store, $releases, $update, $restore): int {
            $job = $store->locked(function () use ($store): ?array {
                $request = $store->request();
                $plan = $store->state();
                if (! $request || in_array($plan['status'] ?? null, ['running', 'recovery_required'], true)) {
                    return null;
                }
                $validation = Validator::make($request, [
                    'id' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
                    'requested_at' => ['required', 'integer'],
                    'actor' => ['required', 'integer', 'min:1'],
                    'action' => ['required', 'in:inspect,apply'],
                    'to' => ['required_if:action,inspect', 'regex:/\Ak\d+(?:\.\d+)*\z/'],
                    'backup' => ['required_if:action,inspect', 'string', 'max:100'],
                    'plan' => ['required_if:action,apply', 'regex:/\A[a-f0-9]{32}\z/'],
                    'migrate' => ['required_if:action,apply', 'boolean'],
                ]);
                if ($validation->fails()) {
                    $store->save(['status' => 'failed', 'stage' => 'check']);
                    $store->consume();
                    $this->error('不正な申請を破棄しました。');

                    return [];
                }
                $request = $validation->validated();
                $state = ['id' => $request['id'], 'actor' => $request['actor'], 'action' => $request['action'],
                    'requested_at' => $request['requested_at'],
                    'status' => 'running', 'stage' => 'check'];
                if ($request['action'] === 'apply') {
                    $state += array_intersect_key($plan, array_flip(['from', 'to', 'backup', 'pending', 'bundle']));
                } else {
                    $state += ['to' => $request['to'], 'backup' => $request['backup']];
                }
                $store->save($state);
                $store->consume();

                return [$request, $plan, $state];
            });
            if ($job === null) {
                return self::SUCCESS;
            }
            if ($job === []) {
                return self::FAILURE;
            }
            [$request, $approved, $state] = $job;
            $this->line("Web update {$state['id']} ({$state['action']}, Administrator #{$state['actor']})");
            $stage = function (string $phase) use ($store, $restore, &$state): void {
                if ($phase === 'migrate' || $phase === 'switch') {
                    $restore->requireMaintenance();
                }
                $state['stage'] = $phase;
                $store->save($state);
            };

            try {
                if ($request['action'] === 'inspect') {
                    [$plan] = $this->plan($releases, $update, $restore, $request['to'], $request['backup']);
                    $store->save(array_replace($state, $plan, ['status' => 'ready', 'checked_at' => time()]));
                    $this->info('事前検査が完了しました。');

                    return self::SUCCESS;
                }
                if (($approved['status'] ?? null) !== 'ready' || $approved['id'] !== $request['plan']
                    || $approved['actor'] !== $request['actor'] || time() - $approved['checked_at'] > self::APPROVAL_WINDOW
                    || ($approved['pending'] && ! $request['migrate'])) {
                    throw new RuntimeException('承認が無効または期限切れです。事前検査からやり直してください。');
                }
                $stage('maintenance');
                $restore->requireMaintenance();
                $stage('recheck');
                [$plan, $source, $target] = $this->plan($releases, $update, $restore, $approved['to'], $approved['backup']);
                foreach ($plan as $key => $value) {
                    if (! array_key_exists($key, $approved) || $value !== $approved[$key]) {
                        throw new RuntimeException('承認後に稼働版、配布物、DB、またはバックアップが変わりました。');
                    }
                }
                $restore->requireMaintenance();
                $notified = $update->execute($plan['from'], $plan['to'], $source, $target, false, $stage);
                $store->save(array_replace($state, [
                    'status' => $notified ? 'completed' : 'recovery_required',
                    'stage' => $notified ? 'done' : 'queue_restart',
                    'current' => $releases->current(),
                ]));
                if ($notified) {
                    $this->info("切り替え完了: {$plan['from']} → {$plan['to']}");
                } else {
                    $this->warn("稼働版は {$plan['to']} です。queue:restart に失敗しました。");
                }

                return $notified ? self::SUCCESS : self::FAILURE;
            } catch (Throwable $error) {
                $this->error($error->getMessage());
                $requiresRecovery = in_array($state['stage'], ['migrate', 'switch', 'switched'], true);
                $store->save(array_replace($state, [
                    'status' => $requiresRecovery ? 'recovery_required' : 'failed',
                    'current' => $this->current($releases),
                ]));

                return self::FAILURE;
            }
        });
    }

    private function plan(
        ReleaseManager $releases, ReleaseUpdate $update, RestoreManager $restore, string $to, string $backup
    ): array {
        $from = $releases->current();
        if (ReleaseManager::compare($to, $from) <= 0) {
            throw new RuntimeException('稼働版より新しい版を指定してください。');
        }
        $source = $releases->check($from);
        $target = $update->inspect($to, $source);
        $manifest = $restore->inspect($backup);
        if ($manifest['version'] !== $from) {
            throw new RuntimeException('稼働版のバックアップを指定してください。');
        }
        $plan = [
            'from' => $from, 'to' => $to, 'backup' => $backup,
            'pending' => $target['pending'], 'bundle' => $target['bundle'] ?? null,
            'fingerprint' => hash('sha256', json_encode([$source['database'], $manifest], JSON_THROW_ON_ERROR)),
        ];

        return [$plan, $source, $target];
    }

    private function current(ReleaseManager $releases): ?string
    {
        try {
            return $releases->current();
        } catch (Throwable) {
            return null;
        }
    }
}
