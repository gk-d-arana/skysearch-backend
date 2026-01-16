<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class AnonymousUserSession
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if anonymous user ID exists in cookie
        $anonymousUserId = $request->cookie('anonymous_user_id');
        
        if (!$anonymousUserId) {
            // Generate new anonymous user ID
            $anonymousUserId = Str::uuid()->toString();
            
            // Create anonymous user in database
            $user = User::create([
                'name' => 'Anonymous User',
                'is_anonymous' => true,
                'anonymous_id' => $anonymousUserId,
            ]);
            
            // Authenticate the user so $request->user() works
            Auth::login($user);
            
            // Store anonymous user ID in request
            $request->merge([
                'anonymous_user_id' => $anonymousUserId,
            ]);
            
            // Set cookie for 30 days
            $response = $next($request);
            $response->cookie('anonymous_user_id', $anonymousUserId, 60 * 24 * 30, '/', null, false, true);
            
            return $response;
        }
        
        // Find or create user by anonymous ID
        $user = User::where('anonymous_id', $anonymousUserId)->first();
        
        if (!$user) {
            // Create user if not found (shouldn't happen, but just in case)
            $user = User::create([
                'name' => 'Anonymous User',
                'is_anonymous' => true,
                'anonymous_id' => $anonymousUserId,
            ]);
        }
        
        // Authenticate the user so $request->user() works
        Auth::login($user);
        
        // Store anonymous user ID in request
        $request->merge([
            'anonymous_user_id' => $anonymousUserId,
        ]);
        
        return $next($request);
    }
}
