<?php

namespace App\Models;

use App\Enums\ListingStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property ListingStatus $status
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $availability_confirmed_at
 * @property CarbonImmutable|null $reminder_due_at
 * @property CarbonImmutable|null $reminder_sent_at
 * @property CarbonImmutable|null $expires_at
 */
class Listing extends Model
{
    protected $fillable = [
        'room_id',
        'title',
        'description',
        'monthly_rent_cents',
        'status',
        'pause_reason',
        'retention_priority',
        'published_at',
        'availability_confirmed_at',
        'reminder_due_at',
        'reminder_sent_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ListingStatus::class,
            'monthly_rent_cents' => 'integer',
            'published_at' => 'immutable_datetime',
            'availability_confirmed_at' => 'immutable_datetime',
            'reminder_due_at' => 'immutable_datetime',
            'reminder_sent_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeOwnedBy(Builder $query, int $ownerId): void
    {
        $query->whereHas('room.property', fn ($property) => $property->where('owner_profile_id', $ownerId));
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return HasMany<ListingPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ListingPhoto::class);
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /** @return HasMany<Favorite, $this> */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    /** @return HasMany<FeaturedListing, $this> */
    public function features(): HasMany
    {
        return $this->hasMany(FeaturedListing::class);
    }

    /** @return HasMany<Report, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /** @return HasMany<WhatsappClick, $this> */
    public function whatsappClicks(): HasMany
    {
        return $this->hasMany(WhatsappClick::class);
    }
}
