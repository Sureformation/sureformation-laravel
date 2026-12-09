<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Events;

/**
 * Fired for payment.* events (failed). The payment.reason says why: insufficient_balance, no_card, card_declined or card_authentication_required.
 */
class PaymentWebhook extends SureformationWebhookEvent {}
