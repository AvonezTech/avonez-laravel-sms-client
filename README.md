<div align="center">
    <h1>Avonez Laravel Sms Client</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/avonez-tech/avonez-laravel-sms-client"><img src="https://img.shields.io/packagist/v/avonez-tech/avonez-laravel-sms-client.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/avonez-tech/avonez-laravel-sms-client"><img src="https://img.shields.io/packagist/php-v/avonez-tech/avonez-laravel-sms-client.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/avonez-tech/avonez-laravel-sms-client"><img src="https://badge.laravel.cloud/badge/avonez-tech/avonez-laravel-sms-client?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/avonez-tech/avonez-laravel-sms-client/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/avonez-tech/avonez-laravel-sms-client/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/avonez-tech/avonez-laravel-sms-client"><img src="https://img.shields.io/packagist/dt/avonez-tech/avonez-laravel-sms-client.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Laravel client for the Avonez service-scoped subscription, entitlement, and usage API. This package does not send SMS messages.

## Installation

You can install the package via Composer:

```bash
composer require avonez-tech/avonez-laravel-sms-client
```

Publish the package configuration as part of setup:

```bash
php artisan vendor:publish --tag="avonez-laravel-sms-client-config"
```

List each feature slug your application uses with a `true` value in the published
`config/avonez-laravel-sms-client.php` file. A missing or `false` slug is disabled;
`availability()`, `available()`, `consume()`, `release()`, and `@avonezFeature`
throw `InvalidArgumentException` rather than calling the API for it.

```php
'features' => [
    'messages' => true,
    'seats' => true,
],
```

Set these environment variables in the consuming application:

```dotenv
AVONEZ_SMS_URL=https://your-avonez-service.example
AVONEZ_SMS_TOKEN=your-service-token
```

The URL is the API origin or base path, without `/api/v1`. The token identifies the service and its owning organization. No database migration is needed for API calls; the existing migrations, views, and assets are placeholders.

## Usage

Inject `AvonezSmsClient\AvonezSmsClient\AvonezSmsClient` or use the facade:

```php
use AvonezSmsClient\AvonezSmsClient\Facades\AvonezSmsClient;

$service = AvonezSmsClient::service();
$plans = AvonezSmsClient::plans(['page' => 2]);
$price = AvonezSmsClient::price('pro', 'USD', '10', 'count-pcs');

if (AvonezSmsClient::available('user', $avonezId, 'messages', '1')) {
    $result = AvonezSmsClient::consume('user', $avonezId, 'messages', '1', 'order-123');
}

// Check if a toggle feature is enabled for a subscriber (via grants endpoint)
if (AvonezSmsClient::isToggleEnabled('organization', $avonezId, 'premium-support')) {
    // Toggle feature is enabled
}

// Check if a toggle feature is enabled from entitlements list
if (AvonezSmsClient::isToggleEnabledFromEntitlements('organization', $avonezId, 'branch-transfers')) {
    // Toggle feature is enabled (present in entitlements with type: toggle)
}

// Check if a toggle feature is enabled from status endpoint
if (AvonezSmsClient::isToggleEnabledFromStatus('organization', $avonezId, 'branch-transfers')) {
    // Toggle feature is enabled (present in status plan features with type: toggle and quota: 1)
}

// Get full toggle feature details from grants endpoint
$toggle = AvonezSmsClient::toggleEnabled('organization', $avonezId, 'premium-support');
```

The subscriber type and ID must identify the exact subscriber in Avonez; the package does not infer them from the logged-in user. `available()` defaults to one unit and returns the API's boolean. It does not reserve units: use the atomic `consume()` operation to actually consume them. Use strings for units to preserve decimal precision (up to eight decimal places). `release()` is for previously consumed limit-type units.

For limit-type features, a limit of `0` means unlimited, not zero available units. The API remains responsible for availability and usage decisions, including any other eligibility checks; the client preserves its responses without interpreting the limit locally.

Toggle features (boolean on/off features) are checked via the grants endpoint using `isToggleEnabled()` or `toggleEnabled()`. They are also included in the entitlements list (`entitlements()`) with `"type": "toggle"` — their presence in the list means they are enabled for the subscriber. Use `isToggleEnabledFromEntitlements()` to check toggle status from the entitlements list. They are also included in the status endpoint (`status()`) under `data.plan.features` with `"type": "toggle"` and `"quota": "1"` when enabled. Use `isToggleEnabledFromStatus()` to check toggle status from the status endpoint.

Pass the same idempotency key only for an identical mutation. The package does not generate keys, retry requests, or cache responses.

### API Methods

All methods except `available()` return the complete decoded response envelope, including pagination metadata when present. List methods accept an optional query array, for example `['page' => 2]`.

| API | Methods |
| --- | --- |
| Service | `service()`, `overview()` |
| Catalog | `plans($query = [])`, `plan($slug)`, `price($slug, $currency, $quantity = null, $unit = null)`, `features($query = [])`, `feature($slug)` |
| Service records | `subscriptions($query = [])`, `usages($query = [])` |
| Subscriber records | `subscriberSubscriptions($type, $id, $query = [])`, `status($type, $id)`, `entitlements($type, $id)`, `grants($type, $id, $query = [])`, `toggleEnabled($type, $id, $slug)`, `isToggleEnabled($type, $id, $slug)`, `subscriberUsages($type, $id, $query = [])` |
| Feature usage | `availability($type, $id, $slug, $units = '1')`, `available($type, $id, $slug, $units = '1')`, `consume($type, $id, $slug, $units, $idempotencyKey = null)`, `release($type, $id, $slug, $units, $idempotencyKey = null)` |

The price endpoint sends its parameters in the query string, as described by its query parameters. API validation remains the server's responsibility.

### Blade

```blade
@avonezFeature('user', $avonezId, 'messages', '1')
    <button type="submit">Send message</button>
@else
    <p>No messages available.</p>
@endavonezFeature
```

The units argument is optional and defaults to `'1'`. Each evaluation makes an API request. Blade checks only control presentation; enforce availability and consume units on the server when performing the action.

### Errors and Testing

HTTP failures, including 401, 404, 409, and 422, throw Laravel's `Illuminate\Http\Client\RequestException`; connection failures throw `ConnectionException`. Missing configuration throws `InvalidArgumentException`. Malformed JSON or an invalid availability value throws `UnexpectedValueException`. Blade rendering may wrap exceptions in a view exception. An outage is never treated as an ordinary denial.

Use Laravel's HTTP fake in your application tests:

```php
use Illuminate\Support\Facades\Http;

Http::fake([
    '*/api/v1/subscribers/user/123/features/messages/availability*' => Http::response([
        'data' => ['feature' => 'messages', 'units' => '1', 'available' => true],
    ]),
]);
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Avonez Laravel Sms Client! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [AvonezTech](https://github.com/avonez-tech)
- [All Contributors](../../contributors)

## License

Avonez Laravel Sms Client is open-sourced software licensed under the [MIT license](LICENSE.md).
