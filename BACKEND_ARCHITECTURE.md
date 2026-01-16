# SkySearch Backend Architecture Documentation

## Table of Contents
1. [Project Overview](#project-overview)
2. [Technology Stack](#technology-stack)
3. [Architecture Overview](#architecture-overview)
4. [Folder Structure](#folder-structure)
5. [API Endpoints](#api-endpoints)
6. [Core Components](#core-components)
7. [Data Models](#data-models)
8. [Services Layer](#services-layer)
9. [Middleware](#middleware)
10. [Database Schema](#database-schema)
11. [Authentication & Sessions](#authentication--sessions)
12. [External Integrations](#external-integrations)
13. [Caching Strategy](#caching-strategy)
14. [Email System](#email-system)
15. [Error Handling](#error-handling)
16. [Testing Strategy](#testing-strategy)
17. [Deployment & Configuration](#deployment--configuration)

---

## Project Overview

**SkySearch Backend** is a Laravel-based RESTful API that powers the SkySearch flight booking platform. It integrates with the Amadeus API to provide real-time flight data, manages user sessions, handles bookings, and implements price alerts.

### Key Features
- **Flight Search**: Multi-date flight search with flexible date ranges
- **Airport & Airline Management**: Real-time data from Amadeus
- **User Session Management**: Anonymous user sessions with cookie-based authentication
- **Recent Search History**: Persistent search history per user
- **Price Alerts**: Email notifications when prices drop
- **Popular Destinations**: Destination inspiration based on origin
- **Location Detection**: IP-based location detection
- **Booking Confirmation**: Email-based booking confirmations

---

## Technology Stack

### Core Framework
- **Laravel 12.0** - PHP web framework
- **PHP 8.2+** - Server-side language
- **MySQL/SQLite** - Database (configurable)

### HTTP Client
- **Guzzle/HTTP Facade** - HTTP requests to Amadeus API
- **Async Requests** - Parallel API calls for multi-date searches

### Authentication
- **Laravel Auth** - User authentication system
- **Cookie-based Sessions** - Anonymous user tracking
- **Custom Middleware** - AnonymousUserSession

### Database
- **Eloquent ORM** - Object-relational mapper
- **Migrations** - Database schema management
- **Seeders** - Test data generation

### Caching
- **Laravel Cache** - Redis/Database/File cache
- **Query Result Caching** - Amadeus API responses
- **TTL-based Expiration** - Configurable cache duration

### Email
- **Laravel Mail** - Email sending system
- **Blade Templates** - HTML email templates
- **Queue Support** - Async email delivery

### Logging
- **Laravel Log** - Application logging
- **Multiple Channels** - Stack, single, error logs

---

## Architecture Overview

### High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    API Layer (Routes)                        │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │   REST API  │  │  Validation │  │   Middleware        │  │
│  │   v1/v2     │  │   Rules     │  │   (Session/Auth)    │  │
│  └─────────────┘  └─────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                  Controller Layer                             │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │ Airport     │  │ Flight      │  │ UserSession         │  │
│  │ Airline     │  │ Booking     │  │ Location            │  │
│  │ Inspiration │  │ PriceAlert  │  │ PriceGraph          │  │
│  └─────────────┘  └─────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                  Service Layer                                │
│  ┌───────────────────────────────────────────────────────┐  │
│  │              AmadeusService                            │  │
│  │  - OAuth2 Token Management                            │  │
│  │  - Flight Search (Single & Flexible)                  │  │
│  │  - Airport/Airline Lookup                             │  │
│  │  - Price History                                      │  │
│  │  - Popular Destinations                               │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                  Data Layer                                   │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │   Models    │  │   Database  │  │   Cache             │  │
│  │  (Eloquent) │  │  (Migrations)│  │  (Redis/DB/File)   │  │
│  └─────────────┘  └─────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                  External Services                            │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐  │
│  │  Amadeus    │  │  IP-API     │  │   Email Service     │  │
│  │     API     │  │   (Location)│  │   (SMTP/Log)        │  │
│  └─────────────┘  └─────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

### Design Patterns Used

1. **Service Layer Pattern** - Business logic encapsulated in services
2. **Repository Pattern** - Data access abstraction (via Eloquent)
3. **Dependency Injection** - Constructor injection for services
4. **Middleware Pattern** - Request processing pipeline
5. **Observer Pattern** - Event-driven email notifications
6. **Singleton Pattern** - API client instance management

---

## Folder Structure

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── API/
│   │   │   │   ├── AirportController.php      # Airport search
│   │   │   │   ├── AirlineController.php      # Airline lookup
│   │   │   │   ├── FlightController.php       # Flight search
│   │   │   │   ├── BookingController.php      # Booking confirmation
│   │   │   │   ├── PriceAlertController.php   # Price alerts
│   │   │   │   ├── PriceGraphController.php   # Price history
│   │   │   │   ├── InspirationController.php  # Popular destinations
│   │   │   │   ├── LocationController.php     # Location detection
│   │   │   │   └── UserSessionController.php  # Session management
│   │   │   └── Controller.php                 # Base controller
│   │   └── Middleware/
│   │       └── AnonymousUserSession.php       # Cookie-based auth
│   ├── Models/
│   │   ├── User.php                           # User model
│   │   ├── RecentSearch.php                   # Search history
│   │   └── PriceAlert.php                     # Price alerts
│   ├── Services/
│   │   └── AmadeusService.php                 # Amadeus API integration
│   └── Providers/
│       ├── AppServiceProvider.php
│       └── RouteServiceProvider.php
├── bootstrap/
│   └── app.php                                # Application bootstrap
├── config/
│   ├── amadeus.php                            # Amadeus API config
│   ├── app.php                                # App config
│   ├── database.php                           # Database config
│   ├── mail.php                               # Mail config
│   └── session.php                            # Session config
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2026_01_15_084819_create_price_histories_table.php
│   │   ├── 2026_01_15_084827_create_price_alerts_table.php
│   │   └── 2026_01_15_090000_create_recent_searches_table.php
│   └── seeders/
│       └── DatabaseSeeder.php
├── public/
│   └── index.php                              # API entry point
├── routes/
│   └── api.php                                # API route definitions
├── resources/
│   └── views/
│       └── emails/
│           ├── booking_confirmation.blade.php
│           └── price_alert_confirmation.blade.php
├── storage/
│   ├── app/
│   ├── framework/
│   └── logs/
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env.example
├── composer.json
├── phpunit.xml
└── README.md
```

---

## API Endpoints

All endpoints are prefixed with `/api/v1` and require the `anonymous.session` middleware.

### Airports
**GET /api/v1/airports**
- **Purpose**: Search airports by keyword
- **Parameters**:
  - `query` (required, min 2 chars) - Search term
  - `countryCode` (optional, 2 chars) - Filter by country
- **Response**: Array of airport objects with code, name, city, country
- **Example**: `GET /api/v1/airports?query=Frankfurt`

### Airlines
**GET /api/v1/airlines**
- **Purpose**: Get airline details by codes
- **Parameters**:
  - `codes` (optional) - Comma-separated airline codes
- **Response**: Array of airline objects with code and name
- **Example**: `GET /api/v1/airlines?codes=UA,AA,DL`

### Flights
**GET /api/v1/flights/search**
- **Purpose**: Search flights with flexible date range
- **Parameters**:
  - `origin` (required, 3 chars) - Departure airport code
  - `destination` (required, 3 chars) - Arrival airport code
  - `departure_date` (required, Y-m-d) - Base departure date
  - `return_date` (optional, Y-m-d) - Return date
  - `adults` (optional, 1-9) - Number of adults (default: 1)
  - `children` (optional, 0-8) - Number of children (default: 0)
  - `travel_class` (optional) - ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
  - `price_min` (optional) - Minimum price filter
  - `price_max` (optional) - Maximum price filter
  - `stops` (optional) - Array of: direct, 1, 2+
  - `airlines` (optional) - Comma-separated airline codes
- **Response**: Array of flight objects (7-day range: 3 days before + 3 days after)
- **Example**: `GET /api/v1/flights/search?origin=FRA&destination=JFK&departure_date=2025-02-15`

**GET /api/v1/flights/{id}**
- **Purpose**: Get flight details by ID
- **Response**: Single flight object

### Price Graph
**GET /api/v1/prices/history**
- **Purpose**: Get price history for a route
- **Parameters**:
  - `origin` (required, 3 chars)
  - `destination` (required, 3 chars)
- **Response**: Array of price points with date, price, currency
- **Example**: `GET /api/v1/prices/history?origin=FRA&destination=JFK`

### Bookings
**POST /api/v1/bookings**
- **Purpose**: Create booking and send confirmation email
- **Body**:
  ```json
  {
    "email": "user@example.com",
    "flight_id": "ABC123",
    "origin_code": "FRA",
    "destination_code": "JFK",
    "departure_date": "2025-02-15",
    "return_date": "2025-02-22",
    "price": 489.00,
    "currency": "USD",
    "airline": "United Airlines",
    "flight_number": "UA 123"
  }
  ```
- **Response**: Booking reference number

### Price Alerts
**POST /api/v1/price-alerts**
- **Purpose**: Create price alert
- **Body**:
  ```json
  {
    "email": "user@example.com",
    "origin_code": "FRA",
    "destination_code": "JFK",
    "departure_date": "2025-02-15",
    "return_date": "2025-02-22",
    "target_price": 400.00,
    "currency": "USD"
  }
  ```
- **Response**: Success message, confirmation email sent

### Inspiration
**GET /api/v1/inspiration/popular-destinations**
- **Purpose**: Get popular destinations from specific origin
- **Parameters**:
  - `origin` (required, 3 chars)
  - `currency` (optional, 3 chars) - Default: USD
  - `maxPrice` (optional) - Default: 500
  - `limit` (optional, 1-20) - Default: 12
- **Response**: Array of destination objects with city, country, price, image

**GET /api/v1/inspiration/popular-destinations/auto**
- **Purpose**: Get popular destinations with auto-detected origin
- **Parameters**: Same as above, but origin is detected from IP
- **Response**: Same as above

### Location
**GET /api/v1/location/detect**
- **Purpose**: Detect user location from IP address
- **Response**: Location object with IP, country, city, airport, coordinates
- **Fallback**: Frankfurt (FRA) for local development

**GET /api/v1/location/popular-destinations**
- **Purpose**: Get popular destinations from detected location
- **Response**: Same as inspiration endpoint

### User Session
**GET /api/v1/session**
- **Purpose**: Get session data (recent searches, location)
- **Response**: User session object

**POST /api/v1/session/location**
- **Purpose**: Store user location in session
- **Body**: Location object
- **Response**: Success message

**POST /api/v1/session/recent-search**
- **Purpose**: Store recent search
- **Body**:
  ```json
  {
    "origin": {"code": "FRA", "name": "...", "city": "...", "country": "..."},
    "destination": {"code": "JFK", "name": "...", "city": "...", "country": "..."},
    "departureDate": "2025-02-15",
    "returnDate": "2025-02-22"
  }
  ```
- **Response**: Updated recent searches array

**GET /api/v1/session/recent-searches**
- **Purpose**: Get recent searches
- **Response**: Array of recent search objects

**DELETE /api/v1/session/recent-searches**
- **Purpose**: Clear all recent searches
- **Response**: Success message

---

## Core Components

### 1. AmadeusService (`app/Services/AmadeusService.php`)

**Purpose**: Central service for all Amadeus API interactions

**Key Methods**:
- `getAccessToken()` - OAuth2 token management with caching (1700s TTL)
- `searchAirports()` - Airport/city search with keyword and country filtering
- `searchFlights()` - Single-date flight search
- `searchFlexibleFlights()` - **Super Dataset** - 7-day range search (3 days before + 3 days after)
- `getPriceHistory()` - Historical price data for route
- `getAirlines()` - Airline details by codes
- `getPopularDestinations()` - Destination inspiration from origin

**Features**:
- **Token Caching**: OAuth2 token cached for 28 minutes (1700s)
- **Response Caching**: All API responses cached (5 minutes default)
- **Parallel Requests**: Uses `Utils::unwrap()` for async batch requests
- **Error Handling**: Graceful fallbacks and logging
- **Data Normalization**: Converts Amadeus format to application format

**Super Dataset Implementation**:
```php
// 7 parallel requests for 7 days
for ($i = -3; $i <= 3; $i++) {
    $date = (clone $baseDate)->modify("$i days")->format('Y-m-d');
    $promises[$date] = Http::async()->get(...);
}

// Execute all in parallel
$responses = Utils::unwrap($promises);
```

### 2. AnonymousUserSession Middleware

**Purpose**: Automatic user session management without registration

**Flow**:
1. Check for `anonymous_user_id` cookie
2. If not found:
   - Generate UUID
   - Create anonymous user in database
   - Authenticate user
   - Set 30-day cookie
3. If found:
   - Load user from database
   - Authenticate user
4. Store user ID in request for controllers

**Benefits**:
- No user registration required
- Persistent sessions across visits
- Full access to user-specific features (search history, alerts)

### 3. UserSessionController

**Purpose**: Manage user session data

**Features**:
- Store/retrieve recent searches (max 10)
- Store/retrieve location data
- Clear search history
- All operations tied to anonymous user

**Database Operations**:
- Recent searches stored in `recent_searches` table
- Location stored in `users.location_data` (JSON)

### 4. FlightController

**Purpose**: Flight search with flexible date ranges

**Key Feature**: `searchFlexibleFlights()` method
- Accepts single departure date
- Automatically searches ±3 days around it
- Returns 7 days of flight data
- Frontend uses this for price graph and date selection

**Filtering**:
- Server-side filtering for price, stops, airlines
- Applied after fetching super dataset

---

## Data Models

### User Model (`app/Models/User.php`)

**Table**: `users`

**Attributes**:
- `id` - Primary key
- `name` - User name (default: "Anonymous User")
- `email` - Email (nullable, for authenticated users)
- `password` - Hashed password (nullable)
- `is_anonymous` - Boolean flag
- `anonymous_id` - UUID for cookie tracking
- `location_data` - JSON array of location info
- `remember_token` - For "remember me" functionality
- `created_at`, `updated_at` - Timestamps

**Relationships**:
- `recentSearches()` - HasMany
- `priceAlerts()` - HasMany

**Casts**:
- `is_anonymous` → boolean
- `location_data` → array

### RecentSearch Model (`app/Models/RecentSearch.php`)

**Table**: `recent_searches`

**Attributes**:
- `id` - Primary key
- `user_id` - Foreign key to users
- `origin_code`, `origin_name`, `origin_city`, `origin_country`
- `destination_code`, `destination_name`, `destination_city`, `destination_country`
- `departure_date` - Date
- `return_date` - Date (nullable)
- `created_at`, `updated_at` - Timestamps

**Relationships**:
- `user()` - BelongsTo

**Indexes**:
- `['user_id', 'created_at']` - For efficient retrieval

### PriceAlert Model (`app/Models/PriceAlert.php`)

**Table**: `price_alerts`

**Attributes**:
- `id` - Primary key
- `user_id` - Foreign key to users
- `email` - Email for notifications
- `origin_code`, `destination_code`
- `departure_date`, `return_date` (nullable)
- `target_price` - Decimal(10,2)
- `currency` - String(3)
- `active` - Boolean (default: true)
- `created_at`, `updated_at` - Timestamps

**Relationships**:
- `user()` - BelongsTo

**Indexes**:
- `['user_id', 'created_at']`

---

## Services Layer

### AmadeusService

**Constructor Dependencies**:
- `config('amadeus.client_id')` - API key
- `config('amadeus.client_secret')` - API secret
- `config('amadeus.base_url')` - Base URL (default: test.api.amadeus.com)
- `config('amadeus.cache_ttl')` - Cache duration (default: 300s)

**Token Management**:
```php
public function getAccessToken(): string
{
    return Cache::remember('amadeus_token', 1700, function () {
        $response = Http::withBasicAuth($this->clientId, $this->clientSecret)
            ->asForm()
            ->post("{$this->baseUrl}/v1/security/oauth2/token", [
                'grant_type' => 'client_credentials',
            ]);
        return $response->json('access_token');
    });
}
```

**Flexible Flight Search**:
```php
public function searchFlexibleFlights(array $params): array
{
    // 7 parallel requests for ±3 days
    $promises = [];
    for ($i = -3; $i <= 3; $i++) {
        $date = (clone $baseDate)->modify("$i days")->format('Y-m-d');
        $promises[$date] = Http::async()->get(...);
    }
    
    // Execute all in parallel
    $responses = Utils::unwrap($promises);
    
    // Normalize and return
    return $this->normalizeFlightData($allFlights, $dictionaries);
}
```

**Data Normalization**:
- Converts Amadeus flight format to application format
- Calculates stops, duration, CO2 emissions
- Determines tags (best, cheapest, fastest, eco)
- Maps airline codes to names

---

## Middleware

### AnonymousUserSession

**Purpose**: Automatic authentication for anonymous users

**Implementation**:
```php
public function handle(Request $request, Closure $next)
{
    $anonymousUserId = $request->cookie('anonymous_user_id');
    
    if (!$anonymousUserId) {
        $anonymousUserId = Str::uuid()->toString();
        $user = User::create([...]);
        Auth::login($user);
        
        $response = $next($request);
        $response->cookie('anonymous_user_id', $anonymousUserId, 60*24*30);
        return $response;
    }
    
    $user = User::where('anonymous_id', $anonymousUserId)->first();
    Auth::login($user);
    
    return $next($request);
}
```

**Applied To**: All API routes in `routes/api.php`

**Benefits**:
- Seamless user experience
- No registration friction
- Full feature access
- 30-day persistence

---

## Database Schema

### Users Table
```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    password VARCHAR(255),
    is_anonymous BOOLEAN DEFAULT false,
    anonymous_id VARCHAR(255),
    location_data JSON,
    remember_token VARCHAR(100),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

CREATE INDEX idx_users_anonymous_id ON users(anonymous_id);
CREATE INDEX idx_users_email ON users(email);
```

### Recent Searches Table
```sql
CREATE TABLE recent_searches (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT,
    origin_code VARCHAR(3),
    origin_name VARCHAR(255),
    origin_city VARCHAR(255),
    origin_country VARCHAR(255),
    destination_code VARCHAR(3),
    destination_name VARCHAR(255),
    destination_city VARCHAR(255),
    destination_country VARCHAR(255),
    departure_date DATE,
    return_date DATE NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_recent_searches_user_created ON recent_searches(user_id, created_at);
```

### Price Alerts Table
```sql
CREATE TABLE price_alerts (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT,
    email VARCHAR(255),
    origin_code VARCHAR(3),
    destination_code VARCHAR(3),
    departure_date DATE,
    return_date DATE NULL,
    target_price DECIMAL(10,2),
    currency VARCHAR(3),
    active BOOLEAN DEFAULT true,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_price_alerts_user_created ON price_alerts(user_id, created_at);
```

---

## Authentication & Sessions

### Anonymous Authentication Flow

```
1. User visits site
   ↓
2. Middleware checks for cookie
   ↓
3. No cookie → Create anonymous user
   ↓
4. Set 30-day cookie
   ↓
5. Authenticate user
   ↓
6. User has full session access
```

### Session Data
- **Cookie**: `anonymous_user_id` (30 days)
- **Database**: User record with `is_anonymous=true`
- **Auth State**: Laravel Auth facade
- **Access**: All user-specific features

### Security Considerations
- UUID for anonymous IDs (not sequential)
- No sensitive data stored
- Cookie is `httpOnly`, `secure` (production)
- Session timeout: 120 minutes (configurable)

---

## External Integrations

### Amadeus API

**Base URL**: `https://test.api.amadeus.com` (configurable)

**Endpoints Used**:
1. **OAuth2 Token** - `/v1/security/oauth2/token`
   - Authentication: Basic Auth (client_id, client_secret)
   - Grant type: client_credentials

2. **Airport Search** - `/v1/reference-data/locations`
   - Parameters: subType=AIRPORT, keyword, countryCode

3. **Flight Offers** - `/v2/shopping/flight-offers`
   - Parameters: origin, destination, date, adults, travelClass

4. **Flight Destinations** - `/v1/shopping/flight-destinations`
   - Parameters: origin, currency, maxPrice

5. **Price History** - `/v1/shopping/flight-dates`
   - Parameters: origin, destination

6. **Airlines** - `/v1/reference-data/airlines`
   - Parameters: airlineCodes

**Rate Limits**: Handled via:
- Response caching (5 minutes)
- Parallel request batching
- Error handling with fallbacks

### IP Geolocation API

**Service**: `http://ip-api.com/json/{ip}`

**Fields**: `countryCode,country,city,regionName,zip,lat,lon,isp,query`

**Usage**: LocationController detects user location for:
- Default origin for popular destinations
- Personalized experience

**Fallback**: Frankfurt (FRA) for local development

### Email Service

**Laravel Mail Configuration**:
- Mailer: SMTP (production) / Log (development)
- From: `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
- Templates: Blade files in `resources/views/emails/`

**Email Types**:
1. **Booking Confirmation** - Sent after booking
2. **Price Alert Confirmation** - Sent after alert creation

---

## Caching Strategy

### Cache Drivers
- **Development**: File cache
- **Production**: Redis or Database

### Cached Data

1. **Amadeus OAuth Token** (1700s / 28 minutes)
   - Key: `amadeus_token`
   - Prevents frequent token requests

2. **Airport Search Results** (300s / 5 minutes)
   - Key: `airports_{keyword}_{countryCode}`
   - Reduces API calls for common searches

3. **Flight Search Results** (300s / 5 minutes)
   - Key: `flights_{md5(params)}`
   - Speeds up repeated searches

4. **Flexible Flight Search** (300s / 5 minutes)
   - Key: `flexible_flights_{md5(params)}`
   - **Super Dataset** caching

5. **Airline Details** (300s / 5 minutes)
   - Key: `airlines_{code1}_{code2}...`
   - Batch lookup caching

6. **Popular Destinations** (43200s / 12 hours)
   - Key: `popular_destinations_{origin}_{currency}_{maxPrice}`
   - Long cache for inspiration data

7. **Destination Info** (604800s / 7 days)
   - Key: `destination_info_{airportCode}`
   - City/country name caching

8. **Price History** (300s / 5 minutes)
   - Key: `price_history_{origin}_{destination}`
   - Historical data caching

### Cache Clearing
```bash
# Clear all cache
php artisan cache:clear

# Clear specific cache
php artisan cache:forget amadeus_token
```

---

## Email System

### Configuration
```php
// config/mail.php
'mailers' => [
    'smtp' => [...],
    'log' => [
        'transport' => 'log',
    ],
],
```

### Templates

**1. Booking Confirmation** (`resources/views/emails/booking_confirmation.blade.php`)
- Shows booking reference
- Flight details (route, dates, price)
- Airline information
- Professional styling with green theme

**2. Price Alert Confirmation** (`resources/views/emails/price_alert_confirmation.blade.php`)
- Shows target price
- Route details
- How it works explanation
- Blue theme with info box

### Sending Logic
```php
try {
    Mail::send('emails.booking_confirmation', $data, function ($message) use ($request) {
        $message->to($request->email)
                ->subject('Flight Booking Confirmation');
        $message->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
    });
} catch (\Exception $e) {
    Log::error('Email failed', ['error' => $e->getMessage()]);
    // Don't fail the request
}
```

### Queue Support
Emails can be queued for better performance:
```php
Mail::to($email)->queue(new BookingConfirmation($data));
```

---

## Error Handling

### Global Error Handling
Laravel's built-in exception handler catches and formats errors.

### API Error Responses
```json
{
    "success": false,
    "message": "Error description here"
}
```

### Specific Error Scenarios

**1. Amadeus API Failures**
- Logged to storage/logs/laravel.log
- Return empty array or fallback data
- User sees "No flights found" instead of error

**2. Authentication Failures**
- Status: 401 Unauthorized
- Message: "User not authenticated"

**3. Validation Failures**
- Status: 422 Unprocessable Entity
- Message: Validation errors

**4. Rate Limiting**
- Not implemented (handled by caching)

### Logging
```php
Log::error('Amadeus flight search failed', [
    'response' => $response->body(),
    'params' => $params,
]);
```

**Log Channels**:
- `stack` - All channels
- `single` - Single file
- `error` - Error only

---

## Testing Strategy

### PHPUnit Configuration
```xml
<!-- phpunit.xml -->
<phpunit>
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">./tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory suffix="Test.php">./tests/Feature</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

### Test Structure

**Unit Tests** (`tests/Unit/`)
- Service layer tests
- Helper function tests
- Model tests

**Feature Tests** (`tests/Feature/`)
- API endpoint tests
- Controller tests
- Middleware tests

### Example Tests
```php
// Feature test for flight search
public function test_flight_search_returns_flexible_dates()
{
    $response = $this->get('/api/v1/flights/search?origin=FRA&destination=JFK&departure_date=2025-02-15');
    
    $response->assertStatus(200);
    $response->assertJsonStructure(['success', 'data']);
    $this->assertCount(7, $response->json('data')); // 7 days
}

// Unit test for AmadeusService
public function test_token_caching()
{
    $service = new AmadeusService();
    
    // First call - hits API
    $token1 = $service->getAccessToken();
    
    // Second call - from cache
    $token2 = $service->getAccessToken();
    
    $this->assertEquals($token1, $token2);
}
```

### Running Tests
```bash
# All tests
php artisan test

# Unit only
php artisan test --testsuite=Unit

# Feature only
php artisan test --testsuite=Feature

# Specific test
php artisan test --filter=FlightControllerTest
```

---

## Deployment & Configuration

### Environment Variables (`.env.example`)
```env
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=backend
DB_USERNAME=root
DB_PASSWORD=

# Amadeus API
AMADEUS_API_KEY=your_key_here
AMADEUS_API_SECRET=your_secret_here
AMADEUS_BASE_URL=https://test.api.amadeus.com
AMADEUS_CACHE_TTL=300

# Mail
MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# Session
SESSION_DRIVER=database
SESSION_LIFETIME=120
```

### Setup Commands
```bash
# Install dependencies
composer install

# Generate app key
php artisan key:generate

# Create database
touch database/database.sqlite  # or configure MySQL

# Run migrations
php artisan migrate

# Start server
php artisan serve
```

### Production Deployment
```bash
# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Queue workers (for emails)
php artisan queue:work --tries=3
```

### Docker (Optional)
```dockerfile
FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    libzip-dev \
    unzip \
    && docker-php-ext-install zip pdo pdo_mysql

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www
COPY . .

RUN composer install --no-dev --optimize-autoloader
RUN php artisan key:generate
RUN php artisan config:cache

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0"]
```

---

## Performance Optimizations

### 1. Parallel API Requests
```php
// Instead of sequential requests
foreach ($dates as $date) {
    $response = Http::get(...); // Slow
}

// Use parallel requests
$promises = [];
foreach ($dates as $date) {
    $promises[$date] = Http::async()->get(...);
}
$responses = Utils::unwrap($promises); // Fast
```

### 2. Aggressive Caching
- OAuth token: 28 minutes
- Flight data: 5 minutes
- Popular destinations: 12 hours
- Destination info: 7 days

### 3. Database Indexes
- `users.anonymous_id` - Quick session lookup
- `recent_searches.user_id, created_at` - Fast history retrieval
- `price_alerts.user_id, created_at` - Efficient alert management

### 4. Eager Loading
```php
// Avoid N+1 queries
$user->recentSearches()->with('user')->get();
```

### 5. Response Size Optimization
- Limit popular destinations to 12 items
- Limit recent searches to 10 items
- Paginate large result sets if needed

---

## Security Considerations

### 1. API Credentials
- Stored in `.env` file
- Never committed to git
- Accessed via config helper

### 2. Input Validation
- All inputs validated in controllers
- Type checking, length limits, format rules
- Prevents SQL injection, XSS

### 3. SQL Injection
- Eloquent ORM uses parameterized queries
- No raw SQL in application

### 4. CSRF Protection
- Disabled for API routes (stateless)
- Token-based auth not needed (cookie-based)

### 5. Rate Limiting
- Not implemented (caching provides protection)
- Could add Laravel throttle middleware if needed

### 6. CORS
- Configured in `config/cors.php`
- Allow specific origins in production

---

## Future Enhancements

### Short-term
1. **Price Alert Monitoring** - Cron job to check prices
2. **Email Queue** - Use Redis for async email delivery
3. **Booking Model** - Store bookings in database
4. **User Authentication** - Social login (Google, Facebook)

### Medium-term
1. **Multi-language Support** - i18n for emails and responses
2. **Advanced Filters** - Layover duration, aircraft type
3. **Price Prediction** - ML model for price trends
4. **Notification System** - Push notifications

### Long-term
1. **Hotel Integration** - Amadeus hotel API
2. **Car Rentals** - Ground transportation
3. **Package Deals** - Flight + Hotel bundles
4. **Mobile App** - Push notification support

---

## Troubleshooting

### Common Issues

**1. Amadeus API Authentication Failed**
- Check `AMADEUS_API_KEY` and `AMADEUS_API_SECRET` in `.env`
- Verify API credentials in Amadeus developer portal
- Check if using test vs production credentials

**2. Database Connection Error**
- Verify `DB_` variables in `.env`
- Check database server is running
- Run `php artisan migrate` to create tables

**3. Cache Not Working**
- Clear cache: `php artisan cache:clear`
- Check cache driver in `.env` (`CACHE_DRIVER`)
- Verify cache permissions

**4. Emails Not Sending**
- Check `MAIL_` variables in `.env`
- For development, use `MAIL_MAILER=log` to see emails in logs
- Check storage/logs/laravel.log for errors

**5. CORS Errors**
- Update `config/cors.php` with allowed origins
- Check browser console for specific error
- Ensure API is served from same domain or configured origin

### Debug Mode
```env
APP_DEBUG=true
```

**Warning**: Never use debug mode in production!

### Log Files
- Application logs: `storage/logs/laravel.log`
- Web server logs: `/var/log/nginx/error.log` (Nginx) or Apache logs

---

## Conclusion

The SkySearch backend is a robust, scalable Laravel application that provides:

- **Real-time flight data** via Amadeus API integration
- **Flexible search capabilities** with 7-day super dataset
- **Seamless user experience** through anonymous sessions
- **Email notifications** for bookings and price alerts
- **Performance optimization** through caching and parallel requests
- **Security** through validation, authentication, and proper credential management

The architecture follows Laravel best practices with clear separation of concerns, making it maintainable and extensible for future features.

---

**Document Version**: 1.0  
**Last Updated**: 2026-01-16  
**Author**: Cline AI Assistant  
**Project**: SkySearch Backend API
