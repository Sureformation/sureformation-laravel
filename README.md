# sureformation/sureformation-laravel

[![Packagist](https://img.shields.io/packagist/v/sureformation/sureformation-laravel.svg)](https://packagist.org/packages/sureformation/sureformation-laravel) [![CI](https://github.com/Sureformation/sureformation-laravel/actions/workflows/tests.yml/badge.svg)](https://github.com/Sureformation/sureformation-laravel/actions/workflows/tests.yml) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

The Laravel package for the Sure Formation Partner API, built on [`sureformation/sureformation-php`](https://github.com/Sureformation/sureformation-php). It gives you a facade, a webhook route that verifies the signature and fires Laravel events, Artisan commands, and `Sureformation::fake()` for tests.

- Laravel 12 or 13; PHP 8.2+.
- `sf_test_…` keys use the sandbox host, `sf_live_…` keys the live host.
- Retries with backoff (honouring `Retry-After`), an automatic `Idempotency-Key` on POSTs, one exception class per error type, cursor auto-pagination: all from the PHP SDK.

## Install

```bash
composer require sureformation/sureformation-laravel
php artisan vendor:publish --tag=sureformation-config   # optional
```

```dotenv
SUREFORMATION_API_KEY=sf_test_...
SUREFORMATION_WEBHOOK_SECRET=...
```

Check it works: `php artisan sureformation:ping`.

## Quickstart: a UK formation, end to end

```php
use Sureformation\Laravel\Facades\Sureformation;

$check = Sureformation::nameCheck()->check('uk', 'Acme Widgets Ltd');
// Optional, UK only: check the ending against the company type (private_shares, private_guarantee, plc, llp)
// $check = Sureformation::nameCheck()->check('uk', 'Acme Widgets Ltd', [], 'private_shares');

$formation = Sureformation::formations()->create([
    'market' => 'uk',
    'package' => 'basic',
    'company_name' => 'Acme Widgets Ltd',
    'external_reference' => (string) $order->id,
]);

Sureformation::formations()->updateRegisteredOffice($formation->id, [/* address */]);
Sureformation::formations()->addPerson($formation->id, [/* director */]);
Sureformation::formations()->updateDeclarations($formation->id, [/* declarations */]);

Sureformation::formations()->submit($formation->id, ['billing_method' => 'balance']);
```

Resources are `partner`, `formations`, `companies`, `filings`, `serviceRequests`, `documents`, `products`, `officeAddresses`, `nameCheck`, `balance`, `customers`, `webhookEndpoints`, `events` and `sandbox`; each is available as `Sureformation::formations()` or `app(SureformationClient::class)->formations`. See the [PHP SDK](https://github.com/Sureformation/sureformation-php) for every method.

## An Irish formation

```php
Sureformation::nameCheck()->check('ie', 'Acme Widgets Limited');
$formation = Sureformation::formations()->create(['market' => 'ie', 'package' => 'basic', 'company_name' => 'Acme Widgets Limited']);

$filing = Sureformation::companies()->createFiling($companyId, ['type' => 'B1', 'data' => [/* fields */]]);
Sureformation::filings()->submit($filing->id);
Sureformation::filings()->payLateFee($filing->id);   // after a filing.late_fee_due event
Sureformation::formations()->signatures($formation->id);   // Irish: who still has to sign (after formation.signatures_required)
Sureformation::formations()->uploadSignedSignaturePages($formation->id, $path);
```

## Webhook receiver

The package registers `POST /sureformation/webhook` (change it with `SUREFORMATION_WEBHOOK_PATH` or `webhook.path`). Create the endpoint once and store the secret it returns:

```php
$endpoint = Sureformation::webhookEndpoints()->create([
    'url' => route('sureformation.webhook'),
    'events' => ['formation.incorporated', 'filing.updated', 'payment.failed'],
]);
// $endpoint->secret  ->  SUREFORMATION_WEBHOOK_SECRET
```

The route checks `Sureformation-Signature` against the raw body (300 s tolerance, any matching `v1`, so secret rotation works), skips an event id seen in the last 24 hours, and fires `WebhookReceived` plus a typed event: `FormationWebhook`, `FilingWebhook`, `ServiceRequestWebhook`, `PaymentWebhook`, `BalanceWebhook` or `CompanyWebhook`.

```php
use Sureformation\Laravel\Events\FormationWebhook;

Event::listen(function (FormationWebhook $event) {
    if ($event->type === 'formation.incorporated') {
        Order::where('formation_id', $event->object()['id'])->update(['status' => 'incorporated']);
    }
});

// or by type, with wildcards
Sureformation::webhookHandler('payment.*', fn ($event) => Log::warning('payment problem', $event->object()));
```

Listeners run inside the request: queue slow work. Exclude the route from CSRF (it is a plain route in no middleware group, so nothing to do by default). Try it locally: `php artisan sureformation:webhook:test formation.incorporated` (in-process) or add `--post` to send a signed request to your route.

## Sandbox: simulate outcomes

```php
Sureformation::sandbox()->topUp('uk', 50000);
Sureformation::sandbox()->simulateFormation($formation->id, 'incorporated');
Sureformation::sandbox()->simulateFiling($filing->id, 'accepted');
```

## Testing

```php
$fake = Sureformation::fake([
    ['id' => 'frm_1', 'status' => 'draft'],
    SureformationFake::problem(409, 'formation_not_editable', 'This formation cannot be changed now.'),
]);

$this->post('/checkout')->assertRedirect();

$fake->assertSent(fn ($request) => $request->getMethod() === 'POST' && str_ends_with($request->getUri()->getPath(), '/formations'));
$fake->assertSentCount(1);
```

An array becomes a 200 with that array as `data`; a Guzzle response is used as is; a throwable is thrown. With an empty queue, calls get an empty `{"data": []}`.

## Config

See `config/sureformation.php`: `api_key`, `base_url`, `timeout`, `max_retries` and the `webhook` block (`secret`, `secrets`, `enabled`, `path`, `middleware`, `tolerance`, `log`, `dedupe_ttl`, `cache_store`).

MIT licensed. Docs: https://developers.sureformation.co.uk
