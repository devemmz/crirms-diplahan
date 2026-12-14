<?php

namespace Database\Seeders;

use App\Models\ParticipantRole;
use Illuminate\Database\Seeder;

class ParticipantRolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['code' => 'CHILD', 'name' => 'Child'],
            ['code' => 'MOTHER', 'name' => 'Mother'],
            ['code' => 'FATHER', 'name' => 'Father'],
            ['code' => 'GROOM', 'name' => 'Groom'],
            ['code' => 'BRIDE', 'name' => 'Bride'],
            ['code' => 'DECEASED', 'name' => 'Deceased'],
            ['code' => 'INFORMANT', 'name' => 'Informant'],
            ['code' => 'WITNESS', 'name' => 'Witness'],
            ['code' => 'SOLEMNIZING_OFFICER', 'name' => 'Solemnizing Officer'],
            ['code' => 'CONSENT_PROVIDER', 'name' => 'Parent / Guardian Consent Provider'],
            ['code' => 'ATTENDANT', 'name' => 'Attendant at Birth/Delivery'],
        ];

        foreach ($roles as $role) {
            ParticipantRole::query()->updateOrCreate(['code' => $role['code']], [
                'name' => $role['name'],
                'is_active' => true,
            ]);
        }
    }
}
