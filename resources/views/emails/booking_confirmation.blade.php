<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flight Booking Confirmation</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .content {
            padding: 30px;
        }
        .booking-reference {
            background-color: #f0f7ff;
            border: 2px dashed #667eea;
            padding: 15px;
            text-align: center;
            border-radius: 8px;
            margin: 20px 0;
        }
        .booking-reference strong {
            font-size: 24px;
            color: #667eea;
            display: block;
            margin-top: 5px;
        }
        .details {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: 600;
            color: #666;
        }
        .detail-value {
            color: #333;
            text-align: right;
        }
        .price {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
            text-align: center;
            margin: 20px 0;
        }
        .footer {
            background-color: #f4f4f4;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        .button {
            display: inline-block;
            background-color: #667eea;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin: 20px 0;
        }
        .warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✈️ Booking Confirmed!</h1>
        </div>
        
        <div class="content">
            <p>Dear Traveler,</p>
            <p>Your flight booking has been confirmed. Here are your booking details:</p>
            
            <div class="booking-reference">
                <div style="font-size: 14px; color: #666;">Booking Reference</div>
                <strong>{{ $booking_reference }}</strong>
            </div>
            
            <div class="details">
                <div class="detail-row">
                    <span class="detail-label">Route</span>
                    <span class="detail-value">{{ $origin_code }} → {{ $destination_code }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Airline</span>
                    <span class="detail-value">{{ $airline }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Flight Number</span>
                    <span class="detail-value">{{ $flight_number }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Departure Date</span>
                    <span class="detail-value">{{ date('F j, Y', strtotime($departure_date)) }}</span>
                </div>
                @if($return_date)
                <div class="detail-row">
                    <span class="detail-label">Return Date</span>
                    <span class="detail-value">{{ date('F j, Y', strtotime($return_date)) }}</span>
                </div>
                @endif
            </div>
            
            <div class="price">
                Total: {{ $currency }} {{ number_format($price, 2) }}
            </div>
            
            <div class="warning">
                <strong>⚠️ Important:</strong> Please check your email inbox for payment instructions. 
                Your booking is not confirmed until payment is received.
            </div>
            
            
            
            <p>If you have any questions, please contact our customer support.</p>
            <p>Thank you for choosing our service!</p>
        </div>
        
        <div class="footer">
            <p>&copy; {{ date('Y') }} Flight Booking Service. All rights reserved.</p>
            <p>This is an automated email. Please do not reply.</p>
        </div>
    </div>
</body>
</html>
