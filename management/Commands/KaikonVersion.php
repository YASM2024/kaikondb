<?php

namespace Management\Commands;

use Illuminate\Console\Command;
use Management\Services\ReleaseManager;
use RuntimeException;
use Throwable;

class KaikonVersion extends Command
{
    protected $signature = 'kaikon:version {--probe : 対象版の内部検査用 JSON}';

    protected $description = '稼働版と配置済みのリリースを表示';

    public function handle(ReleaseManager $manager): int
    {
        try {
            if ($this->option('probe')) {
                $this->line(json_encode($manager->check($manager->current()), JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }
            $active = $manager->current();
            $this->info("稼働版: $active");
            if (! in_array($active, $manager->versions(), true)) {
                $this->warn('current が指すリリースがありません。');
            }
            foreach ($manager->versions() as $name) {
                try {
                    $manager->directory($name);
                    $status = $name === $active ? '稼働中' : '配置済み';
                } catch (RuntimeException $error) {
                    $status = $error->getMessage();
                }
                $this->line("$name  $status");
            }

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
