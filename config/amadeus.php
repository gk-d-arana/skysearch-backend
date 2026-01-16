<?php

return [
    'client_id' => env('AMADEUS_API_KEY'),
    'client_secret' => env('AMADEUS_API_SECRET'),
    'base_url' => env('AMADEUS_BASE_URL', 'https://test.api.amadeus.com'),
    'cache_ttl' => env('AMADEUS_CACHE_TTL', 300),
];
