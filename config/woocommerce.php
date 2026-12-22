<?php

return [
    // URL de la tienda. Si está vacía se usa la tienda de demostración incluida.
    'url' => env('WOOCOMMERCE_URL'),
    'key' => env('WOOCOMMERCE_KEY'),
    'secret' => env('WOOCOMMERCE_SECRET'),

    'per_page' => 100,
    'timeout' => 30,

    // Cantidad de productos que genera la tienda de demostración.
    'demo_products' => 25,
];
