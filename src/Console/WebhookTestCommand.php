<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Sureformation\Laravel\Webhooks\WebhookDispatcher;
use Sureformation\Webhook;

class WebhookTestCommand extends Command
{
    protected $signature = 'sureformation:webhook:test
        {type : The event type, for example formation.incorporated}
        {--post : Send a signed request to your own webhook route instead of dispatching in-process}
        {--url= : Post to this URL instead of the route (implies --post)}
        {--live : Mark the sample event as live instead of test}';

    protected $description = 'Send a sample Sureformation webhook event to your app, for development';

    public function handle(WebhookDispatcher $dispatcher): int
    {
        $type = (string) $this->argument('type');
        $payload = $this->samplePayload($type, (bool) $this->option('live'));

        if (! $this->option('post') && ! $this->option('url')) {
            $fired = $dispatcher->dispatch($payload);
            $this->components->info('Dispatched '.$type.' in-process (no signature check, no de-duplication).');
            foreach ($fired as $event) {
                $this->components->twoColumnDetail($event::class, $event->id);
            }

            return self::SUCCESS;
        }

        $secret = (string) config('sureformation.webhook.secret', '');
        if ($secret === '') {
            $this->components->error('Set SUREFORMATION_WEBHOOK_SECRET so the sample can be signed.');

            return self::FAILURE;
        }

        $url = (string) ($this->option('url') ?: route('sureformation.webhook'));
        $body = (string) json_encode($payload, JSON_UNESCAPED_SLASHES);

        $response = Http::withBody($body, 'application/json')
            ->withHeaders([Webhook::SIGNATURE_HEADER => Webhook::header($body, $secret)])
            ->post($url);

        $this->components->twoColumnDetail('POST '.$url, (string) $response->status());

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array<string, mixed>
     */
    private function samplePayload(string $type, bool $live): array
    {
        $family = strstr($type, '.', true) ?: $type;

        return [
            'id' => 'evt_'.Str::lower(str_replace('-', '', (string) Str::uuid())),
            'type' => $type,
            'environment' => $live ? 'live' : 'test',
            'created_at' => now()->toIso8601String(),
            'data' => [
                'id' => $family.'_sample'.Str::lower(Str::random(8)),
                'object' => $family,
                'status' => Str::after($type, '.'),
            ],
        ];
    }
}
