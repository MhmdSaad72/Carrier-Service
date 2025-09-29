<?php

declare(strict_types=1);

return [
    'bolesa' => [
        'served_country' => 'SA',
    ],
    'carrier_secret_key' => env('CARRIER_SECRET_KEY', 'D2uFI8txmRa72dVsGtlM2cB1YPhJ83cyexdoKv5nKmA='),
    'odd' => [
        'gmaps_apikey' => env('GOOGLE_MAPS_API_KEY'),
        'routing_matrix_apikey' => env('GOOGLE_ROUTING_MATRIX_API_KEY'),
        'max_distance' => 40, //In Kilometers
        'permitted_distance_margin' => 2, //In Kilometers
    ]
];
