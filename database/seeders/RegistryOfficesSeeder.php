<?php

namespace Database\Seeders;

use App\Enums\LocationType;
use App\Models\Location;
use App\Models\RegistryOffice;
use Illuminate\Database\Seeder;

class RegistryOfficesSeeder extends Seeder
{
    public function run(): void
    {
        $diplahan = Location::query()
            ->where('location_type', LocationType::CityMunicipality)
            ->where('name', 'Diplahan')
            ->first();

        RegistryOffice::query()->updateOrCreate(
            ['office_code' => 'MCR-DIPLAHAN'],
            [
                'office_name' => 'Office of the Municipal Civil Registrar — Diplahan',
                'location_id' => $diplahan?->id,
                'address' => 'Municipal Hall, Poblacion, Diplahan, Zamboanga Sibugay',
                'contact_information' => 'mcr.diplahan@example.gov.ph',
                'is_active' => true,
            ]
        );
    }
}
