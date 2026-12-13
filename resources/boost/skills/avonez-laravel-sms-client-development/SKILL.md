---
name: avonez-laravel-sms-client-development
description: >
  Configure and apply the Avonez Laravel Sms Client package in Laravel applications.
license: MIT
metadata:
  author: AvonezTech
---

# Avonez Laravel Sms Client

Use this skill when a Laravel application needs to integrate the Avonez Laravel Sms Client package.

## Primary Goal

- apply the `avonez-tech/avonez-laravel-sms-client` package's public API in the smallest correct way

## Workflow

### 1. Inspect the Laravel app context

- confirm the app is a Laravel project
- inspect the target code paths where the package should be applied

### 2. Configure and use the client

- Publish the required configuration with `php artisan vendor:publish --tag=avonez-laravel-sms-client-config`.
- Set `AVONEZ_SMS_URL` to the API base URL without `/api/v1`, and `AVONEZ_SMS_TOKEN` to the service bearer token.
- Add every feature slug used by availability, usage, or Blade checks to the published `config/avonez-laravel-sms-client.php` `features` map with value `true`. Missing and `false` slugs throw `InvalidArgumentException` before a request is sent.
- Inject `AvonezSmsClient\AvonezSmsClient\AvonezSmsClient` or use `AvonezSmsClient\AvonezSmsClient\Facades\AvonezSmsClient`.
- Use explicit subscriber type and Avonez ID. Use `available($type, $id, $slug, $units)` for a boolean, `availability()` for the envelope, and `consume()` or `release()` with decimal-string units and an optional caller-provided idempotency key.
- Treat a limit of `0` on a limit-type feature as unlimited. Availability and usage decisions remain with the API; do not infer availability solely from the limit.
- Check toggle features (boolean on/off features) using `isToggleEnabled($type, $id, $slug)` for a boolean or `toggleEnabled($type, $id, $slug)` for the full envelope. Toggle features are not included in entitlements; use the grants endpoint.
- Use `@avonezFeature($type, $id, $slug, $units)` / `@else` / `@endavonezFeature` for presentation. Enforce and consume server-side as well.
- Use `service()`, `overview()`, `plans()`, `plan()`, `price()`, `features()`, `feature()`, `subscriptions()`, `usages()`, `subscriberSubscriptions()`, `status()`, `entitlements()`, `grants()`, `toggleEnabled()`, `isToggleEnabled()`, and `subscriberUsages()` for API reads. Paginated list methods accept a query array and return the full response envelope.

## Rules, References, and Templates

Read before executing:

- Consult the package README for signatures, setup, error behavior, and examples.

## Examples

- Check `AvonezSmsClient::available('user', $avonezId, 'messages', '1')`, then atomically consume with `AvonezSmsClient::consume('user', $avonezId, 'messages', '1', $idempotencyKey)`.
- Fake the remote API in tests with Laravel's `Http::fake()`.

## Anti-patterns

- Do not infer the Avonez subscriber ID from an application model without an explicit mapping.
- Do not treat an availability check as a reservation or rely on Blade as authorization.
- Do not silently convert API errors to denied access, reuse a key for different mutations, or assume automatic retries or caching.
- This API manages subscriptions and entitlements; it does not send SMS.
