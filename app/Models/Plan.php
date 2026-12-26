<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'code',
        'name',
        'price_cents',
        'duration_days',
        'publication_limit',
        'extra_slots',
        'featured_slots',
        'includes_verified_badge',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'duration_days' => 'integer',
            'publication_limit' => 'integer',
            'extra_slots' => 'integer',
            'featured_slots' => 'integer',
            'includes_verified_badge' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Purchase, $this> */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }
}
