<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            PermissionsSeeder::class,
            RolePermissionsSeeder::class,
            RecordTypesSeeder::class,
            ParticipantRolesSeeder::class,
            NationalitiesSeeder::class,
            ReligionsSeeder::class,
            OccupationsSeeder::class,
            CivilStatusesSeeder::class,
            DocumentTypesSeeder::class,
            LocationsSeeder::class,
            RegistryOfficesSeeder::class,
            RegistryBooksSeeder::class,
            SystemSettingsSeeder::class,
            DemoUsersSeeder::class,
            DemoCivilRecordsSeeder::class,
        ]);
    }
}
