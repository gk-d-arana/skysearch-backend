<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\RecentSearch;
use Illuminate\Http\Request;

class UserSessionController extends Controller
{
    /**
     * Get user session data
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSession(Request $request)
    {
        $user = $request->user();
        
        // Handle case where user is not authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }
        
        // Get recent searches from DB
        $recentSearches = $user->recentSearches()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($search) {
                return [
                    'origin' => [
                        'code' => $search->origin_code,
                        'name' => $search->origin_name,
                        'city' => $search->origin_city,
                        'country' => $search->origin_country,
                    ],
                    'destination' => [
                        'code' => $search->destination_code,
                        'name' => $search->destination_name,
                        'city' => $search->destination_city,
                        'country' => $search->destination_country,
                    ],
                    'departureDate' => $search->departure_date,
                    'returnDate' => $search->return_date,
                    'timestamp' => $search->created_at->toISOString(),
                ];
            })
            ->toArray();

        return response()->json([
            'success' => true,
            'data' => [
                'anonymousUserId' => $user->anonymous_id,
                'recentSearches' => $recentSearches,
                'location' => $user->location_data,
            ],
        ]);
    }

    /**
     * Store user location in session
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeLocation(Request $request)
    {
        $request->validate([
            'location' => 'required|array',
            'location.ip' => 'sometimes|string',
            'location.countryCode' => 'required|string',
            'location.countryName' => 'required|string',
            'location.city' => 'required|string',
            'location.region' => 'sometimes|string|nullable',
            'location.airport' => 'sometimes|string',
            'location.airportName' => 'sometimes|string',
            'location.coordinates' => 'sometimes|array|nullable',
            'location.isp' => 'sometimes|string|nullable',
            'location.isLocal' => 'sometimes|boolean',
        ]);

        $user = $request->user();
        
        // Handle case where user is not authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }
        
        // Store location in user's session data
        $user->update([
            'location_data' => $request->location,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location stored successfully',
            'data' => $request->location,
        ]);
    }

    /**
     * Store recent search
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeRecentSearch(Request $request)
    {
        $request->validate([
            'origin' => 'required|array',
            'origin.code' => 'required|string',
            'origin.name' => 'required|string',
            'origin.city' => 'required|string',
            'origin.country' => 'required|string',
            'destination' => 'required|array',
            'destination.code' => 'required|string',
            'destination.name' => 'required|string',
            'destination.city' => 'required|string',
            'destination.country' => 'required|string',
            'departureDate' => 'required|date',
            'returnDate' => 'sometimes|date',
        ]);

        $user = $request->user();
        
        // Handle case where user is not authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }
        
        // Create new search entry in DB
        $recentSearch = RecentSearch::create([
            'user_id' => $user->id,
            'origin_code' => $request->origin['code'],
            'origin_name' => $request->origin['name'],
            'origin_city' => $request->origin['city'],
            'origin_country' => $request->origin['country'],
            'destination_code' => $request->destination['code'],
            'destination_name' => $request->destination['name'],
            'destination_city' => $request->destination['city'],
            'destination_country' => $request->destination['country'],
            'departure_date' => $request->departureDate,
            'return_date' => $request->returnDate ?? null,
        ]);

        // Get recent searches (last 10)
        $recentSearches = $user->recentSearches()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($search) {
                return [
                    'origin' => [
                        'code' => $search->origin_code,
                        'name' => $search->origin_name,
                        'city' => $search->origin_city,
                        'country' => $search->origin_country,
                    ],
                    'destination' => [
                        'code' => $search->destination_code,
                        'name' => $search->destination_name,
                        'city' => $search->destination_city,
                        'country' => $search->destination_country,
                    ],
                    'departureDate' => $search->departure_date,
                    'returnDate' => $search->return_date,
                    'timestamp' => $search->created_at->toISOString(),
                ];
            })
            ->toArray();

        return response()->json([
            'success' => true,
            'message' => 'Recent search stored successfully',
            'data' => $recentSearches,
        ]);
    }

    /**
     * Get recent searches
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRecentSearches(Request $request)
    {
        $user = $request->user();
        
        // Handle case where user is not authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }
        
        $recentSearches = $user->recentSearches()
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($search) {
                return [
                    'origin' => [
                        'code' => $search->origin_code,
                        'name' => $search->origin_name,
                        'city' => $search->origin_city,
                        'country' => $search->origin_country,
                    ],
                    'destination' => [
                        'code' => $search->destination_code,
                        'name' => $search->destination_name,
                        'city' => $search->destination_city,
                        'country' => $search->destination_country,
                    ],
                    'departureDate' => $search->departure_date,
                    'returnDate' => $search->return_date,
                    'timestamp' => $search->created_at->toISOString(),
                ];
            })
            ->toArray();

        return response()->json([
            'success' => true,
            'data' => $recentSearches,
        ]);
    }

    /**
     * Clear recent searches
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clearRecentSearches(Request $request)
    {
        $user = $request->user();
        
        // Handle case where user is not authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }
        
        $user->recentSearches()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Recent searches cleared successfully',
        ]);
    }
}
