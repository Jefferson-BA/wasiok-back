<?php

namespace App\Models;

use App\Enums\BenefitType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property BenefitType $type
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $revoked_at
 */
class OwnerBenefit extends Model
{
    protected $fillable = [
        'purchase_id',
        'type',
        'quantity',
        'starts_at',
        'expires_at',
        'revoked_at',
        'expiry_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => BenefitType::class,
            'quantity' => 'integer',
            'starts_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
            'expiry_notified_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Purchase, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /** @return HasOne<FeaturedListing, $this> */
    public function featuredListing(): HasOne
    {
        return $this->hasOne(FeaturedListing::class);
    }
}
