<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AmadeusService;
use Illuminate\Http\Request;

class FlightController extends Controller
{
    protected $amadeus;

    public function __construct(AmadeusService $amadeus)
    {
        $this->amadeus = $amadeus;
    }

    public function search(Request $request)
    {
        $request->validate([
            'origin' => 'required|string|size:3',
            'destination' => 'required|string|size:3',
            'departure_date' => 'required|date_format:Y-m-d',
            'return_date' => 'sometimes|date_format:Y-m-d|after:departure_date',
            'adults' => 'sometimes|integer|min:1|max:9',
            'children' => 'sometimes|integer|min:0|max:8',
            'travel_class' => 'sometimes|in:ECONOMY,PREMIUM_ECONOMY,BUSINESS,FIRST',
        ]);

        try {
            // Use flexible search to get flights for 7 days (3 before, 3 after)
            $flights = $this->amadeus->searchFlexibleFlights($request->all());

            // Apply additional filters if provided
            if ($request->has('price_min')) {
                $flights = collect($flights)->filter(fn($f) => $f['price'] >= $request->price_min)->toArray();
            }
            if ($request->has('price_max')) {
                $flights = collect($flights)->filter(fn($f) => $f['price'] <= $request->price_max)->toArray();
            }
            if ($request->has('stops')) {
                $stops = is_array($request->stops) ? $request->stops : [$request->stops];
                $flights = collect($flights)->filter(function ($f) use ($stops) {
                    if (in_array('direct', $stops) && $f['stops'] === 0) return true;
                    if (in_array('1', $stops) && $f['stops'] === 1) return true;
                    if (in_array('2+', $stops) && $f['stops'] >= 2) return true;
                    return false;
                })->toArray();
            }
            if ($request->has('airlines')) {
                $airlines = is_array($request->airlines) ? $request->airlines : explode(',', $request->airlines);
                $flights = collect($flights)->filter(fn($f) => in_array($f['airline'], $airlines))->toArray();
            }

            return response()->json([
                'success' => true,
                'data' => $flights,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        // In real scenario, fetch from Amadeus or database
        // For now, return from our search results
        return response()->json([
            'success' => true,
            'data' => ['id' => $id, 'details' => 'Flight details here'],
        ]);
    }
}
