<?php

namespace Database\Seeders;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationsSeeder extends Seeder
{
    public function run(): void
    {
        $country = Location::query()->updateOrCreate(
            ['psgc_code' => 'PH'],
            ['name' => 'Philippines', 'location_type' => LocationType::Country, 'parent_location_id' => null, 'is_active' => true]
        );

        $region = Location::query()->updateOrCreate(
            ['psgc_code' => '0900000000'],
            ['name' => 'Region IX (Zamboanga Peninsula)', 'location_type' => LocationType::Region, 'parent_location_id' => $country->id, 'is_active' => true]
        );

        $province = Location::query()->updateOrCreate(
            ['psgc_code' => '0908300000'],
            ['name' => 'Zamboanga Sibugay', 'location_type' => LocationType::Province, 'parent_location_id' => $region->id, 'is_active' => true]
        );

        $municipality = Location::query()->updateOrCreate(
            ['psgc_code' => '0908304000'],
            ['name' => 'Diplahan', 'location_type' => LocationType::CityMunicipality, 'parent_location_id' => $province->id, 'is_active' => true]
        );

        $barangays = [
            'Balangao', 'Butong', 'Ditay', 'Gaulan', 'Goling',
            'Guinoman', 'Kauswagan', 'Lindang', 'Lobing', 'Luop',
            'Manangon', 'Mejo', 'Natan', 'Paradise', 'Pilar',
            'Poblacion', 'Sampoli A', 'Sampoli B', 'Santa Cruz', 'Songcuya',
            'Tinongtongan', 'Tuno',
        ];

        foreach ($barangays as $index => $name) {
            $code = sprintf('0908304%03d', $index + 1);
            Location::query()->updateOrCreate(
                ['psgc_code' => $code],
                [
                    'name' => $name,
                    'location_type' => LocationType::Barangay,
                    'parent_location_id' => $municipality->id,
                    'is_active' => true,
                ]
            );
        }
    }
}
