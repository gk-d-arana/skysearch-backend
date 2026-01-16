<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AmadeusService;
use Illuminate\Http\Request;

class AirportController extends Controller
{
    protected $amadeus;

    public function __construct(AmadeusService $amadeus)
    {
        $this->amadeus = $amadeus;
    }

    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:2',
            'countryCode' => 'sometimes|string|size:2',
        ]);

        try {
            $results = $this->amadeus->searchAirports(
                $request->query('query'),
                $request->query('countryCode')
            );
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
