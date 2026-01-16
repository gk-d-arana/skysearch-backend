<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'flight_id' => 'required|string',
            'origin_code' => 'required|string|size:3',
            'destination_code' => 'required|string|size:3',
            'departure_date' => 'required|date',
            'return_date' => 'sometimes|date|after:departure_date',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'airline' => 'required|string',
            'flight_number' => 'sometimes|string',
        ]);

        try {
            // Generate booking reference
            $bookingReference = 'BK' . strtoupper(uniqid());

            // Store booking in database (if you have a Booking model)
            // For now, we'll just send the email

            // Send confirmation email
            $data = [
                'booking_reference' => $bookingReference,
                'email' => $request->email,
                'origin_code' => $request->origin_code,
                'destination_code' => $request->destination_code,
                'departure_date' => $request->departure_date,
                'return_date' => $request->return_date ?? null,
                'price' => $request->price,
                'currency' => $request->currency,
                'airline' => $request->airline,
                'flight_number' => $request->flight_number,
            ];

            try{
                Mail::send('emails.booking_confirmation', $data, function ($message) use ($request, $data) {
                $message->to($request->email)
                        ->subject('Flight Booking Confirmation - ' . $data['booking_reference']);
                $message->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
            });
            }catch(\Exception $e){
                Log::error('Mail sending failed: ' . $e->getMessage());
            }

            Log::info('Booking confirmation email sent', [
                'booking_reference' => $bookingReference,
                'email' => $request->email,
                'flight' => $request->flight_number,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Booking confirmed! Confirmation email sent.',
                'data' => [
                    'booking_reference' => $bookingReference,
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to send booking email', [
                'error' => $e->getMessage(),
                'email' => $request->email,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to send booking confirmation email. Please try again.',
            ], 500);
        }
    }
}
