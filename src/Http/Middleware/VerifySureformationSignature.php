<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Sureformation\Exception\SignatureVerificationException;
use Sureformation\Webhook;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks the Sureformation-Signature header against the raw body with the SDK, and answers 400 when it matches none of
 * the configured secrets (webhook.secret and webhook.secrets).
 * On success the decoded event is on the request as the "sureformation.event" attribute.
 */
class VerifySureformationSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $event = null;
        $failure = null;

        foreach (self::secrets() as $secret) {
            try {
                $event = Webhook::constructEvent(
                    $request->getContent(),
                    (string) $request->header(Webhook::SIGNATURE_HEADER, ''),
                    $secret,
                    (int) config('sureformation.webhook.tolerance', Webhook::DEFAULT_TOLERANCE),
                );

                break;
            } catch (SignatureVerificationException $e) {
                $failure = $e;
            }
        }

        if ($event === null) {
            Log::warning('Sureformation webhook rejected: '.($failure?->getMessage() ?? 'No webhook signing secret is configured.'));

            return response()->json(['error' => 'invalid_signature'], 400);
        }

        $request->attributes->set('sureformation.event', $event->toArray());

        return $next($request);
    }

    /**
     * Every secret this app accepts: webhook.secret plus the webhook.secrets list. The signature is checked against each in turn.
     *
     * @return list<string>
     */
    private static function secrets(): array
    {
        $secrets = array_merge(
            [(string) config('sureformation.webhook.secret', '')],
            array_map('strval', (array) config('sureformation.webhook.secrets', [])),
        );

        return array_values(array_unique(array_filter(array_map('trim', $secrets), static fn (string $secret) => $secret !== '')));
    }
}
