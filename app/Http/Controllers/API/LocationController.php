<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LocationController extends Controller
{
    /**
     * Detect user's location from IP address
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function detectLocation(Request $request)
    {
        try {
            $ip = $request->ip();
            
            // Skip for local development
            if (in_array($ip, ['127.0.0.1', '::1'])) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'ip' => $ip,
                        'countryCode' => 'DE',
                        'countryName' => 'Germany',
                        'city' => 'Frankfurt',
                        'airport' => 'FRA',
                        'airportName' => 'Frankfurt am Main',
                        'isLocal' => true,
                    ],
                ]);
            }
            
            // Cache location for 1 hour
            $cacheKey = "location_{$ip}";
            
            $location = Cache::remember($cacheKey, 3600, function () use ($ip) {
                // Use ip-api.com (free, no API key required)
                $response = Http::get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'countryCode,country,city,regionName,zip,lat,lon,isp,query',
                ]);

                if ($response->failed()) {
                    Log::error('IP API failed', ['ip' => $ip, 'response' => $response->body()]);
                    return $this->getDefaultLocation();
                }

                $data = $response->json();
                
                // Map to major airport based on country
                $airport = $this->getAirportForCountry($data['countryCode'] ?? '');
                
                return [
                    'ip' => $data['query'] ?? $ip,
                    'countryCode' => $data['countryCode'] ?? 'DE',
                    'countryName' => $data['country'] ?? 'Germany',
                    'city' => $data['city'] ?? 'Frankfurt',
                    'region' => $data['regionName'] ?? '',
                    'airport' => $airport['code'],
                    'airportName' => $airport['name'],
                    'coordinates' => [
                        'lat' => $data['lat'] ?? null,
                        'lon' => $data['lon'] ?? null,
                    ],
                    'isp' => $data['isp'] ?? '',
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $location,
            ]);

        } catch (\Exception $e) {
            Log::error('Location detection failed', ['error' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to detect location',
                'data' => $this->getDefaultLocation(),
            ], 500);
        }
    }

    /**
     * Get default location (fallback)
     */
    protected function getDefaultLocation(): array
    {
        return [
            'ip' => 'unknown',
            'countryCode' => 'DE',
            'countryName' => 'Germany',
            'city' => 'Frankfurt',
            'region' => 'Hesse',
            'airport' => 'FRA',
            'airportName' => 'Frankfurt am Main',
            'coordinates' => ['lat' => 50.1109, 'lon' => 8.6821],
            'isp' => 'unknown',
        ];
    }

    /**
     * Get major airport for country code
     */
    protected function getAirportForCountry(string $countryCode): array
    {
        $airports = [
            'DE' => ['code' => 'FRA', 'name' => 'Frankfurt am Main'],
            'FR' => ['code' => 'CDG', 'name' => 'Charles de Gaulle'],
            'GB' => ['code' => 'LHR', 'name' => 'Heathrow'],
            'US' => ['code' => 'JFK', 'name' => 'John F. Kennedy'],
            'CA' => ['code' => 'YYZ', 'name' => 'Toronto Pearson'],
            'AU' => ['code' => 'SYD', 'name' => 'Kingsford Smith'],
            'JP' => ['code' => 'HND', 'name' => 'Haneda'],
            'CN' => ['code' => 'PEK', 'name' => 'Beijing Capital'],
            'AE' => ['code' => 'DXB', 'name' => 'Dubai International'],
            'SG' => ['code' => 'SIN', 'name' => 'Changi'],
            'NL' => ['code' => 'AMS', 'name' => 'Schiphol'],
            'ES' => ['code' => 'MAD', 'name' => 'Barajas'],
            'IT' => ['code' => 'FCO', 'name' => 'Fiumicino'],
            'CH' => ['code' => 'ZRH', 'name' => 'Zurich'],
            'AT' => ['code' => 'VIE', 'name' => 'Vienna'],
            'SE' => ['code' => 'ARN', 'name' => 'Arlanda'],
            'NO' => ['code' => 'OSL', 'name' => 'Gardermoen'],
            'DK' => ['code' => 'CPH', 'name' => 'Kastrup'],
            'FI' => ['code' => 'HEL', 'name' => 'Vantaa'],
            'BE' => ['code' => 'BRU', 'name' => 'Zaventem'],
            'PT' => ['code' => 'LIS', 'name' => 'Portela'],
            'IE' => ['code' => 'DUB', 'name' => 'Dublin'],
            'GR' => ['code' => 'ATH', 'name' => 'Eleftherios Venizelos'],
            'PL' => ['code' => 'WAW', 'name' => 'Chopin'],
            'CZ' => ['code' => 'PRG', 'name' => 'Václav Havel'],
            'HU' => ['code' => 'BUD', 'name' => 'Ferenc Liszt'],
            'RO' => ['code' => 'OTP', 'name' => 'Henri Coandă'],
            'BG' => ['code' => 'SOF', 'name' => 'Sofia'],
            'HR' => ['code' => 'ZAG', 'name' => 'Zagreb'],
            'SI' => ['code' => 'LJU', 'name' => 'Jože Pučnik'],
            'SK' => ['code' => 'BTS', 'name' => 'M. R. Štefánik'],
            'EE' => ['code' => 'TLL', 'name' => 'Lennart Meri'],
            'LV' => ['code' => 'RIX', 'name' => 'Riga'],
            'LT' => ['code' => 'VNO', 'name' => 'Vilnius'],
            'LU' => ['code' => 'LUX', 'name' => 'Findel'],
            'MT' => ['code' => 'MLA', 'name' => 'Malta'],
            'CY' => ['code' => 'LCA', 'name' => 'Larnaca'],
            'IS' => ['code' => 'KEF', 'name' => 'Keflavík'],
            'LI' => ['code' => 'LIE', 'name' => 'Balzers'],
            'MC' => ['code' => 'MCM', 'name' => 'Monaco'],
            'SM' => ['code' => 'SAI', 'name' => 'San Marino'],
            'VA' => ['code' => 'VAT', 'name' => 'Vatican City'],
            'AD' => ['code' => 'ALV', 'name' => 'Andorra la Vella'],
            'MX' => ['code' => 'MEX', 'name' => 'Mexico City'],
            'BR' => ['code' => 'GRU', 'name' => 'Guarulhos'],
            'AR' => ['code' => 'EZE', 'name' => 'Ezeiza'],
            'CL' => ['code' => 'SCL', 'name' => 'Arturo Merino Benítez'],
            'CO' => ['code' => 'BOG', 'name' => 'El Dorado'],
            'PE' => ['code' => 'LIM', 'name' => 'Jorge Chávez'],
            'VE' => ['code' => 'CCS', 'name' => 'Simón Bolívar'],
            'EC' => ['code' => 'UIO', 'name' => 'Mariscal Sucre'],
            'UY' => ['code' => 'MVD', 'name' => 'Carrasco'],
            'PY' => ['code' => 'ASU', 'name' => 'Silvio Pettirossi'],
            'BO' => ['code' => 'VVI', 'name' => 'Viru Viru'],
            'ZA' => ['code' => 'JNB', 'name' => 'O. R. Tambo'],
            'EG' => ['code' => 'CAI', 'name' => 'Cairo'],
            'NG' => ['code' => 'LOS', 'name' => 'Murtala Muhammed'],
            'KE' => ['code' => 'NBO', 'name' => 'Jomo Kenyatta'],
            'MA' => ['code' => 'CMN', 'name' => 'Mohammed V'],
            'TN' => ['code' => 'TUN', 'name' => 'Tunis-Carthage'],
            'IL' => ['code' => 'TLV', 'name' => 'Ben Gurion'],
            'SA' => ['code' => 'RUH', 'name' => 'King Khalid'],
            'QA' => ['code' => 'DOH', 'name' => 'Hamad'],
            'BH' => ['code' => 'BAH', 'name' => 'Bahrain'],
            'KW' => ['code' => 'KWI', 'name' => 'Kuwait'],
            'OM' => ['code' => 'MCT', 'name' => 'Muscat'],
            'PK' => ['code' => 'KHI', 'name' => 'Jinnah'],
            'IN' => ['code' => 'DEL', 'name' => 'Indira Gandhi'],
            'BD' => ['code' => 'DAC', 'name' => 'Hazrat Shahjalal'],
            'LK' => ['code' => 'CMB', 'name' => 'Bandaranaike'],
            'TH' => ['code' => 'BKK', 'name' => 'Suvarnabhumi'],
            'VN' => ['code' => 'SGN', 'name' => 'Tan Son Nhat'],
            'MY' => ['code' => 'KUL', 'name' => 'Kuala Lumpur'],
            'ID' => ['code' => 'CGK', 'name' => 'Soekarno-Hatta'],
            'PH' => ['code' => 'MNL', 'name' => 'Ninoy Aquino'],
            'KR' => ['code' => 'ICN', 'name' => 'Incheon'],
            'TW' => ['code' => 'TPE', 'name' => 'Taoyuan'],
            'HK' => ['code' => 'HKG', 'name' => 'Hong Kong'],
            'MO' => ['code' => 'MFM', 'name' => 'Macau'],
            'NZ' => ['code' => 'AKL', 'name' => 'Auckland'],
        ];

        return $airports[$countryCode] ?? ['code' => 'FRA', 'name' => 'Frankfurt am Main'];
    }

    /**
     * Get popular destinations for user's location
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function popularDestinationsForLocation(Request $request)
    {
        $locationResponse = $this->detectLocation($request);
        
        if ($locationResponse->getStatusCode() !== 200) {
            return $locationResponse;
        }

        $location = $locationResponse->getData()->data;
        
        // Use the airport from detected location
        $origin = $location->airport;
        
        // Call the inspiration controller's popular destinations
        $inspirationController = new \App\Http\Controllers\API\InspirationController();
        
        return $inspirationController->popularDestinations(
            $request->merge(['origin' => $origin])
        );
    }
}
