<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OwnerProfile extends Model
{
    /** @return HasOne<OwnerDocument, $this> */
    public function latestDocument(): HasOne
    {
        return $this->hasOne(OwnerDocument::class)->latestOfMany('revision');
    }

    protected $fillable = [
        'user_id',
        'whatsapp_number',
    ];

    protected $hidden = [
        'whatsapp_number',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OwnerDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(OwnerDocument::class);
    }

    /** @return HasMany<Property, $this> */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /** @return HasMany<Purchase, $this> */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /** @return HasManyThrough<OwnerBenefit, Purchase, $this> */
    public function benefits(): HasManyThrough
    {
        return $this->hasManyThrough(OwnerBenefit::class, Purchase::class);
    }
}
