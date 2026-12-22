<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destination extends Model
{
    use HasFactory;

    protected $fillable = [
        'legacy_id',
        'slug',
        'title',
        'category',
        'category_label',
        'location',
        'region',
        'description',
        'price_estimate',
        'duration',
        'difficulty',
        'image_path',
        'rating',
        'reviews_count',
        'facilities',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'price_estimate' => 'integer',
            'rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'facilities' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
