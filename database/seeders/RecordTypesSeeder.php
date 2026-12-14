<?php

namespace Database\Seeders;

use App\Models\RecordType;
use Illuminate\Database\Seeder;

class RecordTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'BIRTH', 'name' => 'Live Birth', 'number_prefix' => 'LB', 'is_active' => true],
            ['code' => 'MARRIAGE', 'name' => 'Marriage', 'number_prefix' => 'MR', 'is_active' => true],
            ['code' => 'DEATH', 'name' => 'Death', 'number_prefix' => 'DR', 'is_active' => true],
            ['code' => 'FETAL_DEATH', 'name' => 'Fetal Death', 'number_prefix' => 'FD', 'is_active' => true],
        ];

        foreach ($types as $type) {
            RecordType::query()->updateOrCreate(['code' => $type['code']], $type);
        }
    }
}
