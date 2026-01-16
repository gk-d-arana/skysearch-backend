<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\PriceAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class PriceAlertController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'origin_code' => 'required|string|size:3',
            'destination_code' => 'required|string|size:3',
            'departure_date' => 'required|date',
            'return_date' => 'sometimes|date|after:departure_date',
            'target_price' => 'required|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
        ]);

        $user = $request->user();
        
        // Handle case where user is not authenticated
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated',
            ], 401);
        }
        
        $alert = PriceAlert::create([
            'user_id' => $user->id,
            'email' => $request->email,
            'origin_code' => $request->origin_code,
            'destination_code' => $request->destination_code,
            'departure_date' => $request->departure_date,
            'return_date' => $request->return_date ?? null,
            'target_price' => $request->target_price,
            'currency' => $request->currency ?? 'USD',
        ]);

        // Send confirmation email
        try {
            $data = [
                'email' => $request->email,
                'origin_code' => $request->origin_code,
                'destination_code' => $request->destination_code,
                'departure_date' => $request->departure_date,
                'return_date' => $request->return_date ?? null,
                'target_price' => $request->target_price,
                'currency' => $request->currency ?? 'USD',
            ];

            Mail::send('emails.price_alert_confirmation', $data, function ($message) use ($request) {
                $message->to($request->email)
                        ->subject('Price Alert Created Successfully');
                $message->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
            });

            Log::info('Price alert confirmation email sent', [
                'email' => $request->email,
                'origin' => $request->origin_code,
                'destination' => $request->destination_code,
                'target_price' => $request->target_price,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send price alert email', [
                'error' => $e->getMessage(),
                'email' => $request->email,
            ]);
            // Don't fail the request if email fails
        }

        return response()->json([
            'success' => true,
            'message' => 'Price alert created successfully',
            'data' => $alert,
        ], 201);
    }
}
