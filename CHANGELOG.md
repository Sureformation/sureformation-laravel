# Changelog

All notable changes to this package are documented here. The format follows Keep a Changelog; versions follow SemVer.

## 0.3.0 - 2026-12-11

- Requires `sureformation/sureformation-php` ^0.3: `Sureformation::officeAddresses()->all()` lists the UK office addresses supplied with our address products.

## 0.2.0 - 2026-12-11

- Requires `sureformation/sureformation-php` ^0.2: `Sureformation::balance()->retrieve($market)` and `->entries($market, $params)` now take the market (`uk` or `ie`), which the API requires.
- Docs: the name check example shows the new optional `company_type` argument from the PHP SDK.

## 0.1.1 - 2026-12-10

- Drop Laravel 11: it is out of security support and Composer blocks every 11.x release for open security advisories.

## 0.1.0 - 2026-12-09

- First release: service provider, `Sureformation` facade, webhook route with signature check and de-duplication, typed Laravel events per event family, `sureformation:ping` and `sureformation:webhook:test`, and `Sureformation::fake()`.
- Laravel 11, 12 and 13 (PHP 8.2+).
- The PHP SDK's Irish signature methods and `companies->uploadDocument()`; the new events `formation.signatures_required`, `formation.signatures_completed`, `filing.awaiting_signature`, `company.claim_verified` and `company.claim_rejected` arrive as `FormationWebhook`, `FilingWebhook` and `CompanyWebhook`.
