<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Property extends Model
{
    /** @return HasOne<PropertyDocument, $this> */
    public function latestDocument(): HasOne
    {
        return $this->hasOne(PropertyDocument::class)->latestOfMany('revision');
    }

    protected $fillable = [
        'owner_profile_id',
        'city',
        'district',
        'public_area',
        'exact_address',
    ];

    protected $hidden = [
        'exact_address',
    ];

    /** @return BelongsTo<OwnerProfile, $this> */
    public function ownerProfile(): BelongsTo
    {
        return $this->belongsTo(OwnerProfile::class);
    }

    /** @return HasMany<Room, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /** @return HasMany<PropertyDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(PropertyDocument::class);
    }

    /** @return HasManyThrough<Listing, Room, $this> */
    public function listings(): HasManyThrough
    {
        return $this->hasManyThrough(Listing::class, Room::class);
    }
}
