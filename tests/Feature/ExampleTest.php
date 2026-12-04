<?php

declare(strict_types=1);

use AvonezSmsClient\AvonezSmsClient\AvonezSmsClient;

it('resolves the singleton', function () {
    expect(app(AvonezSmsClient::class))->toBeInstanceOf(AvonezSmsClient::class);
});

it('returns the same instance from the container', function () {
    expect(app(AvonezSmsClient::class))->toBe(app(AvonezSmsClient::class));
});

it('merges the package config', function () {
    expect(config('avonez-laravel-sms-client.placeholder'))->toBe('default');
});

it('loads the package views', function () {
    expect(view()->exists('avonez-laravel-sms-client::placeholder'))->toBeTrue();
});
