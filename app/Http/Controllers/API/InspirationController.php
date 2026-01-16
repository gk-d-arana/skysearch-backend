<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AmadeusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class InspirationController extends Controller
{
    protected $amadeus;

    public function __construct(AmadeusService $amadeus)
    {
        $this->amadeus = $amadeus;
    }

    /**
     * Get popular destinations from origin
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function popularDestinations(Request $request)
    {
        $request->validate([
            'origin' => 'required|string|size:3',
            'currency' => 'sometimes|string|size:3',
            'maxPrice' => 'sometimes|numeric|min:1',
            'limit' => 'sometimes|integer|min:1|max:20',
        ]);

        try {
            $origin = strtoupper($request->origin);
            $currency = $request->currency ?? 'USD';
            $maxPrice = $request->maxPrice ?? 500;
            $limit = $request->limit ?? 12;

            // Cache key for popular destinations
            $cacheKey = "popular_destinations_{$origin}_{$currency}_{$maxPrice}";

            // Cache for 12 hours (popular destinations don't change frequently)
            $destinations = Cache::remember($cacheKey, 43200, function () use ($origin, $currency, $maxPrice) {
                $token = $this->amadeus->getAccessToken();

                // Call Amadeus Flight Destinations API
                $response = \Illuminate\Support\Facades\Http::withToken($token)
                    ->get("{$this->amadeus->baseUrl}/v1/shopping/flight-destinations", [
                        'origin' => $origin,
                        'currency' => $currency,
                        'maxPrice' => $maxPrice,
                    ]);

                if ($response->failed()) {
                    Log::error('Amadeus flight destinations failed', ['response' => $response->body()]);
                    return [];
                }

                $data = $response->json('data', []);

                // Normalize and enrich the data
                return collect($data)->map(function ($destination) {
                    return [
                        'destination' => $destination['destination'] ?? '',
                        'city' => $destination['destination'] ?? '',
                        'country' => $destination['destination'] ?? '', // Will be enriched
                        'price' => floatval($destination['price']['total'] ?? 0),
                        'currency' => $destination['price']['currency'] ?? $currency,
                        'departureDate' => $destination['departureDate'] ?? null,
                        'returnDate' => $destination['returnDate'] ?? null,
                        'image' => $this->getDestinationEmoji($destination['destination'] ?? ''),
                    ];
                })->filter(function ($dest) {
                    // Filter out invalid destinations
                    return !empty($dest['destination']) && $dest['price'] > 0;
                })->sortBy('price')->values()->toArray();
            });

            // Limit results
            $destinations = array_slice($destinations, 0, $limit);

            // Enrich with city/country names (async would be better, but for simplicity)
            $enrichedDestinations = [];
            foreach ($destinations as $destination) {
                $enriched = $this->enrichDestination($destination);
                if ($enriched) {
                    $enrichedDestinations[] = $enriched;
                }
            }

            return response()->json([
                'success' => true,
                'data' => $enrichedDestinations,
                'origin' => $origin,
                'currency' => $currency,
            ]);
        } catch (\Exception $e) {
            Log::error('Popular destinations error', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch popular destinations',
            ], 500);
        }
    }

    /**
     * Get popular destinations with auto-detected origin
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function popularDestinationsAuto(Request $request)
    {
        // Try to detect origin from IP or use default
        $origin = $this->detectOrigin($request);

        return $this->popularDestinations($request->merge(['origin' => $origin]));
    }

    /**
     * Enrich destination with city/country names
     */
    protected function enrichDestination(array $destination): ?array
    {
        try {
            $cacheKey = "destination_info_{$destination['destination']}";
            
            $info = Cache::remember($cacheKey, 60 * 24 * 7, function () use ($destination) {
                $token = $this->amadeus->getAccessToken();
                
                $response = \Illuminate\Support\Facades\Http::withToken($token)
                    ->get("{$this->amadeus->baseUrl}/v1/reference-data/locations", [
                        'keyword' => $destination['destination'],
                        'subType' => 'CITY',
                    ]);

                if ($response->failed()) {
                    return null;
                }

                $data = $response->json('data', []);
                
                if (empty($data)) {
                    return null;
                }

                $location = $data[0];
                
                return [
                    'city' => $location['cityCode'] ?? $destination['destination'],
                    'cityName' => $location['cityName'] ?? $destination['destination'],
                    'country' => $location['countryCode'] ?? '',
                    'countryName' => $this->getCountryName($location['countryCode'] ?? ''),
                ];
            });

            if (!$info) {
                return null;
            }

            return array_merge($destination, [
                'city' => $info['city'],
                'cityName' => $info['cityName'],
                'country' => $info['country'],
                'countryName' => $info['countryName'],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to enrich destination', ['destination' => $destination['destination'], 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get emoji for destination based on airport code
     */
    protected function getDestinationEmoji(string $airportCode): string
    {
        $emojis = [
            'CDG' => '🗼',
            'HND' => '🗾',
            'LHR' => '🎡',
            'DXB' => '🏜️',
            'SIN' => '🌴',
            'BCN' => '⛪',
            'FCO' => '🏛️',
            'AMS' => '🚲',
            'FRA' => '🏰',
            'JFK' => '🗽',
            'LAX' => '🌴',
            'SFO' => '🌉',
            'ORD' => '🏙️',
            'MIA' => '🏖️',
            'SYD' => '🦘',
        ];

        return $emojis[$airportCode] ?? '✈️';
    }

    /**
     * Get country name from country code
     */
    protected function getCountryName(string $countryCode): string
    {
        $countries = [
            'FR' => 'France',
            'JP' => 'Japan',
            'GB' => 'United Kingdom',
            'AE' => 'United Arab Emirates',
            'SG' => 'Singapore',
            'ES' => 'Spain',
            'IT' => 'Italy',
            'NL' => 'Netherlands',
            'DE' => 'Germany',
            'US' => 'United States',
            'AU' => 'Australia',
        ];

        return $countries[$countryCode] ?? $countryCode;
    }

    /**
     * Detect origin from IP or use default
     */
    protected function detectOrigin(Request $request): string
    {
        // Try to get country from IP
        $ip = $request->ip();
        
        // In production, use a service like ip-api.com or MaxMind
        // For now, return a default major hub based on common regions
        
        // You can add more sophisticated IP detection here
        // For example, using a service like:
        // $response = Http::get("http://ip-api.com/json/{$ip}");
        // $countryCode = $response->json('countryCode');
        
        // Default to Frankfurt (FRA) as a major European hub
        // You can customize this based on your user base
        return 'FRA';
    }
}
