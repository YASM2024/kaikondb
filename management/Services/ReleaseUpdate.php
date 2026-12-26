<?php

namespace Management\Services;

use RuntimeException;
use Throwable;

final class ReleaseUpdate
{
    public function __construct(private ReleaseManager $manager) {}

    public function inspect(string $name, array $source, bool $rollback = false, ?callable $showReport = null): array
    {
        $report = $this->manager->check($name, false, ! $rollback);
        if ($showReport !== null) {
            $showReport($report);
        }
        if ($report['database'] !== $source['database']) {
            throw new RuntimeException("$name の DB または APP_KEY が稼働版と一致しません。");
        }
        if ($rollback && $report['pending']) {
            throw new RuntimeException('旧版に未適用のマイグレーションがあります。切り戻しを中止します。');
        }

        return $report;
    }

    // The caller holds release.lock from the final inspection through the switch.
    public function execute(
        string $from, string $to, array $source, array $target, bool $rollback, callable $stage, ?callable $showReport = null
    ): bool {
        $manager = $this->manager;
        $dir = $manager->directory($to);
        if (! $rollback && isset($target['bundle'])) {
            $stage('publish');
            $manager->run($dir, ['kaikon-app:probe', '--publish='.$target['bundle']]);
            $stage('published');
        }
        $stage('cache');
        $manager->run($dir, ['config:cache']);
        $fresh = $this->inspect($to, $source, $rollback, $showReport);
        if ($manager->current() !== $from || $fresh['pending'] !== $target['pending']
            || ($fresh['bundle'] ?? null) !== ($target['bundle'] ?? null)) {
            throw new RuntimeException('事前検査から状態が変わりました。再確認してください。');
        }
        if ($target['pending']) {
            $stage('migrate');
            $manager->run($dir, ['migrate', '--force']);
            if ($this->inspect($to, $source, $rollback, $showReport)['pending']) {
                throw new RuntimeException('未適用のマイグレーションが残っています。');
            }
        }
        $stage('switch');
        $manager->switchTo($from, $to, $source['database']);
        $stage('switched');
        try {
            $manager->run($dir, ['queue:restart']);
        } catch (Throwable) {
            return false;
        }

        return true;
    }
}
