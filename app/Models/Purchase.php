<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property PurchaseStatus $status
 * @property array<string, mixed> $contracted_terms
 * @property CarbonImmutable|null $confirmed_at
 */
class Purchase extends Model
{
    protected $fillable = [
        'owner_profile_id',
        'plan_id',
        'reference',
        'idempotency_key',
        'unit_price_cents',
        'quantity',
        'currency',
        'contracted_terms',
        'status',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_cents' => 'integer',
            'quantity' => 'integer',
            'contracted_terms' => 'array',
            'status' => PurchaseStatus::class,
            'confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<OwnerProfile, $this> */
    public function ownerProfile(): BelongsTo
    {
        return $this->belongsTo(OwnerProfile::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<OwnerBenefit, $this> */
    public function benefits(): HasMany
    {
        return $this->hasMany(OwnerBenefit::class);
    }
}
