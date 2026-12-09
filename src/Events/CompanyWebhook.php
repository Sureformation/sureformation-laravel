<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Events;

/**
 * Fired for company.* events (status_changed, confirmation_statement_due, accounts_due, claim_verified, claim_rejected).
 */
class CompanyWebhook extends SureformationWebhookEvent {}
