<?php

namespace Database\Seeders;

use App\Models\Occupation;
use Illuminate\Database\Seeder;

class OccupationsSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'Farmer', 'Fisherman', 'Teacher', 'Government Employee', 'Nurse',
            'Physician', 'Programmer', 'Business Owner', 'Driver', 'Carpenter',
            'Electrician', 'Laborer', 'Student', 'Housekeeper', 'Merchant',
            'Midwife', 'Engineer', 'Accountant', 'Unemployed', 'Other',
        ];

        foreach ($items as $name) {
            Occupation::query()->firstOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
