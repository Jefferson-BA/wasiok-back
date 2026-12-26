<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\ApplicationSetting;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleCode::cases() as $role) {
            Role::query()->firstOrCreate(['code' => $role->value]);
        }

        foreach (['documents.review', 'listings.moderate', 'reports.handle', 'accounts.suspend'] as $code) {
            Permission::query()->firstOrCreate(['code' => $code]);
        }

        $plans = [
            'free' => [
                'name' => 'Gratis',
                'price_cents' => 0,
                'publication_limit' => 2,
            ],
            'verified' => [
                'name' => 'Cuenta Verificada',
                'price_cents' => 990,
                'includes_verified_badge' => true,
            ],
            'extra_slot' => [
                'name' => 'Cupo Extra',
                'price_cents' => 1590,
                'duration_days' => 30,
                'extra_slots' => 1,
            ],
            'featured' => [
                'name' => 'Destacado',
                'price_cents' => 2490,
                'duration_days' => 30,
                'featured_slots' => 1,
            ],
            'super_premium' => [
                'name' => 'Súper Premium',
                'price_cents' => 4990,
                'duration_days' => 30,
                'publication_limit' => 4,
                'featured_slots' => 1,
                'includes_verified_badge' => true,
            ],
        ];

        foreach ($plans as $code => $attributes) {
            Plan::query()->firstOrCreate(['code' => $code], $attributes);
        }

        ApplicationSetting::query()->firstOrCreate(
            ['key' => 'listings.availability'],
            ['value' => ['expiry_days' => 14, 'reminder_day' => 12]],
        );
    }
}
