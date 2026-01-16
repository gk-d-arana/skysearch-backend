<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AmadeusService;
use Illuminate\Http\Request;

class PriceGraphController extends Controller
{
    protected $amadeus;

    public function __construct(AmadeusService $amadeus)
    {
        $this->amadeus = $amadeus;
    }

    public function history(Request $request)
    {
        $request->validate([
            'origin' => 'required|string|size:3',
            'destination' => 'required|string|size:3',
        ]);

        try {
            $data = $this->amadeus->getPriceHistory(
                $request->origin,
                $request->destination
            );

            // Return empty array if no data found (no mock data)
            if (empty($data)) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    protected function generateMockPriceHistory($origin, $destination)
    {
        $baseDate = now()->startOfDay();
        $points = [];

        for ($i = 0; $i < 30; $i++) {
            $date = $baseDate->copy()->addDays($i);
            $basePrice = 400;
            $variation = sin($i * 0.5) * 100 + rand(-50, 50);
            $weekendPremium = in_array($date->dayOfWeek, [0, 6]) ? 50 : 0;

            $points[] = [
                'date' => $date->format('Y-m-d'),
                'price' => round($basePrice + $variation + $weekendPremium),
                'currency' => 'USD',
                'isSelected' => $i === 14,
            ];
        }

        return $points;
    }
}
