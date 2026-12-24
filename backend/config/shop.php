<?php

return [
    'auth' => [
        // How long an access token works; then the refresh token gets a new one without a new login.
        'token_ttl_minutes' => (int) env('SANCTUM_EXPIRATION', 60 * 24),
        // Days of absence after which the visitor signs in again; every renewal starts the count over.
        'refresh_ttl_days' => (int) env('AUTH_REFRESH_TTL_DAYS', 7),
        // Requests with the same refresh token within these seconds get the same new pair.
        'refresh_parallel_seconds' => 60,
    ],

    /*
    | Tajik somoni. All money in the API and the database is in dirams (1 somoni = 100 dirams):
    | 6550 means 65,50 сом.
    */
    'currency' => [
        'code' => 'TJS',
        'name' => 'сомони',
        'symbol' => 'сом.',
        'minor_units' => 100,
    ],

    /*
    | Phone numbers are stored in E.164 format (+992931234567).
    | A local number without a country code gets this code prepended.
    */
    'phone' => [
        'default_country_code' => env('PHONE_COUNTRY_CODE', '992'),
    ],

    /*
    | The main administrator: php artisan admin:seed (also part of db:seed). Safe to run again.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Администратор'),
        'email' => env('ADMIN_EMAIL'),
        'phone' => env('ADMIN_PHONE'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    | Requests per minute to the API for one user (or one IP for guests).
    */
    'api_rate_limit' => (int) env('API_RATE_LIMIT', 120),

    /*
    | How long the public category tree is cached, in seconds (it is also dropped on every change).
    */
    'catalog_cache_ttl' => (int) env('CATALOG_CACHE_TTL', 600),

    /*
    | How long public answers (products, banners, news) are kept, in seconds; 0 turns it off.
    | They are also dropped on every change (App\Shared\Support\PublicCache).
    */
    'public_cache_ttl' => (int) env('PUBLIC_CACHE_TTL', 900),

    /*
    | Products with stock at or below this value are shown as "low stock" to admins.
    */
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),

    /*
    | Delivery cost in dirams (1/100 somoni). Pickup from the warehouse is free.
    | Will be editable in the admin panel (stage 5).
    */
    'delivery' => [
        'price' => (int) env('DELIVERY_PRICE', 5000),
        // Free delivery for orders from this subtotal; 0 — never free.
        'free_from' => (int) env('DELIVERY_FREE_FROM', 300000),
    ],

    /*
    | 6-digit email codes (registration and password reset).
    */
    'verification_codes' => [
        'ttl_minutes' => (int) env('VERIFICATION_CODE_TTL', 15),
        'max_attempts' => 5,
        // A new registration code can be requested once per this many seconds.
        'resend_after_seconds' => 60,
    ],

    /*
    | Reject emails whose domain has no mail server (DNS MX check) at registration.
    */
    'email_dns_check' => (bool) env('EMAIL_DNS_CHECK', true),

    /*
    | Seed demo users, catalog, banners, news, and orders only when explicitly enabled (e.g. E2E).
    */
    'seed_demo' => (bool) env('SEED_DEMO', false),

];
