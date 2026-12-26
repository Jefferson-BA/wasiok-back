<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeaturedListing extends Model
{
    protected $fillable = [
        'listing_id',
        'owner_benefit_id',
    ];

    /** @return BelongsTo<Listing, $this> */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** @return BelongsTo<OwnerBenefit, $this> */
    public function ownerBenefit(): BelongsTo
    {
        return $this->belongsTo(OwnerBenefit::class);
    }
}
