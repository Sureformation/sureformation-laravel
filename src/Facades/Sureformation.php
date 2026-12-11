<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Facades;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Str;
use Sureformation\Laravel\Events\WebhookReceived;
use Sureformation\Laravel\Testing\SureformationFake;
use Sureformation\SureformationClient;

/**
 * Facade for the Sure Formation SDK client. Resource accessors are called like methods:
 *
 *   Sureformation::formations()->create([...]);
 *   Sureformation::companies()->retrieve('com_...');
 *
 * @method static \Sureformation\Service\PartnerService partner()
 * @method static \Sureformation\Service\FormationService formations()
 * @method static \Sureformation\Service\CompanyService companies()
 * @method static \Sureformation\Service\FilingService filings()
 * @method static \Sureformation\Service\ServiceRequestService serviceRequests()
 * @method static \Sureformation\Service\DocumentService documents()
 * @method static \Sureformation\Service\ProductService products()
 * @method static \Sureformation\Service\OfficeAddressService officeAddresses()
 * @method static \Sureformation\Service\NameCheckService nameCheck()
 * @method static \Sureformation\Service\BalanceService balance()
 * @method static \Sureformation\Service\CustomerService customers()
 * @method static \Sureformation\Service\WebhookEndpointService webhookEndpoints()
 * @method static \Sureformation\Service\EventService events()
 * @method static \Sureformation\Service\SandboxService sandbox()
 * @method static string environment()
 * @method static bool isTest()
 * @method static array{status: int, body: array<string, mixed>|string, headers: array<string, list<string>>} request(string $method, string $path, ?array $query = null, ?array $body = null, array $options = [])
 *
 * @see SureformationClient
 */
class Sureformation extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SureformationClient::class;
    }

    /**
     * Replace the client with one that never touches the network.
     *
     * @param  list<mixed>  $responses  Queued in order. An array becomes a 200 response with that array as "data".
     *                                  A Guzzle response is used as is (see SureformationFake::response()), a Throwable is thrown.
     */
    public static function fake(array $responses = []): SureformationFake
    {
        $fake = new SureformationFake($responses);
        static::swap($fake->client());

        return $fake;
    }

    /**
     * Run a callback for webhook events of one type. A wildcard works: 'formation.*'.
     *
     * @param  callable(WebhookReceived): mixed  $handler
     */
    public static function webhookHandler(string $type, callable $handler): void
    {
        Event::listen(WebhookReceived::class, static function (WebhookReceived $event) use ($type, $handler): void {
            if (Str::is($type, $event->type)) {
                $handler($event);
            }
        });
    }

    /**
     * The SDK exposes resources as properties, so a call without arguments reads the property.
     *
     * @param  string  $method
     * @param  array<int, mixed>  $args
     */
    public static function __callStatic($method, $args): mixed
    {
        $client = static::getFacadeRoot();

        if ($args === [] && is_object($client) && property_exists($client, $method)) {
            return $client->{$method};
        }

        return parent::__callStatic($method, $args);
    }
}
