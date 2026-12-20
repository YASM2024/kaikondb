<?php

namespace Management\Commands;

use Illuminate\Console\Command;
use Management\Services\ReleaseManager;
use RuntimeException;
use Throwable;

class KaikonUpdate extends Command
{
    protected $signature = 'kaikon:update {--check : 新版を検査するだけで切り替えない}';

    protected $description = '配置済みの新版を検査し、対話形式で切り替え';

    protected bool $rollback = false;

    public function handle(ReleaseManager $manager): int
    {
        try {
            $from = $manager->current();
            $this->info("稼働版: $from");
            $targets = array_values(array_filter($manager->versions(), function ($name) use ($from) {
                $order = ReleaseManager::compare($name, $from);

                return $this->rollback ? $order < 0 : $order > 0;
            }));
            $check = ! $this->rollback && $this->option('check');
            if ($check) {
                $source = $manager->check($from);
                $this->showReport($source);
                $failed = false;
                foreach ($targets as $name) {
                    try {
                        $this->inspect($manager, $name, $source);
                    } catch (Throwable $error) {
                        $this->error($error->getMessage());
                        $failed = true;
                    }
                }
                if (! $targets) {
                    $this->line('更新可能な新版はありません。');
                }

                return $failed ? self::FAILURE : self::SUCCESS;
            }
            if (! $targets) {
                $this->line($this->rollback ? '切り戻せる旧版はありません。' : '更新可能な新版はありません。');

                return self::SUCCESS;
            }
            if (! $this->input->isInteractive()) {
                $this->error('切り替えには対話確認が必要です。');

                return self::FAILURE;
            }
            $to = $this->choice($this->rollback ? '切り戻し先' : '更新先', ['キャンセル', ...$targets], 0);
            if ($to === 'キャンセル') {
                return self::SUCCESS;
            }

            return $manager->exclusive(fn () => $this->change($manager, $from, $to));
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }

    private function showReport(array $report): void
    {
        $this->info($report['version'].' 起動・共有パス・DB 接続 OK');
        if (isset($report['free_mb'])) {
            $this->line('配置先の空き容量: '.$report['free_mb'].' MB');
        }
        $this->line('未適用マイグレーション: '.count($report['pending']));
        foreach ($report['pending'] as $migration) {
            $this->line("  $migration");
        }
    }

    private function inspect(ReleaseManager $manager, string $name, array $source): array
    {
        $report = $manager->check($name, false, ! $this->rollback);
        $this->showReport($report);
        if ($report['database'] !== $source['database']) {
            throw new RuntimeException("$name の DB または APP_KEY が稼働版と一致しません。");
        }
        if ($this->rollback && $report['pending']) {
            throw new RuntimeException('旧版に未適用のマイグレーションがあります。切り戻しを中止します。');
        }

        return $report;
    }

    private function change(ReleaseManager $manager, string $from, string $to): int
    {
        if ($manager->current() !== $from) {
            throw new RuntimeException('稼働版が変更されました。再実行してください。');
        }
        try {
            $source = $manager->check($from);
        } catch (Throwable $error) {
            if (! $this->rollback) {
                throw $error;
            }
            $this->warn('稼働版を検査できません。共有設定で切り戻し先の DB と APP_KEY を照合します。');
            $source = ['database' => $manager->sharedDatabaseFingerprint()];
        }
        $target = $this->inspect($manager, $to, $source);
        $this->warn('共有 DB・公開ファイルは切り戻しでも復元されません。');
        if (! $this->confirm('バックアップと新旧両版の互換性を確認しましたか？')) {
            return self::SUCCESS;
        }
        if ($target['pending'] && ! $this->confirm('表示されたマイグレーションを共有 DB に適用しますか？')) {
            return self::SUCCESS;
        }
        if (! $this->confirm("$from から $to に切り替えますか？")) {
            return self::SUCCESS;
        }
        $dir = $manager->directory($to);
        if (! $this->rollback && isset($target['bundle'])) {
            $manager->run($dir, ['kaikon-app:probe', '--publish='.$target['bundle']]);
            $this->info('公開ファイルの展開と照合が完了しました。');
        }
        $manager->run($dir, ['config:cache']);
        if ($manager->current() !== $from || $this->inspect($manager, $to, $source)['pending'] !== $target['pending']) {
            throw new RuntimeException('事前検査から状態が変わりました。再確認してください。');
        }
        if ($target['pending']) {
            $this->warn('以降の失敗時は DB の適用状況を確認してください。');
            $manager->run($dir, ['migrate', '--force']);
            if ($this->inspect($manager, $to, $source)['pending']) {
                throw new RuntimeException('未適用のマイグレーションが残っています。');
            }
        }
        $manager->switchTo($from, $to, $source['database']);
        $this->info("切り替え完了: $from → $to");
        try {
            $manager->run($dir, ['queue:restart']);
            $this->line('キューワーカーに再起動を通知しました。常駐プロセスの再起動を確認してください。');
        } catch (Throwable $error) {
            $this->warn("稼働版は $to です。queue:restart に失敗しました。手動で再起動してください。");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
