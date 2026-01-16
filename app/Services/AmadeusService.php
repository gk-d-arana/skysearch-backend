<?php

namespace App\Services;
use GuzzleHttp\Promise\Utils; // Add this at the top of your file with other imports
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AmadeusService
{
    protected $clientId;
    protected $clientSecret;
    public $baseUrl;
    protected $cacheTtl;

    public function __construct()
    {
        $this->clientId = config('amadeus.client_id');
        $this->clientSecret = config('amadeus.client_secret');
        $this->baseUrl = config('amadeus.base_url');
        $this->cacheTtl = config('amadeus.cache_ttl', 300);
    }

    /**
     * Get OAuth2 access token
     */
    public function getAccessToken(): string
    {
        return Cache::remember('amadeus_token', 1700, function () {
            $response = Http::withBasicAuth($this->clientId, $this->clientSecret)
                ->asForm()
                ->post("{$this->baseUrl}/v1/security/oauth2/token", [
                    'grant_type' => 'client_credentials',
            ]);

            if ($response->failed()) {
                throw new \Exception('Failed to get Amadeus token: ' . $response->body());
            }

            return $response->json('access_token');
        });
    }

    /**
     * Search airports/cities
     */
    public function searchAirports(string $keyword, string $countryCode = null): array
    {
        $cacheKey = "airports_{$keyword}_" . ($countryCode ?? 'all');
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($keyword, $countryCode) {
            $token = $this->getAccessToken();
            $params = [
                'subType' => 'AIRPORT',
                'keyword' => $keyword,
            ];
            
            if ($countryCode) {
                $params['countryCode'] = $countryCode;
            }

            $response = Http::withToken($token)
                ->get("{$this->baseUrl}/v1/reference-data/locations", $params);
            if ($response->failed()) {
                Log::error('Amadeus airport search failed', ['response' => $response->body()]);
                return [];
            }

            return collect($response->json('data', []))->map(function ($item) {
                return [
                    'code' => $item['iataCode'],
                    'name' => $item['name'],
                    'city' => $item['address']['cityName'] ?? $item['name'],
                    'country' => $item['address']['countryName'] ?? '',
                ];
            })->toArray();
        });
    }

    /**
     * Search flight offers
     */
    public function searchFlights(array $params): array
    {
        // Sort params alphabetically for consistent cache keys
        ksort($params);
        $cacheKey = 'flights_' . md5(json_encode($params));
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($params) {
            $token = $this->getAccessToken();
            
            $queryParams = [
                'originLocationCode' => $params['origin'],
                'destinationLocationCode' => $params['destination'],
                'departureDate' => $params['departure_date'],
                'adults' => $params['adults'] ?? 1,
            ];

            if (isset($params['return_date'])) {
                $queryParams['returnDate'] = $params['return_date'];
            }

            if (isset($params['children'])) {
                $queryParams['children'] = $params['children'];
            }

            if (isset($params['travel_class'])) {
                $queryParams['travelClass'] = strtoupper($params['travel_class']);
            }

            $response = Http::withToken($token)
                ->get("{$this->baseUrl}/v2/shopping/flight-offers", $queryParams);

            if ($response->failed()) {
                Log::error('Amadeus flight search failed', ['response' => $response->body()]);
                return [];
            }

            $normalized = $this->normalizeFlightData($response->json('data', []), $response->json('dictionaries', []));
            
            // Explicitly sort by price before returning
            return collect($normalized)->sortBy('price')->values()->toArray();
        });
    }

    /**
     * Search flexible flights with date range (3 days before and 3 days after)
     * Returns "Super Dataset" with flights for 7 days total
     */
    // public function searchFlexibleFlights(array $params): array
    // {
    //     // Sort params alphabetically for consistent cache keys
    //     ksort($params);
    //     $cacheKey = 'flexible_flights_' . md5(json_encode($params));
        
    //     return Cache::remember($cacheKey, $this->cacheTtl, function () use ($params) {
    //         $token = $this->getAccessToken();
            
    //         // Calculate date range: 3 days before and 3 days after
    //         $baseDate = new \DateTime($params['departure_date']);
    //         $dates = [];
            
    //         for ($i = -3; $i <= 3; $i++) {
    //             $date = clone $baseDate;
    //             $date->modify("$i days");
    //             $dates[] = $date->format('Y-m-d');
    //         }

    //         // Prepare requests for each date
    //         $requests = [];
    //         foreach ($dates as $date) {
    //             $queryParams = [
    //                 'originLocationCode' => $params['origin'],
    //                 'destinationLocationCode' => $params['destination'],
    //                 'departureDate' => $date,
    //                 'adults' => $params['adults'] ?? 1,
    //             ];

    //             if (isset($params['return_date'])) {
    //                 $queryParams['returnDate'] = $params['return_date'];
    //             }

    //             if (isset($params['children'])) {
    //                 $queryParams['children'] = $params['children'];
    //             }

    //             if (isset($params['travel_class'])) {
    //                 $queryParams['travelClass'] = strtoupper($params['travel_class']);
    //             }

    //             $requests[] = Http::withToken($token)
    //                 ->async()
    //                 ->get("{$this->baseUrl}/v2/shopping/flight-offers", $queryParams);
    //         }

    //         // Execute requests in batches to avoid rate limits
    //         $batchSize = 3;
    //         $allFlights = [];
    //         $dictionaries = [];

    //         for ($i = 0; $i < count($requests); $i += $batchSize) {
    //             $batch = array_slice($requests, $i, $batchSize);
                
    //             // Wait for batch to complete
    //             foreach ($batch as $response) {
    //                 // Wait for the async response to resolve
    //                 $response->wait();
                    
    //                 if ($response->failed()) {
    //                     Log::warning('Failed to fetch flights for date', [
    //                         'error' => $response->body(),
    //                     ]);
    //                     continue;
    //                 }

    //                 $flights = $response->json('data', []);
    //                 $batchDictionaries = $response->json('dictionaries', []);
                    
    //                 // Merge flights
    //                 foreach ($flights as $flight) {
    //                     $allFlights[] = $flight;
    //                 }
                    
    //                 // Merge dictionaries
    //                 $dictionaries = array_merge($dictionaries, $batchDictionaries);
    //             }

    //             // Add small delay between batches to respect rate limits
    //             if ($i + $batchSize < count($requests)) {
    //                 usleep(500000); // 0.5 seconds
    //             }
    //         }

    //         if (empty($allFlights)) {
    //             return [];
    //         }

    //         // Normalize and sort by price
    //         $normalized = $this->normalizeFlightData($allFlights, $dictionaries);
            
    //         return collect($normalized)->sortBy('price')->values()->toArray();
    //     });
    // }

    /**
     * Search flexible flights with date range (3 days before and 3 days after)
     * Returns "Super Dataset" with flights for 7 days total
     */

