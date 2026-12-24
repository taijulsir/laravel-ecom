<?php

return [
    'currency' => env('SHOP_CURRENCY', 'USD'),

    'demo_password' => env('DEMO_PASSWORD'),

    'shipping_cents' => (int) env('SHOP_SHIPPING_CENTS', 500),

    'free_shipping_threshold_cents' => (int) env('SHOP_FREE_SHIPPING_THRESHOLD_CENTS', 10000),

    'max_cart_quantity' => 99,

    'cache' => [
        'catalog_ttl' => (int) env('SHOP_CATALOG_CACHE_TTL', 300),
        'dashboard_ttl' => (int) env('SHOP_DASHBOARD_CACHE_TTL', 60),
    ],
];
