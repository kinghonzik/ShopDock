<?php

return [
    'storefront_url' => env('SHOPDOCK_STOREFRONT_URL', env('APP_URL', 'http://localhost')),
    'password_reset_path' => env('SHOPDOCK_PASSWORD_RESET_PATH', '/account/reset-password'),
];
