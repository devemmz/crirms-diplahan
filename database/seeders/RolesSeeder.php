<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Super Admin', 'description' => 'Vendor / platform super administrator with exclusive licensing control and unrestricted system access.'],
            ['name' => 'Administrator', 'description' => 'LGU system administration, user security, settings, backups, and audit access.'],
            ['name' => 'Registrar', 'description' => 'Municipal Civil Registrar with full registry, verification, correction, book, and report authority.'],
            ['name' => 'Verifier', 'description' => 'Reviews and verifies submitted civil registration records and supporting documents.'],
            ['name' => 'Encoder', 'description' => 'Creates and updates draft civil registration records and uploads supporting documents.'],
            ['name' => 'Viewer', 'description' => 'Read-only access to permitted civil registration records and reports.'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
