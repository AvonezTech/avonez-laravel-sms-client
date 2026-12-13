<?php

declare(strict_types=1);

use AvonezSmsClient\AvonezSmsClient\AvonezSmsClient;
use AvonezSmsClient\AvonezSmsClient\Facades\AvonezSmsClient as Avonez;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\View\ViewException;

beforeEach(function () {
    config()->set('avonez-laravel-sms-client.url', 'https://api.example.test/');
    config()->set('avonez-laravel-sms-client.token', 'service-token');
    config()->set('avonez-laravel-sms-client.features', [
        'messages' => true,
        'seats' => true,
    ]);
    Http::preventStrayRequests();
});

it('requests service details with the configured bearer token', function () {
    Http::fake(['*' => Http::response(['data' => ['name' => 'Messaging']])]);

    expect(app(AvonezSmsClient::class)->service())->toBe(['data' => ['name' => 'Messaging']]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.example.test/api/v1/service'
        && $request->hasHeader('Authorization', 'Bearer service-token')
        && $request->hasHeader('Accept', 'application/json'));
});

it('maps catalog and subscriber reads to the documented endpoints', function (string $method, array $arguments, string $path, array $query) {
    $result = ['data' => [], 'current_page' => 2, 'per_page' => 50, 'total' => 60];
    Http::fake(['*' => Http::response($result)]);

    expect(app(AvonezSmsClient::class)->{$method}(...$arguments))->toBe($result);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/'.$path
        && $request->data() == $query);
})->with([
    ['overview', [], 'overview', []],
    ['plans', [['page' => 2]], 'plans', ['page' => 2]],
    ['plan', ['pro'], 'plans/pro', []],
    ['price', ['pro', 'USD', '1.25000000', 'count-pcs'], 'plans/pro/price', ['currency' => 'USD', 'quantity' => '1.25000000', 'unit' => 'count-pcs']],
    ['price', ['pro', 'USD'], 'plans/pro/price', ['currency' => 'USD']],
    ['features', [['page' => 2]], 'features', ['page' => 2]],
    ['feature', ['messages'], 'features/messages', []],
    ['subscriptions', [['page' => 2]], 'subscriptions', ['page' => 2]],
    ['usages', [['page' => 2]], 'usages', ['page' => 2]],
    ['subscriberSubscriptions', ['user', 123, ['page' => 2]], 'subscribers/user/123/subscriptions', ['page' => 2]],
    ['status', ['user', 123], 'subscribers/user/123/status', []],
    ['entitlements', ['organization', 123], 'subscribers/organization/123/features', []],
    ['grants', ['branch', 123, ['page' => 2]], 'subscribers/branch/123/grants', ['page' => 2]],
    ['toggleEnabled', ['organization', 123, 'premium-support'], 'subscribers/organization/123/grants/premium-support', []],
    ['subscriberUsages', ['user', 123, ['page' => 2]], 'subscribers/user/123/usages', ['page' => 2]],
    ['availability', ['user', 123, 'messages', '0.12345678'], 'subscribers/user/123/features/messages/availability', ['units' => '0.12345678']],
    ['availability', ['user', 123, 'messages'], 'subscribers/user/123/features/messages/availability', ['units' => '1']],
    ['feature', ['a/b'], 'features/a%2Fb', []],
    ['status', ['user/team', '123/456'], 'subscribers/user%2Fteam/123%2F456/status', []],
]);

it('maps isToggleEnabled to the documented endpoint', function () {
    $result = ['data' => ['enabled' => true]];
    Http::fake(['*' => Http::response($result)]);

    expect(app(AvonezSmsClient::class)->isToggleEnabled('organization', 123, 'premium-support'))->toBe(true);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/subscribers/organization/123/grants/premium-support'
        && $request->data() == []);
});

it('sends usage mutations as JSON with the caller idempotency key', function (string $method, string $slug) {
    Http::fake(['*' => Http::response(['data' => ['used' => '0.12345678']])]);

    expect(app(AvonezSmsClient::class)->{$method}('user', 123, $slug, '0.12345678', 'operation-123'))
        ->toBe(['data' => ['used' => '0.12345678']]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === "https://api.example.test/api/v1/subscribers/user/123/features/{$slug}/{$method}"
        && $request->data() === ['units' => '0.12345678']
        && $request->hasHeader('Content-Type', 'application/json')
        && $request->hasHeader('Idempotency-Key', 'operation-123'));
})->with([['consume', 'messages'], ['release', 'seats']]);

