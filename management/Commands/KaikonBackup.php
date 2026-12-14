<?php

namespace Management\Commands;

use Illuminate\Console\Command;
use Management\Services\BackupManager;
use Management\Services\ReleaseManager;
use Throwable;

class KaikonBackup extends Command
{
    protected $signature = 'kaikon:backup
        {id? : 検証対象のバックアップ ID（省略時は全件）}
        {--list : 保存済みの ID を表示}
        {--verify : 保存内容の整合性を検証}';

    protected $description = 'DB、環境設定、稼働版と共有ファイルのバックアップを作成・検証';

    public function handle(BackupManager $backups, ReleaseManager $releases): int
    {
        $id = $this->argument('id');
        if (($this->option('list') && $this->option('verify')) || ($id !== null && ! $this->option('verify'))) {
            $this->error('ID は --verify と一緒に指定し、--list と --verify は別々に実行してください。');

            return self::INVALID;
        }
        try {
            if ($this->option('list')) {
                $ids = $backups->ids();
                $this->line($ids ? implode(PHP_EOL, $ids) : 'バックアップはありません。');

                return self::SUCCESS;
            }
            if ($this->option('verify')) {
                $ids = $id === null ? $backups->ids() : [$id];
                if (! $ids) {
                    $this->error('検証できるバックアップがありません。');

                    return self::FAILURE;
                }
                $failed = false;
                foreach ($ids as $name) {
                    try {
                        $manifest = $backups->verify($name);
                        $count = count($manifest['database']['tables']);
                        $this->info("検証 OK: $name ({$manifest['database']['driver']}, {$count} テーブル)");
                    } catch (Throwable $error) {
                        $this->error("検証失敗: $name ".$error->getMessage());
                        $failed = true;
                    }
                }

                return $failed ? self::FAILURE : self::SUCCESS;
            }

            return $releases->exclusive(function () use ($backups, $releases) {
                $id = $backups->create($releases->current());
                $this->info("保存・検証完了: share/backups/$id");
                $this->warn('share/.backup-key はバックアップと別の安全な場所にも保管してください。');

                return self::SUCCESS;
            });
        } catch (Throwable $error) {
            $this->error('バックアップ処理に失敗しました。'.$error->getMessage());

            return self::FAILURE;
        }
    }
}
