<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Tests;

use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Sureformation\Laravel\Facades\Sureformation;
use Sureformation\Laravel\SureformationServiceProvider;
use Sureformation\SureformationClient;

class ProviderTest extends TestCase
{
    public function test_the_client_is_a_singleton_under_both_names(): void
    {
        $client = $this->app->make(SureformationClient::class);

        $this->assertInstanceOf(SureformationClient::class, $client);
        $this->assertSame($client, $this->app->make('sureformation'));
        $this->assertSame($client, $this->app->make(SureformationClient::class));
        $this->assertSame('test', $client->environment());
    }

    public function test_the_facade_resolves_resources_and_methods(): void
    {
        $client = $this->app->make(SureformationClient::class);

        $this->assertSame($client->formations, Sureformation::formations());
        $this->assertSame($client->nameCheck, Sureformation::nameCheck());
        $this->assertSame('test', Sureformation::environment());
        $this->assertTrue(Sureformation::isTest());
    }

    public function test_the_config_is_merged_with_defaults(): void
    {
        $this->assertSame('sureformation/webhook', config('sureformation.webhook.path'));
        $this->assertTrue(config('sureformation.webhook.enabled'));
        $this->assertSame(300, config('sureformation.webhook.tolerance'));
        $this->assertNull(config('sureformation.base_url'));
    }

    public function test_a_missing_key_gives_a_helpful_error(): void
    {
        config(['sureformation.api_key' => null]);
        $this->app->forgetInstance(SureformationClient::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SUREFORMATION_API_KEY');

        $this->app->make(SureformationClient::class);
    }

    public function test_the_config_is_publishable_with_its_tag(): void
    {
        $this->assertNotEmpty(ServiceProvider::pathsToPublish(SureformationServiceProvider::class, 'sureformation-config'));
    }

    public function test_the_webhook_route_is_registered(): void
    {
        $this->assertSame('/sureformation/webhook', route('sureformation.webhook', [], false));
    }
}
