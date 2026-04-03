<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Auto Login Test User
    |--------------------------------------------------------------------------
    |
    | These credentials are used by the AutoLoginDev middleware to automatically
    | log in a test user during local development. This helps speed up the
    | development workflow by removing the need to manually log in.
    |
    */

    'auto_login' => [
        'enabled' => env('AUTO_LOGIN_ENABLED', true),
        'email' => env('TEST_USER_EMAIL', 'test@example.com'),
        'full_name' => env('TEST_USER_NAME', 'Test User'),
        'display_name' => env('TEST_USER_DISPLAY_NAME', 'Test User'),
    ],
];
