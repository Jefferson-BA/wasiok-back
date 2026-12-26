<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $revision
 * @property string $private_path
 * @property DocumentStatus $status
 * @property string|null $rejection_reason
 * @property string|null $revocation_reason
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $revoked_at
 * @property Carbon|null $created_at
 */
class OwnerDocument extends Model
{
    protected $fillable = [
        'owner_profile_id',
        'revision',
        'private_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'revoked_by',
        'revoked_at',
        'revocation_reason',
    ];

    protected $hidden = [
        'private_path',
        'rejection_reason',
        'revocation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'reviewed_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<OwnerProfile, $this> */
    public function ownerProfile(): BelongsTo
    {
        return $this->belongsTo(OwnerProfile::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
