<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'event',
        'subject_type',
        'subject_id',
        'metadata',
        'occurred_at',
    ];

    /** @param array<string, mixed>|null $metadata */
    public static function record(?User $actor, Model $subject, string $event, ?array $metadata = null): void
    {
        $entry = new self([
            'actor_id' => $actor?->getKey(),
            'event' => $event,
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
        $entry->subject()->associate($subject);
        $entry->save();
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
