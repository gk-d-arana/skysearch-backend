<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AirportController;
use App\Http\Controllers\API\FlightController;
use App\Http\Controllers\API\PriceGraphController;
use App\Http\Controllers\API\AirlineController;
use App\Http\Controllers\API\PriceAlertController;
use App\Http\Controllers\API\BookingController;
use App\Http\Controllers\API\InspirationController;
use App\Http\Controllers\API\LocationController;
use App\Http\Controllers\API\UserSessionController;

Route::prefix('v1')->middleware('anonymous.session')->group(function () {
    // Airports
    Route::get('/airports', [AirportController::class, 'search']);
    
    // Airlines
    Route::get('/airlines', [AirlineController::class, 'index']);
    
    // Flights
    Route::get('/flights/search', [FlightController::class, 'search']);
    Route::get('/flights/{id}', [FlightController::class, 'show']);
    
    // Price Graph
    Route::get('/prices/history', [PriceGraphController::class, 'history']);
    
    // Bookings
    Route::post('/bookings', [BookingController::class, 'store']);
    
    // Price Alerts
    Route::post('/price-alerts', [PriceAlertController::class, 'store']);
    
    // Inspiration / Popular Destinations
    Route::get('/inspiration/popular-destinations', [InspirationController::class, 'popularDestinations']);
    Route::get('/inspiration/popular-destinations/auto', [InspirationController::class, 'popularDestinationsAuto']);
    
    // Location Detection
    Route::get('/location/detect', [LocationController::class, 'detectLocation']);
    Route::get('/location/popular-destinations', [LocationController::class, 'popularDestinationsForLocation']);
    
    // User Session
    Route::get('/session', [UserSessionController::class, 'getSession']);
    Route::post('/session/location', [UserSessionController::class, 'storeLocation']);
    Route::post('/session/recent-search', [UserSessionController::class, 'storeRecentSearch']);
    Route::get('/session/recent-searches', [UserSessionController::class, 'getRecentSearches']);
    Route::delete('/session/recent-searches', [UserSessionController::class, 'clearRecentSearches']);
});
