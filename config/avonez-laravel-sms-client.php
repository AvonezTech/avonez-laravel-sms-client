<?php

declare(strict_types=1);

return [

    'placeholder' => 'default',

    'url' => env('AVONEZ_SMS_URL'),

    'token' => env('AVONEZ_SMS_TOKEN'),

    'features' => [
        // Add every feature slug used by availability, usage, or Blade checks.
        // 'messages' => true,
    ],

];
