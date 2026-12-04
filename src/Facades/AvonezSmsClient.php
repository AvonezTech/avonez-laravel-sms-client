<?php

declare(strict_types=1);

namespace AvonezSmsClient\AvonezSmsClient\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \AvonezSmsClient\AvonezSmsClient\AvonezSmsClient
 */
class AvonezSmsClient extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \AvonezSmsClient\AvonezSmsClient\AvonezSmsClient::class;
    }
}