it('does not invent idempotency keys', function () {
    Http::fake(['*' => Http::response(['data' => []])]);

    Avonez::consume('user', 123, 'messages', '1');

    Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Idempotency-Key'));
});

it('returns only the API availability boolean', function (bool $available) {
    Http::fake(['*' => Http::response(['data' => ['available' => $available]])]);

    expect(Avonez::available('user', 123, 'messages'))->toBe($available);
})->with([true, false]);

it('returns the toggle enabled envelope', function () {
    Http::fake(['*' => Http::response(['data' => ['enabled' => true, 'granted_at' => '2024-01-01T00:00:00Z']])]);

    expect(Avonez::toggleEnabled('organization', 123, 'premium-support'))
        ->toBe(['data' => ['enabled' => true, 'granted_at' => '2024-01-01T00:00:00Z']]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://api.example.test/api/v1/subscribers/organization/123/grants/premium-support');
});

it('returns only the API toggle enabled boolean', function (bool $enabled) {
    Http::fake(['*' => Http::response(['data' => ['enabled' => $enabled]])]);

    expect(Avonez::isToggleEnabled('organization', 123, 'premium-support'))->toBe($enabled);
})->with([true, false]);

it('rejects invalid toggle enabled results', function (mixed $data) {
    Http::fake(['*' => Http::response(['data' => $data])]);

    Avonez::isToggleEnabled('organization', 123, 'premium-support');
})->with([[null], [[]], ['invalid'], [['enabled' => 'false']], [['enabled' => 1]]])->throws(UnexpectedValueException::class);

it('checks toggle feature from entitlements list', function (bool $expected, array $features) {
    Http::fake(['*' => Http::response(['data' => $features])]);

    expect(Avonez::isToggleEnabledFromEntitlements('organization', 123, 'branch-transfers'))->toBe($expected);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/subscribers/organization/123/features'
        && $request->data() == []);
})->with([
    [true, [
        ['slug' => 'branch-transfers', 'type' => 'toggle', 'name' => 'Stock transfers'],
        ['slug' => 'messages', 'type' => 'limit', 'name' => 'Messages'],
    ]],
    [false, [
        ['slug' => 'messages', 'type' => 'limit', 'name' => 'Messages'],
        ['slug' => 'seats', 'type' => 'limit', 'name' => 'Seats'],
    ]],
    [false, []],
]);

it('returns false when toggle feature slug exists but type is not toggle', function () {
    Http::fake(['*' => Http::response(['data' => [
        ['slug' => 'branch-transfers', 'type' => 'limit', 'name' => 'Stock transfers'],
    ]])]);

    expect(Avonez::isToggleEnabledFromEntitlements('organization', 123, 'branch-transfers'))->toBe(false);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/subscribers/organization/123/features');
});

it('checks toggle feature from status endpoint', function (bool $expected, array $features) {
    Http::fake(['*' => Http::response(['data' => ['plan' => ['features' => $features]]])]);

    expect(Avonez::isToggleEnabledFromStatus('organization', 123, 'branch-transfers'))->toBe($expected);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/subscribers/organization/123/status'
        && $request->data() == []);
})->with([
    [true, [
        ['slug' => 'branch-transfers', 'type' => 'toggle', 'quota' => '1', 'name' => 'Stock transfers'],
        ['slug' => 'messages', 'type' => 'limit', 'quota' => '100', 'name' => 'Messages'],
    ]],
    [false, [
        ['slug' => 'messages', 'type' => 'limit', 'quota' => '100', 'name' => 'Messages'],
        ['slug' => 'seats', 'type' => 'limit', 'quota' => '10', 'name' => 'Seats'],
    ]],
    [false, []],
]);

it('returns false when toggle feature slug exists but type is not toggle in status', function () {
    Http::fake(['*' => Http::response(['data' => ['plan' => ['features' => [
        ['slug' => 'branch-transfers', 'type' => 'limit', 'quota' => '1', 'name' => 'Stock transfers'],
    ]]]])]);

    expect(Avonez::isToggleEnabledFromStatus('organization', 123, 'branch-transfers'))->toBe(false);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/subscribers/organization/123/status');
});

it('returns false when toggle feature exists but quota is not 1 in status', function () {
    Http::fake(['*' => Http::response(['data' => ['plan' => ['features' => [
        ['slug' => 'branch-transfers', 'type' => 'toggle', 'quota' => '0', 'name' => 'Stock transfers'],
    ]]]])]);

    expect(Avonez::isToggleEnabledFromStatus('organization', 123, 'branch-transfers'))->toBe(false);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && parse_url($request->url(), PHP_URL_PATH) === '/api/v1/subscribers/organization/123/status');
});

