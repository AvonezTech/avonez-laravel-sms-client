<?php

declare(strict_types=1);

namespace AvonezSmsClient\AvonezSmsClient\Tests;

use AvonezSmsClient\AvonezSmsClient\AvonezSmsClientServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            AvonezSmsClientServiceProvider::class,
        ];
    }
}
