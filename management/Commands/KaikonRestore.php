<?php

namespace Management\Commands;

use Illuminate\Console\Command;
use Management\Services\BackupManager;
use Management\Services\ReleaseManager;
use Management\Services\RestoreManager;
use RuntimeException;
use Throwable;

class KaikonRestore extends Command
{
    protected $signature = 'kaikon:restore {id? : バックアップ ID} {--check : 検査のみ。復元しない}';

    protected $description = '検証済みバックアップから DB、環境設定、共有ファイルと稼働版を復元';

    public function handle(BackupManager $backups, ReleaseManager $releases, RestoreManager $restore): int
    {
        try {
            $id = $this->argument('id');
            if ($id === null) {
                $ids = $backups->ids();
                if (! $ids || ! $this->input->isInteractive()) {
                    $this->error($ids ? 'バックアップ ID を指定してください。' : 'バックアップはありません。');

                    return self::FAILURE;
                }
                $id = $this->choice('復元対象', ['キャンセル', ...$ids], 0);
                if ($id === 'キャンセル') {
                    return self::SUCCESS;
                }
            }
            $target = $restore->inspect($id);
            $current = $releases->current();
            $this->info("バックアップ検証 OK: $id");
            $this->line("保存日時: {$target['created_at']}  稼働版: $current → {$target['version']}");
            $this->line('DB: '.$target['database']['driver'].' / '.count($target['database']['tables']).' テーブル');
            $this->line(isset($target['files']['kaikon.enc'])
                ? 'share/config/kaikon.php は保存時の内容に復元します。'
                : '共有設定を含まないため、現在の share/config/kaikon.php を維持します。');
            if ($this->option('check')) {
                $this->line('事前検査のみ。復元は行っていません。');

                return self::SUCCESS;
            }
            $restore->requireMaintenance();
            $this->warn('現在の状態を退避後、DB・.env・public・storage/app・current を上書きします。保存後に追加されたデータも除去されます。');
            if (! $this->input->isInteractive()) {
                $this->error('復元には対話確認が必要です。');

                return self::FAILURE;
            }
            if (! $this->confirm('書き込みを停止した状態で、このバックアップに復元しますか？')) {
                $this->line('復元をキャンセルしました。');

                return self::SUCCESS;
            }

            return $releases->exclusive(function () use ($restore, $target, $current) {
                $restore->restore($target, $current, fn ($id) => $this->info("復元直前の退避 ID: $id"));
                $this->info('復元・検証完了。メンテナンス中です。設定と動作を確認し、php artisan up で再開してください。');

                return self::SUCCESS;
            });
        } catch (Throwable $error) {
            $this->error($error instanceof RuntimeException && ! $error instanceof \PDOException
                ? $error->getMessage() : '復元処理に失敗しました。バックアップ、接続設定、権限を確認してください。');

            return self::FAILURE;
        }
    }
}
