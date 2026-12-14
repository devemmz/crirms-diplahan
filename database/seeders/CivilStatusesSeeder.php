<?php

namespace Database\Seeders;

use App\Models\CivilStatus;
use Illuminate\Database\Seeder;

class CivilStatusesSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'Single',
            'Married',
            'Widowed',
            'Divorced',
            'Annulled',
            'Legally Separated',
            'Not Stated',
        ];

        foreach ($items as $name) {
            CivilStatus::query()->firstOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
