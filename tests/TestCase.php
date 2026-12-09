<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Sureformation\Laravel\Facades\Sureformation;
use Sureformation\Laravel\SureformationServiceProvider;

abstract class TestCase extends Orchestra
{
    protected const WEBHOOK_SECRET = 'whsec_test_secret';

    protected function getPackageProviders($app): array
    {
        return [SureformationServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Sureformation' => Sureformation::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('sureformation.api_key', 'sf_test_unit');
        $app['config']->set('sureformation.webhook.secret', self::WEBHOOK_SECRET);
        $app['config']->set('cache.default', 'array');
    }
}
