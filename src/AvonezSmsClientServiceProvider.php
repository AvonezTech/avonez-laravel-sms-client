<?php

declare(strict_types=1);

namespace AvonezSmsClient\AvonezSmsClient;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AvonezSmsClientServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/avonez-laravel-sms-client.php', 'avonez-laravel-sms-client');

        $this->app->singleton(AvonezSmsClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::if('avonezFeature', fn (string $type, string|int $subscriber, string $slug, string $units = '1'): bool => $this->app->make(AvonezSmsClient::class)->available($type, $subscriber, $slug, $units));

        $this->loadRoutesFrom(__DIR__.'/../routes/avonez-laravel-sms-client.php');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'avonez-laravel-sms-client');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/avonez-laravel-sms-client.php' => config_path('avonez-laravel-sms-client.php'),
        ], ['avonez-laravel-sms-client', 'avonez-laravel-sms-client-config']);

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/avonez-laravel-sms-client'),
        ], ['avonez-laravel-sms-client', 'avonez-laravel-sms-client-views']);

        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/avonez-laravel-sms-client'),
        ], ['avonez-laravel-sms-client', 'avonez-laravel-sms-client-assets']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['avonez-laravel-sms-client', 'avonez-laravel-sms-client-migrations']);
    }
}
