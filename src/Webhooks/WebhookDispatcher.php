<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Webhooks;

use Illuminate\Contracts\Events\Dispatcher;
use Sureformation\Laravel\Events\BalanceWebhook;
use Sureformation\Laravel\Events\CompanyWebhook;
use Sureformation\Laravel\Events\FilingWebhook;
use Sureformation\Laravel\Events\FormationWebhook;
use Sureformation\Laravel\Events\PaymentWebhook;
use Sureformation\Laravel\Events\ServiceRequestWebhook;
use Sureformation\Laravel\Events\SureformationWebhookEvent;
use Sureformation\Laravel\Events\WebhookReceived;

/**
 * Turns a decoded Sureformation event into Laravel events: WebhookReceived always, then the typed event of its family.
 */
class WebhookDispatcher
{
    /**
     * Event type prefix to typed event class. A type with no family only fires WebhookReceived.
     */
    public const FAMILIES = [
        'formation' => FormationWebhook::class,
        'filing' => FilingWebhook::class,
        'service_request' => ServiceRequestWebhook::class,
        'payment' => PaymentWebhook::class,
        'balance' => BalanceWebhook::class,
        'company' => CompanyWebhook::class,
    ];

    public function __construct(private readonly Dispatcher $events) {}

    /**
     * @param  array<string, mixed>  $payload  The full decoded event.
     * @return list<SureformationWebhookEvent> The events that were fired.
     */
    public function dispatch(array $payload): array
    {
        $type = (string) ($payload['type'] ?? '');
        $id = (string) ($payload['id'] ?? '');
        $livemode = ($payload['environment'] ?? 'test') === 'live';

        $fired = [new WebhookReceived($type, $id, $payload, $livemode)];

        $family = self::FAMILIES[strstr($type, '.', true) ?: $type] ?? null;
        if ($family !== null) {
            $fired[] = new $family($type, $id, $payload, $livemode);
        }

        foreach ($fired as $event) {
            $this->events->dispatch($event);
        }

        return $fired;
    }
}
