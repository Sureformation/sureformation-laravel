<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Events;

/**
 * Fired for every verified, non-duplicate webhook event, whatever its type.
 */
class WebhookReceived extends SureformationWebhookEvent {}
