<?php

declare(strict_types=1);

namespace AvonezSmsClient\AvonezSmsClient\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array<string, mixed> service()
 * @method static array<string, mixed> overview()
 * @method static array<string, mixed> plans(array<string, mixed> $query = [])
 * @method static array<string, mixed> plan(string $slug)
 * @method static array<string, mixed> price(string $slug, string $currency, string|int|float|null $quantity = null, ?string $unit = null)
 * @method static array<string, mixed> features(array<string, mixed> $query = [])
 * @method static array<string, mixed> feature(string $slug)
 * @method static array<string, mixed> subscriptions(array<string, mixed> $query = [])
 * @method static array<string, mixed> usages(array<string, mixed> $query = [])
 * @method static array<string, mixed> subscriberSubscriptions(string $type, string|int $subscriber, array<string, mixed> $query = [])
 * @method static array<string, mixed> status(string $type, string|int $subscriber)
 * @method static array<string, mixed> entitlements(string $type, string|int $subscriber)
 * @method static array<string, mixed> grants(string $type, string|int $subscriber, array<string, mixed> $query = [])
 * @method static array<string, mixed> toggleEnabled(string $type, string|int $subscriber, string $slug)
 * @method static bool isToggleEnabled(string $type, string|int $subscriber, string $slug)
 * @method static bool isToggleEnabledFromEntitlements(string $type, string|int $subscriber, string $slug)
 * @method static bool isToggleEnabledFromStatus(string $type, string|int $subscriber, string $slug)
 * @method static array<string, mixed> subscriberUsages(string $type, string|int $subscriber, array<string, mixed> $query = [])
 * @method static array<string, mixed> availability(string $type, string|int $subscriber, string $slug, string $units = '1')
 * @method static bool available(string $type, string|int $subscriber, string $slug, string $units = '1')
 * @method static array<string, mixed> consume(string $type, string|int $subscriber, string $slug, string $units, ?string $idempotencyKey = null)
 * @method static array<string, mixed> release(string $type, string|int $subscriber, string $slug, string $units, ?string $idempotencyKey = null)
 *
 * @see \AvonezSmsClient\AvonezSmsClient\AvonezSmsClient
 */
class AvonezSmsClient extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \AvonezSmsClient\AvonezSmsClient\AvonezSmsClient::class;
    }
}