public function searchFlexibleFlights(array $params): array
{
    set_time_limit(120); 
    ksort($params);
    $cacheKey = 'flexible_flights_' . md5(json_encode($params));
    
    return Cache::remember($cacheKey, $this->cacheTtl, function () use ($params) {
        $token = $this->getAccessToken();
        $baseDate = new \DateTime($params['departure_date']);
        $promises = [];
        
        // 1. Prepare 7 promises (one for each date)
        for ($i = -3; $i <= 3; $i++) {
            $date = (clone $baseDate)->modify("$i days")->format('Y-m-d');
            
            $queryParams = [
                'originLocationCode'      => $params['origin'],
                'destinationLocationCode' => $params['destination'],
                'departureDate'           => $date,
                'adults'                  => $params['adults'] ?? 1,
                'currencyCode'            => 'USD', // Force currency for consistent graphing
            ];

            if (isset($params['travel_class'])) {
                $queryParams['travelClass'] = strtoupper($params['travel_class']);
            }

            // Note: We don't call ->wait() here!
            $promises[$date] = Http::withToken($token)
                ->async()
                ->get("{$this->baseUrl}/v2/shopping/flight-offers", $queryParams);
        }

        // 2. Execute ALL requests in parallel
        // This is much faster than a loop with wait()
        try {
            $responses = Utils::unwrap($promises);
        } catch (\Throwable $e) {
            Log::error("Parallel Amadeus search failed: " . $e->getMessage());
            return [];
        }

        $allFlights = [];
        $dictionaries = [];

        // 3. Process the results
        foreach ($responses as $date => $response) {
            if ($response->successful()) {
                $data = $response->json('data', []);
                $allFlights = array_merge($allFlights, $data);
                
                $batchDict = $response->json('dictionaries', []);
                $dictionaries = array_merge_recursive($dictionaries, $batchDict);
            }
        }

        if (empty($allFlights)) return [];

        $normalized = $this->normalizeFlightData($allFlights, $dictionaries);
        return collect($normalized)->sortBy('price')->values()->toArray();
    });
}

    /**
     * Get price history for route
     */
    public function getPriceHistory(string $origin, string $destination): array
    {
        $cacheKey = "price_history_{$origin}_{$destination}";
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($origin, $destination) {
            $token = $this->getAccessToken();
            
            $response = Http::withToken($token)
                ->get("{$this->baseUrl}/v1/shopping/flight-dates", [
                    'origin' => $origin,
                    'destination' => $destination,
                ]);

            if ($response->failed()) {
                Log::error('Amadeus price history failed', ['response' => $response->body()]);
                return [];
            }

            return collect($response->json('data', []))->map(function ($item) {
                return [
                    'date' => $item['date'] ?? $item['departureDate'],
                    'price' => $item['price'] ? floatval($item['price']['total']) : 0,
                    'currency' => $item['price']['currency'] ?? 'USD',
                ];
            })->toArray();
        });
    }

    /**
     * Get airline details
     */
    public function getAirlines(array $codes): array
    {
        if (empty($codes)) return [];

        $cacheKey = 'airlines_' . implode('_', $codes);
        
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($codes) {
            $token = $this->getAccessToken();
            
            $response = Http::withToken($token)
                ->get("{$this->baseUrl}/v1/reference-data/airlines", [
                    'airlineCodes' => implode(',', $codes),
                ]);

            if ($response->failed()) {
                Log::error('Amadeus airline lookup failed', ['response' => $response->body()]);
                return [];
            }

            return collect($response->json('data', []))->map(function ($item) {
                return [
                    'code' => $item['iataCode'],
                    'name' => $item['businessName'],
                ];
            })->toArray();
        });
    }

    /**
     * Get popular flight destinations from origin
     */
    public function getPopularDestinations(string $origin, string $currency = 'USD', int $maxPrice = 500): array
    {
        $cacheKey = "popular_destinations_{$origin}_{$currency}_{$maxPrice}";
        
        return Cache::remember($cacheKey, 43200, function () use ($origin, $currency, $maxPrice) {
            $token = $this->getAccessToken();
            
            $response = Http::withToken($token)
                ->get("{$this->baseUrl}/v1/shopping/flight-destinations", [
                    'origin' => $origin,
                    'currency' => $currency,
                    'maxPrice' => $maxPrice,
                ]);

            if ($response->failed()) {
                Log::error('Amadeus flight destinations failed', ['response' => $response->body()]);
                return [];
            }

            $data = $response->json('data', []);

            return collect($data)->map(function ($destination) {
                return [
                    'destination' => $destination['destination'] ?? '',
                    'price' => floatval($destination['price']['total'] ?? 0),
                    'currency' => $destination['price']['currency'] ?? 'USD',
                    'departureDate' => $destination['departureDate'] ?? null,
                    'returnDate' => $destination['returnDate'] ?? null,
                ];
            })->filter(function ($dest) {
                return !empty($dest['destination']) && $dest['price'] > 0;
            })->sortBy('price')->values()->toArray();
        });
    }

    /**
     * Normalize flight data from Amadeus to our format
     */
    protected function normalizeFlightData(array $flights, array $dictionaries): array
    {
        return collect($flights)->map(function ($flight) use ($dictionaries) {
            $itinerary = $flight['itineraries'][0];
            $segments = collect($itinerary['segments'])->map(function ($segment) use ($dictionaries, $itinerary) {
                return [
                    'departure' => [
                        'airport' => $segment['departure']['iataCode'],
                        'time' => date('H:i', strtotime($segment['departure']['at'])),
                        'date' => date('Y-m-d', strtotime($segment['departure']['at'])),
                    ],
                    'arrival' => [
                        'airport' => $segment['arrival']['iataCode'],
                        'time' => date('H:i', strtotime($segment['arrival']['at'])),
                        'date' => date('Y-m-d', strtotime($segment['arrival']['at'])),
                    ],
                    'airline' => $segment['carrierCode'],
                    'flightNumber' => $segment['carrierCode'] . ' ' . $segment['number'],
                    'duration' => $this->parseDuration($itinerary['duration']),
                    'aircraft' => $dictionaries['aircraft'][$segment['aircraft']['code']] ?? 'Unknown',
                ];
            });

            $price = $flight['price'];
            $stops = count($itinerary['segments']) - 1;
            
            // Calculate CO2 emissions (rough estimate)
            $co2 = $this->calculateCO2($stops, $itinerary['duration']);

            // Determine tags
            $tags = [];
            if ($stops === 0) $tags[] = 'fastest';
            if ($price['total'] < 400) $tags[] = 'cheapest';
            if ($co2 < 300) $tags[] = 'eco';

            return [
                'id' => $flight['id'],
                'segments' => $segments->toArray(),
                'price' => floatval($price['total']),
                'currency' => $price['currency'],
                'stops' => $stops,
                'totalDuration' => $this->parseDuration($itinerary['duration']),
                'airline' => $flight['validatingAirlineCodes'][0] ?? $segments->first()['airline'],
                'cabinClass' => $flight['travelerPricings'][0]['fareDetailsBySegment'][0]['cabin'] ?? 'ECONOMY',
                'baggageIncluded' => $flight['pricingOptions']['includedCheckedBagsOnly'] ?? false,
                'tags' => $tags,
                'co2Emissions' => $co2,
            ];
        })->toArray();
    }

    protected function parseDuration(string $duration): string
    {
        // PT13H30M -> 13h 30m
        preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?/', $duration, $matches);
        $hours = $matches[1] ?? 0;
        $minutes = $matches[2] ?? 0;
        return "{$hours}h {$minutes}m";
    }

    protected function calculateCO2(int $stops, string $duration): float
    {
        // Rough estimate: 150kg base + 50kg per stop + duration factor
        $hours = floatval(preg_replace('/[^0-9.]/', '', $duration)) / 60;
        return 150 + ($stops * 50) + ($hours * 20);
    }
}
