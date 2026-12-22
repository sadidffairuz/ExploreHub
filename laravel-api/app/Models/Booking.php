<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_code',
        'user_id',
        'destination_id',
        'activity',
        'destination_name',
        'travel_date',
        'participant_count',
        'customer_name',
        'customer_phone',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'participant_count' => 'integer',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
