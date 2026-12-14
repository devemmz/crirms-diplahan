<?php

namespace Database\Seeders;

use App\Models\Religion;
use Illuminate\Database\Seeder;

class ReligionsSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'Roman Catholic', 'Islam', 'Iglesia ni Cristo', 'Seventh-day Adventist',
            'Baptist', 'Methodist', 'Pentecostal', 'Evangelical Christian',
            'Protestant', 'Philippine Independent Church', 'Other', 'None', 'Not Stated',
        ];

        foreach ($items as $name) {
            Religion::query()->firstOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
