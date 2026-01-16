<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email',
        'origin_code',
        'destination_code',
        'departure_date',
        'return_date',
        'target_price',
        'currency',
        'active',
    ];

    protected $casts = [
        'departure_date' => 'date',
        'return_date' => 'date',
        'target_price' => 'decimal:2',
        'active' => 'boolean',
    ];

    /**
     * Get the user that owns the price alert.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
