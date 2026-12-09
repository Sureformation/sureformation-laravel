<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Events;

/**
 * Fired for formation.* events (submitted, changes_requested, approved, filed, incorporated, rejected, cancelled, documents_ready, signatures_required, signatures_completed).
 */
class FormationWebhook extends SureformationWebhookEvent {}
