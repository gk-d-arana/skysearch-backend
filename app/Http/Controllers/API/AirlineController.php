<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AmadeusService;
use Illuminate\Http\Request;

class AirlineController extends Controller
{
    protected $amadeus;

    public function __construct(AmadeusService $amadeus)
    {
        $this->amadeus = $amadeus;
    }

    public function index(Request $request)
    {
        $codes = $request->query('codes');
        
        if (!$codes) {
            // Return all airlines from our mock data
            return response()->json([
                'success' => true,
                'data' => [
                    ['code' => 'UA', 'name' => 'United Airlines'],
                    ['code' => 'AA', 'name' => 'American Airlines'],
                    ['code' => 'DL', 'name' => 'Delta Air Lines'],
                    ['code' => 'BA', 'name' => 'British Airways'],
                    ['code' => 'LH', 'name' => 'Lufthansa'],
                    ['code' => 'AF', 'name' => 'Air France'],
                    ['code' => 'EK', 'name' => 'Emirates'],
                    ['code' => 'SQ', 'name' => 'Singapore Airlines'],
                ],
            ]);
        }

        try {
            $airlineCodes = explode(',', $codes);
            $results = $this->amadeus->getAirlines($airlineCodes);

            return response()->json([
                'success' => true,
                'data' => $results,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
