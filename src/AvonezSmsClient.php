<?php

declare(strict_types=1);

namespace AvonezSmsClient\AvonezSmsClient;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use UnexpectedValueException;

class AvonezSmsClient
{
    /** @return array<string, mixed> */
    public function service(): array
    {
        return $this->request('GET', 'service');
    }

    /** @return array<string, mixed> */
    public function overview(): array
    {
        return $this->request('GET', 'overview');
    }

    /** @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function plans(array $query = []): array
    {
        return $this->request('GET', 'plans', $query);
    }

    /** @return array<string, mixed> */
    public function plan(string $slug): array
    {
        return $this->request('GET', 'plans/'.rawurlencode($slug));
    }

    /** @return array<string, mixed> */
    public function price(string $slug, string $currency, string|int|float|null $quantity = null, ?string $unit = null): array
    {
        return $this->request('GET', 'plans/'.rawurlencode($slug).'/price', array_filter([
            'currency' => $currency,
            'quantity' => $quantity,
            'unit' => $unit,
        ], static fn (mixed $value): bool => $value !== null));
    }

    /** @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function features(array $query = []): array
    {
        return $this->request('GET', 'features', $query);
    }

    /** @return array<string, mixed> */
    public function feature(string $slug): array
    {
        return $this->request('GET', 'features/'.rawurlencode($slug));
    }

    /** @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function subscriptions(array $query = []): array
    {
        return $this->request('GET', 'subscriptions', $query);
    }

    /** @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function usages(array $query = []): array
    {
        return $this->request('GET', 'usages', $query);
    }

    /** @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function subscriberSubscriptions(string $type, string|int $subscriber, array $query = []): array
    {
        return $this->request('GET', $this->subscriberPath($type, $subscriber).'/subscriptions', $query);
    }

    /** @return array<string, mixed> */
    public function status(string $type, string|int $subscriber): array
    {
        return $this->request('GET', $this->subscriberPath($type, $subscriber).'/status');
    }

    /** @return array<string, mixed> */
    public function entitlements(string $type, string|int $subscriber): array
    {
        return $this->request('GET', $this->subscriberPath($type, $subscriber).'/features');
    }

    /** @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function grants(string $type, string|int $subscriber, array $query = []): array
    {
        return $this->request('GET', $this->subscriberPath($type, $subscriber).'/grants', $query);
    }

    /**
     * Check if a toggle feature is enabled for a subscriber.
     *
     * @return array<string, mixed>
     */
    public function toggleEnabled(string $type, string|int $subscriber, string $slug): array
    {
        return $this->request('GET', $this->subscriberPath($type, $subscriber).'/grants/'.rawurlencode($slug));
    }

    /**
     * Check if a toggle feature is enabled for a subscriber (boolean).
     */
    public function isToggleEnabled(string $type, string|int $subscriber, string $slug): bool
    {
        $response = $this->toggleEnabled($type, $subscriber, $slug);
        $enabled = $response['data']['enabled'] ?? null;

        if (! is_bool($enabled)) {
            throw new UnexpectedValueException('The API response does not contain a valid toggle enabled result.');
        }

        return $enabled;
    }

    /**
     * Check if a toggle feature is enabled for a subscriber by examining the entitlements list.
     *
     * The entitlements endpoint (/subscribers/{type}/{subscriber}/features) returns toggle features
     * with "type": "toggle". The presence of a toggle feature in this list means it is enabled
     * for the subscriber.
     */
    public function isToggleEnabledFromEntitlements(string $type, string|int $subscriber, string $slug): bool
    {
        $response = $this->entitlements($type, $subscriber);
        $features = $response['data'] ?? [];

        foreach ($features as $feature) {
            if (($feature['slug'] ?? '') === $slug && ($feature['type'] ?? '') === 'toggle') {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if a toggle feature is enabled for a subscriber by examining the status endpoint.
     *
     * The status endpoint (/subscribers/{type}/{subscriber}/status) returns the subscriber's plan
     * with features in data.plan.features. Toggle features have "type": "toggle" and quota "1"
     * when enabled.
     */
    public function isToggleEnabledFromStatus(string $type, string|int $subscriber, string $slug): bool
    {
        $response = $this->status($type, $subscriber);
        $features = $response['data']['plan']['features'] ?? [];

        foreach ($features as $feature) {
            if (($feature['slug'] ?? '') === $slug && ($feature['type'] ?? '') === 'toggle' && ($feature['quota'] ?? '0') === '1') {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function subscriberUsages(string $type, string|int $subscriber, array $query = []): array
    {
        return $this->request('GET', $this->subscriberPath($type, $subscriber).'/usages', $query);
    }

    /** @return array<string, mixed> */
    public function availability(string $type, string|int $subscriber, string $slug, string $units = '1'): array
    {
        return $this->request('GET', $this->featurePath($type, $subscriber, $slug).'/availability', ['units' => $units]);
    }

    public function available(string $type, string|int $subscriber, string $slug, string $units = '1'): bool
    {
        $response = $this->availability($type, $subscriber, $slug, $units);
        $available = $response['data']['available'] ?? null;

        if (! is_bool($available)) {
            throw new UnexpectedValueException('The API response does not contain a valid availability result.');
        }

        return $available;
    }

    /** @return array<string, mixed> */
    public function consume(string $type, string|int $subscriber, string $slug, string $units, ?string $idempotencyKey = null): array
    {
        return $this->request('POST', $this->featurePath($type, $subscriber, $slug).'/consume', ['units' => $units], $idempotencyKey);
    }

    /** @return array<string, mixed> */
    public function release(string $type, string|int $subscriber, string $slug, string $units, ?string $idempotencyKey = null): array
    {
        return $this->request('POST', $this->featurePath($type, $subscriber, $slug).'/release', ['units' => $units], $idempotencyKey);
    }

    private function subscriberPath(string $type, string|int $subscriber): string
    {
        return 'subscribers/'.rawurlencode($type).'/'.rawurlencode((string) $subscriber);
    }

    private function featurePath(string $type, string|int $subscriber, string $slug): string
    {
        $this->assertFeatureEnabled($slug);

        return $this->subscriberPath($type, $subscriber).'/features/'.rawurlencode($slug);
    }

    private function assertFeatureEnabled(string $slug): void
    {
        $features = config('avonez-laravel-sms-client.features', []);

        if (! is_array($features) || ($features[$slug] ?? false) !== true) {
            throw new InvalidArgumentException(sprintf(
                'The "%s" feature is not enabled. Add it to the features map in config/avonez-laravel-sms-client.php.',
                $slug,
            ));
        }
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $data = [], ?string $idempotencyKey = null): array
    {
        $url = config('avonez-laravel-sms-client.url');
        $token = config('avonez-laravel-sms-client.token');

        if (! is_string($url) || trim($url) === '' || ! is_string($token) || trim($token) === '') {
            throw new InvalidArgumentException('Configure the Avonez API URL and service token before making requests.');
        }

        $request = Http::acceptJson()->withToken($token);

        if ($idempotencyKey !== null) {
            $request = $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        $url = rtrim($url, '/').'/api/v1/'.$path;
        $response = ($method === 'GET' ? $request->get($url, $data) : $request->post($url, $data))->throw()->json();

        if (! is_array($response) || array_is_list($response)) {
            throw new UnexpectedValueException('The Avonez API returned an invalid JSON object.');
        }

        return $response;
    }
}
