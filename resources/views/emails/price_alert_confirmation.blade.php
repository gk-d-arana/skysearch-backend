<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Price Alert Created</title>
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
        .alert-details {
            background-color: #f0fdf4;
            border: 2px solid #10b981;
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
        .target-price {
            font-size: 24px;
            font-weight: bold;
            color: #10b981;
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background-color: #f0fdf4;
            border-radius: 8px;
        }
        .footer {
            background-color: #f4f4f4;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        .info-box {
            background-color: #e0f2fe;
            border-left: 4px solid #0ea5e9;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .info-box strong {
            color: #0369a1;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔔 Price Alert Created!</h1>
        </div>
        
        <div class="content">
            <p>Dear Traveler,</p>
            <p>Your price alert has been successfully created. We'll notify you when prices drop for this route.</p>
            
            <div class="alert-details">
                <div class="detail-row">
                    <span class="detail-label">Route</span>
                    <span class="detail-value">{{ $origin_code }} → {{ $destination_code }}</span>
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
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value">{{ $email }}</span>
                </div>
            </div>
            
            <div class="target-price">
                Target Price: {{ $currency }} {{ number_format($target_price, 2) }}
            </div>
            
            <div class="info-box">
                <strong>ℹ️ How it works:</strong><br>
                We'll monitor prices for this route and send you an email notification when we find flights at or below your target price. You'll receive updates as prices change.
            </div>
            
            
            <p>Thank you for using our service!</p>
        </div>
        
        <div class="footer">
            <p>&copy; {{ date('Y') }} Flight Booking Service. All rights reserved.</p>
            <p>This is an automated email. Please do not reply.</p>
        </div>
    </div>
</body>
</html>