it('preserves unlimited zero limits in API responses', function (string $method, array $arguments, int|string $limit) {
    $result = ['data' => ['limit' => $limit, 'used' => '10']];
    Http::fake(['*' => Http::response($result)]);

    expect(app(AvonezSmsClient::class)->{$method}(...$arguments))->toBe($result);
})->with([
    ['feature', ['messages'], 0],
    ['entitlements', ['user', 123], '0'],
    ['availability', ['user', 123, 'messages'], 0],
    ['consume', ['user', 123, 'messages', '1'], '0'],
    ['release', ['user', 123, 'messages', '1'], 0],
]);

it('uses the API availability result even when a limit is zero', function (bool $available) {
    Http::fake(['*' => Http::response(['data' => ['limit' => 0, 'available' => $available]])]);

    expect(Avonez::available('user', 123, 'messages'))->toBe($available);
})->with([true, false]);

it('rejects feature operations unless the slug is enabled in config', function (string $method, string $slug) {
    config()->set('avonez-laravel-sms-client.features', ['messages' => true, 'disabled' => false]);
    Http::fake();

    try {
        Avonez::{$method}('user', 123, $slug, '1');
    } finally {
        Http::assertSentCount(0);
    }
})->with([
    ['availability', 'unlisted'],
    ['available', 'unlisted'],
    ['consume', 'unlisted'],
    ['release', 'unlisted'],
    ['availability', 'disabled'],
    ['available', 'disabled'],
    ['consume', 'disabled'],
    ['release', 'disabled'],
])->throws(InvalidArgumentException::class);

it('renders both branches of the Blade availability condition', function (bool $available, string $expected) {
    Http::fake(['*' => Http::response(['data' => ['available' => $available]])]);

    $output = Blade::render("@avonezFeature('user', 123, 'messages', '2.5') yes @else no @endavonezFeature");

    expect(trim($output))->toBe($expected);
    Http::assertSent(fn (Request $request): bool => $request->data() === ['units' => '2.5']);
})->with([[true, 'yes'], [false, 'no']]);

it('does not render a Blade branch for a disabled feature', function () {
    config()->set('avonez-laravel-sms-client.features', []);
    Http::fake();

    try {
        Blade::render("@avonezFeature('user', 123, 'messages') yes @else no @endavonezFeature");
    } finally {
        Http::assertSentCount(0);
    }
})->throws(ViewException::class);

it('throws HTTP errors without retrying', function (int $status) {
    Http::fake(['*' => Http::response(['message' => 'Error'], $status)]);

    try {
        Avonez::available('user', 123, 'messages');
        $this->fail('Expected an HTTP exception.');
    } catch (RequestException $exception) {
        expect($exception->response->status())->toBe($status);
        Http::assertSentCount(1);
    }
})->with([401, 404, 409, 422, 500]);

it('propagates idempotency conflicts on mutations without retrying', function (string $method) {
    Http::fake(['*' => Http::response(['message' => 'Idempotency key already used for a different request.'], 409)]);

    try {
        Avonez::{$method}('user', 123, 'seats', '1', 'operation-123');
        $this->fail('Expected an HTTP exception.');
    } catch (RequestException $exception) {
        expect($exception->response->status())->toBe(409);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'operation-123'));
    }
})->with(['consume', 'release']);

it('does not render a denial when a Blade availability check fails', function () {
    Http::fake(['*' => Http::response(['message' => 'Not Found'], 404)]);

    Blade::render("@avonezFeature('user', 123, 'messages') yes @else no @endavonezFeature");
})->throws(ViewException::class);

it('propagates connection errors', function () {
    Http::fake(['*' => Http::failedConnection()]);

    Avonez::service();
})->throws(ConnectionException::class);

it('rejects invalid availability results', function (mixed $data) {
    Http::fake(['*' => Http::response(['data' => $data])]);

    Avonez::available('user', 123, 'messages');
})->with([[null], [[]], ['invalid'], [['available' => 'false']], [['available' => 1]]])->throws(UnexpectedValueException::class);

it('rejects malformed JSON responses', function () {
    Http::fake(['*' => Http::response('not json')]);

    Avonez::service();
})->throws(UnexpectedValueException::class);

it('requires a configured API URL and token', function (string $key) {
    config()->set('avonez-laravel-sms-client.'.$key, '');

    Avonez::service();
})->with(['url', 'token'])->throws(InvalidArgumentException::class);
