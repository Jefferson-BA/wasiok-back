<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UniversityDomain extends Model
{
    protected $fillable = [
        'domain',
        'institution',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<TenantProfile, $this> */
    public function tenantProfiles(): HasMany
    {
        return $this->hasMany(TenantProfile::class);
    }
}
