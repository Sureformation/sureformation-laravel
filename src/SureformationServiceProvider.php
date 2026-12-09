<?php

declare(strict_types=1);

namespace Sureformation\Laravel;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Sureformation\Laravel\Console\PingCommand;
use Sureformation\Laravel\Console\WebhookTestCommand;
use Sureformation\Laravel\Http\Controllers\WebhookController;
use Sureformation\Laravel\Http\Middleware\VerifySureformationSignature;
use Sureformation\SureformationClient;

class SureformationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sureformation.php', 'sureformation');

        $this->app->singleton(SureformationClient::class, function ($app): SureformationClient {
            $config = $app['config']->get('sureformation', []);
            $key = (string) ($config['api_key'] ?? '');

            if ($key === '') {
                throw new InvalidArgumentException('No Sure Formation API key. Set SUREFORMATION_API_KEY (sf_test_... or sf_live_...) in your .env file.');
            }

            $options = array_filter([
                'base_url' => $config['base_url'] ?? null,
                'timeout' => isset($config['timeout']) ? (float) $config['timeout'] : null,
                'max_retries' => isset($config['max_retries']) ? (int) $config['max_retries'] : null,
            ], static fn ($value) => $value !== null && $value !== '');

            return new SureformationClient($key, $options);
        });

        $this->app->alias(SureformationClient::class, 'sureformation');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/sureformation.php' => config_path('sureformation.php')], 'sureformation-config');
            $this->commands([PingCommand::class, WebhookTestCommand::class]);
        }

        if ($this->app['config']->get('sureformation.webhook.enabled', true) && ! $this->app->routesAreCached()) {
            Route::post((string) $this->app['config']->get('sureformation.webhook.path', 'sureformation/webhook'), WebhookController::class)
                ->middleware([...(array) $this->app['config']->get('sureformation.webhook.middleware', []), VerifySureformationSignature::class])
                ->name('sureformation.webhook');
        }
    }

    /**
     * @return list<string>
     */
    public function provides(): array
    {
        return [SureformationClient::class, 'sureformation'];
    }
}
