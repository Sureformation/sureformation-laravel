<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Events;

/**
 * A verified Sure Formation webhook event. $payload is the full decoded event:
 * {id: "evt_...", type, environment, created_at, data}. data is the resource the event is about
 * (a formation, filing, company...), by event type.
 */
abstract class SureformationWebhookEvent
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $type,
        public readonly string $id,
        public readonly array $payload,
        public readonly bool $livemode,
    ) {}

    /**
     * The resource the event is about (the event's "data").
     *
     * @return array<string, mixed>
     */
    public function object(): array
    {
        $object = $this->payload['data'] ?? [];

        return is_array($object) ? $object : [];
    }

    /** The part of the type after the family, for example "delivered" for delivery.delivered. */
    public function action(): string
    {
        $dot = strpos($this->type, '.');

        return $dot === false ? $this->type : substr($this->type, $dot + 1);
    }
}
