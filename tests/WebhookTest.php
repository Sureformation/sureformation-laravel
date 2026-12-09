<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Tests;

use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Sureformation\Laravel\Events\CompanyWebhook;
use Sureformation\Laravel\Events\FilingWebhook;
use Sureformation\Laravel\Events\FormationWebhook;
use Sureformation\Laravel\Events\PaymentWebhook;
use Sureformation\Laravel\Events\WebhookReceived;
use Sureformation\Laravel\Facades\Sureformation;
use Sureformation\Webhook;

class WebhookTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function event(string $type = 'formation.incorporated', string $id = 'evt_1', string $environment = 'test'): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'environment' => $environment,
            'created_at' => '2026-12-09T10:00:00Z',
            'data' => ['id' => 'frm_1', 'object' => 'formation'],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(array $payload, ?string $header = null, ?int $timestamp = null): TestResponse
    {
        $body = (string) json_encode($payload);

        return $this->call('POST', '/sureformation/webhook', [], [], [], [
            'HTTP_SUREFORMATION_SIGNATURE' => $header ?? Webhook::header($body, self::WEBHOOK_SECRET, $timestamp),
            'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    public function test_a_valid_signature_dispatches_the_generic_and_typed_events(): void
    {
        Event::fake([WebhookReceived::class, FormationWebhook::class, FilingWebhook::class]);

        $this->send($this->event())->assertOk()->assertJson(['received' => true]);

        Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $e) => $e->type === 'formation.incorporated'
            && $e->id === 'evt_1' && $e->livemode === false && $e->payload['data']['id'] === 'frm_1');
        Event::assertDispatched(FormationWebhook::class, fn (FormationWebhook $e) => $e->action() === 'incorporated' && $e->object()['id'] === 'frm_1');
        Event::assertNotDispatched(FilingWebhook::class);
    }

    public function test_the_livemode_flag_follows_the_environment(): void
    {
        Event::fake([WebhookReceived::class]);

        $this->send($this->event(environment: 'live'))->assertOk();

        Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $e) => $e->livemode === true);
    }

    public function test_a_bad_signature_returns_400_and_dispatches_nothing(): void
    {
        Event::fake([WebhookReceived::class]);

        $this->send($this->event(), 't='.time().',v1=deadbeef')->assertStatus(400);
        $this->send($this->event(), '')->assertStatus(400);

        Event::assertNotDispatched(WebhookReceived::class);
    }

    public function test_a_stale_timestamp_returns_400(): void
    {
        Event::fake([WebhookReceived::class]);

        $this->send($this->event(), null, time() - 301)->assertStatus(400);

        Event::assertNotDispatched(WebhookReceived::class);
    }

    public function test_a_duplicate_event_id_is_not_dispatched_twice(): void
    {
        Event::fake([WebhookReceived::class]);

        $this->send($this->event(id: 'evt_dup'))->assertOk();
        $this->send($this->event(id: 'evt_dup'))->assertOk()->assertJson(['duplicate' => true]);
        $this->send($this->event(id: 'evt_other'))->assertOk();

        Event::assertDispatchedTimes(WebhookReceived::class, 2);
    }

    public function test_a_failing_listener_does_not_burn_the_event_id(): void
    {
        $attempts = 0;
        Sureformation::webhookHandler('formation.incorporated', function () use (&$attempts): void {
            if (++$attempts === 1) {
                throw new RuntimeException('boom');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->send($this->event(id: 'evt_retry'));
            $this->fail('Expected the listener exception.');
        } catch (RuntimeException) {
        }

        $this->send($this->event(id: 'evt_retry'))->assertOk();
        $this->assertSame(2, $attempts);
    }

    public function test_the_webhook_handler_helper_supports_wildcards(): void
    {
        $seen = [];
        Sureformation::webhookHandler('formation.*', function (WebhookReceived $e) use (&$seen): void {
            $seen[] = $e->type;
        });

        $this->send($this->event('formation.approved', 'evt_a'))->assertOk();
        $this->send($this->event('filing.updated', 'evt_b'))->assertOk();

        $this->assertSame(['formation.approved'], $seen);
    }

    public function test_families_map_to_typed_events(): void
    {
        Event::fake([WebhookReceived::class, PaymentWebhook::class, CompanyWebhook::class, FilingWebhook::class, FormationWebhook::class]);

        $this->send($this->event('formation.signatures_required', 'evt_s'))->assertOk();
        $this->send($this->event('company.claim_verified', 'evt_cv'))->assertOk();
        $this->send($this->event('payment.failed', 'evt_p'))->assertOk();
        $this->send($this->event('company.confirmation_statement_due', 'evt_c'))->assertOk();
        $this->send($this->event('balance.low', 'evt_b'))->assertOk();
        $this->send($this->event('something.new', 'evt_t'))->assertOk();

        Event::assertDispatchedTimes(PaymentWebhook::class, 1);
        Event::assertDispatchedTimes(CompanyWebhook::class, 2);
        Event::assertDispatchedTimes(FormationWebhook::class, 1);
        Event::assertNotDispatched(FilingWebhook::class);
        Event::assertDispatchedTimes(WebhookReceived::class, 6);
    }

    public function test_any_configured_secret_is_accepted_and_an_unknown_one_is_not(): void
    {
        config(['sureformation.webhook.secrets' => ['whsec_second_secret']]);
        Event::fake([WebhookReceived::class]);

        $body = (string) json_encode($this->event('company.status_changed', 'evt_c'));
        $server = fn (string $secret) => ['HTTP_SUREFORMATION_SIGNATURE' => Webhook::header($body, $secret), 'CONTENT_TYPE' => 'application/json'];

        $this->call('POST', '/sureformation/webhook', [], [], [], $server('whsec_second_secret'), $body)->assertOk();
        $this->call('POST', '/sureformation/webhook', [], [], [], $server(self::WEBHOOK_SECRET), $body)->assertOk();
        $this->call('POST', '/sureformation/webhook', [], [], [], $server('whsec_someone_else'), $body)->assertStatus(400);
    }

    public function test_the_test_command_dispatches_in_process(): void
    {
        Event::fake([WebhookReceived::class, FormationWebhook::class]);

        $this->artisan('sureformation:webhook:test', ['type' => 'formation.incorporated'])->assertSuccessful();

        Event::assertDispatched(FormationWebhook::class);
    }
}
