<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Service;
use App\Models\UniversityDomain;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        DB::transaction(function (): void {
            UniversityDomain::query()->firstOrCreate(
                ['domain' => 'universidad.example.test'],
                ['institution' => 'Universidad de demostración'],
            );

            $owners = $this->demoUser('Propietario de demostración', 'propietario@wasiok.example.test', RoleCode::Owner);
            $tenants = $this->demoUser('Inquilino de demostración', 'inquilino@wasiok.example.test', RoleCode::Tenant);

            if ($tenants->role_code === RoleCode::Tenant) {
                $tenants->tenantProfile()->firstOrCreate();
            }

            if ($owners->role_code !== RoleCode::Owner) {
                return;
            }

            $owner = $owners->ownerProfile()->firstOrCreate();
            $property = $owner->properties()->firstOrCreate([
                'exact_address' => 'Dirección ficticia de demostración',
            ], [
                'city' => 'Lima',
                'district' => 'Pueblo Libre',
                'public_area' => 'Cerca del parque principal',
            ]);
            $room = $property->rooms()->firstOrCreate(['reference' => 'DEMO-01'], ['size_square_metres' => 15]);
            $listing = $room->listing()->firstOrCreate([], [
                'title' => 'Cuarto de demostración',
                'description' => 'Anuncio ficticio para probar el catálogo.',
                'monthly_rent_cents' => 65000,
                'status' => 'draft',
            ]);

            $service = Service::query()->firstOrCreate(['code' => 'wifi'], ['name' => 'Wi-Fi']);
            $listing->services()->syncWithoutDetaching([$service->getKey()]);
        });
    }

    private function demoUser(string $name, string $email, RoleCode $role): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->fill(['name' => $name, 'password' => Str::random(40)]);
            $user->role()->associate($role->value);
            $user->save();
        }

        return $user;
    }
}
