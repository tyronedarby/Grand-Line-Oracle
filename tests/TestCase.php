<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use LogicException;

abstract class TestCase extends LaravelTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        if ($app->configurationIsCached() || ! $app->environment('testing')) {
            throw new LogicException('Clear cached configuration and use the testing environment before refreshing the database.');
        }

        return $app;
    }
}
