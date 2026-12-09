<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Events;

/**
 * Fired for filing.* events (updated, late_fee_due, awaiting_signature).
 */
class FilingWebhook extends SureformationWebhookEvent {}
