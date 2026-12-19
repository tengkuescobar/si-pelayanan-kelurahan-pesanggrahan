<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if (! $app->environment('testing') || $app['config']['database.default'] !== 'sqlite'
            || $app['config']['database.connections.sqlite.database'] !== ':memory:'
            || ! empty($app['config']['database.connections.sqlite.url'])) {
            throw new \RuntimeException('Pengujian hanya di SQLite :memory:. Pastikan config tidak di-cache.');
        }

        return $app;
    }
}
