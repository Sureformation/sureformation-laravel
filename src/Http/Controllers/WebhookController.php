<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Sureformation\Laravel\Webhooks\WebhookDispatcher;
use Throwable;

/**
 * Receives verified webhooks (see VerifySureformationSignature), skips an event id already seen in the last 24 hours,
 * and fires the Laravel events. Listeners run inside the request, so queue slow work to answer within seconds.
 */
class WebhookController
{
    public function __invoke(Request $request, WebhookDispatcher $dispatcher): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = (array) $request->attributes->get('sureformation.event', []);
        $id = (string) ($payload['id'] ?? '');

        $cache = Cache::store(config('sureformation.webhook.cache_store'));
        $key = 'sureformation:webhook:'.$id;

        if ($id !== '' && ! $cache->add($key, true, now()->addMinutes((int) config('sureformation.webhook.dedupe_ttl', 1440)))) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        if (config('sureformation.webhook.log')) {
            Log::info('Sureformation webhook received', ['id' => $id, 'type' => $payload['type'] ?? null]);
        }

        try {
            $dispatcher->dispatch($payload);
        } catch (Throwable $e) {
            // Forget the id so the next delivery attempt runs the listeners again.
            if ($id !== '') {
                $cache->forget($key);
            }

            throw $e;
        }

        return response()->json(['received' => true]);
    }
}
