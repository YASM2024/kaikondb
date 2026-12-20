<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Validate the resolved configuration before RefreshDatabase or any fixture runs.
        $config = $app['config'];
        $name = $config->get('database.default');
        $connection = $config->get("database.connections.$name");
        if (! $app->environment('testing')
            || ($connection['driver'] ?? null) !== 'sqlite'
            || ($connection['database'] ?? null) !== ':memory:'
            || ! empty($connection['url'])) {
            throw new \RuntimeException('テスト用のメモリDBが設定されていません。phpunit.xml を確認してください。');
        }

        return $app;
    }
}
