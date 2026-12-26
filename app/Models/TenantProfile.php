<?php

namespace App\Models;

use App\Enums\TenantSubtype;
use App\Enums\UniversityConfirmationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property TenantSubtype $subtype
 * @property UniversityConfirmationStatus $university_confirmation_status
 */
class TenantProfile extends Model
{
    protected $fillable = [
        'user_id',
        'subtype',
        'university_domain_id',
        'university_email',
        'university_confirmation_status',
        'university_confirmed_at',
        'university_confirmation_reference',
    ];

    protected $hidden = [
        'university_email',
        'university_confirmation_reference',
    ];

    protected function casts(): array
    {
        return [
            'subtype' => TenantSubtype::class,
            'university_confirmation_status' => UniversityConfirmationStatus::class,
            'university_confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<UniversityDomain, $this> */
    public function universityDomain(): BelongsTo
    {
        return $this->belongsTo(UniversityDomain::class);
    }

    /** @return HasMany<Favorite, $this> */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }
}
