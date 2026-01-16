<?php

use Illuminate\Support\Facades\Route;

// Serve static assets from dist folder
Route::get('/assets/{file}', function ($file) {
    $path = public_path('dist/assets/' . $file);
    if (!file_exists($path)) {
        abort(404);
    }
    
    $mimeType = mime_content_type($path);
    return response(file_get_contents($path))
        ->header('Content-Type', $mimeType)
        ->header('Cache-Control', 'public, max-age=31536000');
});

// Serve React app for all other routes except API routes
Route::get('/{any?}', function () {
    return file_get_contents(public_path('dist/index.html'));
})->where('any', '^(?!api|v1|assets).*');
