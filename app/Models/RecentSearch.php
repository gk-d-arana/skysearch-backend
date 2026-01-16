<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecentSearch extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'origin_code',
        'origin_name',
        'origin_city',
        'origin_country',
        'destination_code',
        'destination_name',
        'destination_city',
        'destination_country',
        'departure_date',
        'return_date',
    ];

    protected $casts = [
        'departure_date' => 'date',
        'return_date' => 'date',
    ];

    /**
     * Get the user that owns the recent search.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
