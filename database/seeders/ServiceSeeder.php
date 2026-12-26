<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            'wifi' => 'Wi-Fi',
            'agua' => 'Agua',
            'luz' => 'Luz',
            'agua_caliente' => 'Agua caliente',
            'bano_privado' => 'Baño privado',
            'cocina_compartida' => 'Cocina compartida',
            'lavanderia' => 'Lavandería',
            'amoblado' => 'Amoblado',
            'estacionamiento' => 'Estacionamiento',
        ];

        foreach ($services as $code => $name) {
            Service::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
