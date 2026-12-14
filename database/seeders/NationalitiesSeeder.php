<?php

namespace Database\Seeders;

use App\Models\Nationality;
use Illuminate\Database\Seeder;

class NationalitiesSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'Filipino', 'American', 'British', 'Canadian', 'Australian',
            'Chinese', 'Japanese', 'Korean', 'Indian', 'Indonesian',
            'Malaysian', 'Singaporean', 'Thai', 'Vietnamese', 'German',
            'French', 'Spanish', 'Other',
        ];

        foreach ($items as $name) {
            Nationality::query()->firstOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
