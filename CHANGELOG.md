# Changelog

All notable changes to this project will be documented in this file.

This project follows Keep a Changelog and Semantic Versioning.

## [3.18.0] - 2026-12-08

### Added
- **Credential-on-file network identifiers**: `ExpandedGatewayReference::$network_transaction_link_id` keeps the Mastercard link id returned in `expanded.gateway.reference` when the request sends `X-Expand-Response-Nodes: gateway.reference`.
- **Credential-on-file subscription fields**: `TransactionData` now keeps `subscription_id`, `subscription_sequence` (`SubscriptionSequence`), `invoice_period` (`InvoicePeriod`), and `billing_date`.
- **Point of interaction location**: `PointOfInteraction::$location` (`Location`, with `state_id` and `source`) keeps the optional state or province returned for tax classification. Requests already pass `point_of_interaction.location` through unchanged.
- **Examples**: customer-initiated, recurring, and unscheduled credential-on-file payments in `examples/Payment/`.
- **Release check**: a unit test keeps the CHANGELOG release, `MercadoPagoConfig::$CURRENT_VERSION`, `composer.json`, the Packagist badge, and the README install command in sync.

### Fixed
- `RequestOptions::setCustomHeaders()` now accepts `name => value` pairs as documented, in addition to `"Name: value"` lines. Previously a map was sent as malformed header lines (only the value) and a mapped `X-Idempotency-Key` raised a `TypeError`. Name => value entries containing line breaks are rejected with `InvalidArgumentException`.

### Removed
- `ExpandedGatewayReference::$network_data`: the Payments API never returns `network_data` inside `expanded.gateway.reference`, so this property was always `null`. Breaking only for code that reads this property; there is no runtime value change. Read `network_transaction_id` and `network_transaction_link_id` instead. `point_of_interaction.transaction_data.network_data` (request) and `forward_data` are unchanged.

## [3.17.0] - 2026-12-01

### Added
- **Point integration tests**: add `OrderClient::simulateStatus()` for the Orders events endpoint, including per-request options and encoded order IDs.
- **Orders response fields**: preserve Split 1:N receivers, split rules, Point/QR/location configuration, cash-out transactions, payment confirmation and authorization data, tips, taxes, card metadata, installment amounts, and address country.

### Fixed
- Allow `MPResponse::getContent()` to return `null` for empty responses such as HTTP 204.
- Clarify required Split 1:N fields and product-specific Orders refund payloads.

## [3.16.1] - 2026-11-13

### Fixed
- Include API error details in exception messages when available.

## [3.16.0] - 2026-08-27

### Added
- **Credential-on-file and automatic payments**: support nested `network_data`, expanded gateway network data, and `automatic_payments.subscription`.

## [3.15.0] - 2026-08-25

### Added
- **COF network data support**: new fields on `NetworkData` and `PointOfInteraction` payment resources

## [3.14.0] - 2026-08-11

### Added
- **Automatic Payments example**: two-step recurring flow ([#639](https://github.com/mercadopago/sdk-php/pull/639))
- **Order typed Request classes** with dual acceptance in `create()` ([#639](https://github.com/mercadopago/sdk-php/pull/639))
- **Order request layer**: reuse `Common\Address`, `Identification`, `Phone` ([#639](https://github.com/mercadopago/sdk-php/pull/639))
- **Pagination**: support `data` key (Orders v2) and string paging totals in `MPAutoPaginationGenerator` ([#639](https://github.com/mercadopago/sdk-php/pull/639))

### Fixed
- **Stored credential**: rename `prev_transaction_ref` to `previous_transaction_reference` ([#639](https://github.com/mercadopago/sdk-php/pull/639))

### CI
- Add CD workflow ([#651](https://github.com/mercadopago/sdk-php/pull/651))
- Standardize CI workflow ([#651](https://github.com/mercadopago/sdk-php/pull/651))
- Add mock-based unit test coverage ([#651](https://github.com/mercadopago/sdk-php/pull/651))

### Dependencies
- Fix CVE-2026-67434: upgrade `squizlabs/php_codesniffer` to `4.0.4` ([#651](https://github.com/mercadopago/sdk-php/pull/651))

## [3.13.0] - 2026-08-04

### Added

- **SDK ergonomics**: typed exceptions, configurable retry, and auto-pagination ([#646](https://github.com/mercadopago/sdk-php/pull/646))
  - `MPApiException` now has 12 specific subtypes per HTTP status code
  - `MPRequestOptions` gains optional `maxRetries`, `retryOn`, `initialDelayMs`, `maxDelayMs` and `onRetry` callback
  - New auto-pagination support on search endpoints
- **Missing API methods** — `DisbursementRefundClient::list()`, `AdvancedPaymentClient::update()`, `CustomerCard::update()`, `PaymentClient::update()` ([#645](https://github.com/mercadopago/sdk-php/pull/645))
- **CREDENTIAL_ON_FILE messaging fields** on `Payment` types ([#642](https://github.com/mercadopago/sdk-php/pull/642)): `firstTransaction`, `storage`, `transactionInitiator`, `reference`

### Fixed

- Webhook `toleranceSeconds` unit mismatch — `ts` header value compared in seconds against a millisecond clock ([#647](https://github.com/mercadopago/sdk-php/pull/647))
- `constantTimeEquals` `RangeError` on multibyte v1 hash ([#647](https://github.com/mercadopago/sdk-php/pull/647))

### CI

- Hotfix: pin GitHub Actions to SHA for supply chain security ([#638](https://github.com/mercadopago/sdk-php/pull/638))

### Dependencies

- Bump `symfony/console` ([#643](https://github.com/mercadopago/sdk-php/pull/643))
- Bump `friendsofphp/php-cs-fixer` ([#644](https://github.com/mercadopago/sdk-php/pull/644), [#640](https://github.com/mercadopago/sdk-php/pull/640))
- Bump `actions/checkout` to `v7.0.1` ([#641](https://github.com/mercadopago/sdk-php/pull/641))

## [3.12.0] - 2026-06-27

### Changed

- Order CheckokutPRO capability

## [3.11.0] - 2026-05-27

### Added

- **AdvancedPayment**: marketplace split-payment management — Create, Get, Search, Update, Capture, Cancel, UpdateReleaseDate (`POST/GET/PUT /v1/advanced_payments`).
- **DisbursementRefund**: refund management for split-payment disbursements — ListAll, CreateAll, Create (`GET/POST /v1/advanced_payments/{id}/refunds`, `POST /v1/advanced_payments/{id}/disbursements/{id}/refunds`).
- **Chargeback**: read-only access to payment dispute records — Get, Search (`GET /v1/chargebacks`).

## [3.7.1] - 2025-10-30

### Added

-

### Changed

- Bump the SDK version to `3.7.1` in `MercadoPagoConfig::$CURRENT_VERSION`

### Fixed

- Fix `addresses` and `cards` mapping in `Customer` resource

### Deprecated

-

### Security

## [3.6.0] - 2025-09-01

### Added

- Atualizações de documentação para instruções de instalação

### Changed

- Bump the SDK version to `3.6.0` in `MercadoPagoConfig::$CURRENT_VERSION`

### Fixed

-

### Deprecated

-

### Removed

-

### Security

-

## [3.5.1] - 2025-08-28

### Added

- Add and update fields and tests

### Changed

- Add and fix tests in `OrderClientUnitTest`
- Updates `.gitignore` to ignore `.idea`

### Fixed

-

### Deprecated

-

### Security

-

<!-- When releasing, duplicate the block below replacing X.Y.Z and date -->
<!-- Example: ## [3.6.0] - 2025-08-27 -->
