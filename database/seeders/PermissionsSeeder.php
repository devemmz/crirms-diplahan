<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'dashboard.view', 'module' => 'dashboard', 'description' => 'View dashboard statistics and charts'],
            ['name' => 'records.view', 'module' => 'records', 'description' => 'View and search civil registration records'],
            ['name' => 'records.create', 'module' => 'records', 'description' => 'Create draft civil registration records'],
            ['name' => 'records.update', 'module' => 'records', 'description' => 'Edit draft civil registration records'],
            ['name' => 'records.verify', 'module' => 'records', 'description' => 'Verify civil registration records'],
            ['name' => 'records.void', 'module' => 'records', 'description' => 'Void civil registration records with reason'],
            ['name' => 'records.annotate', 'module' => 'records', 'description' => 'Add formal annotations to verified records'],
            ['name' => 'records.override_number', 'module' => 'records', 'description' => 'Manually set or override registry numbers'],
            ['name' => 'records.print', 'module' => 'records', 'description' => 'Print registry record summaries'],
            ['name' => 'documents.view', 'module' => 'documents', 'description' => 'View and download supporting documents'],
            ['name' => 'documents.upload', 'module' => 'documents', 'description' => 'Upload supporting documents to draft/review records'],
            ['name' => 'documents.detach', 'module' => 'documents', 'description' => 'Detach supporting documents with reason'],
            ['name' => 'documents.manage_verified', 'module' => 'documents', 'description' => 'Attach or detach documents on verified records'],
            ['name' => 'books.view', 'module' => 'registry_books', 'description' => 'View registry books and counters'],
            ['name' => 'books.manage', 'module' => 'registry_books', 'description' => 'Create, edit, and close/archive registry books'],
            ['name' => 'persons.view', 'module' => 'persons', 'description' => 'View person directory and linked records'],
            ['name' => 'persons.manage', 'module' => 'persons', 'description' => 'Link and manage person directory records'],
            ['name' => 'locations.view', 'module' => 'locations', 'description' => 'View geographical reference data'],
            ['name' => 'locations.manage', 'module' => 'locations', 'description' => 'Manage locations and PSGC imports'],
            ['name' => 'maintenance.view', 'module' => 'maintenance', 'description' => 'View reference lookup tables'],
            ['name' => 'maintenance.manage', 'module' => 'maintenance', 'description' => 'Create, edit, and toggle reference lookup entries'],
            ['name' => 'reports.view', 'module' => 'reports', 'description' => 'Generate and view operational reports'],
            ['name' => 'reports.export', 'module' => 'reports', 'description' => 'Export reports to PDF, Excel, and CSV'],
            ['name' => 'users.manage', 'module' => 'users', 'description' => 'Manage user accounts, roles, and access status'],
            ['name' => 'audit.view', 'module' => 'audit', 'description' => 'View system audit trails'],
            ['name' => 'settings.manage', 'module' => 'settings', 'description' => 'Manage system settings'],
            ['name' => 'licenses.manage', 'module' => 'licensing', 'description' => 'Add, activate, and manage deployment licenses (Super Admin only)'],
            ['name' => 'backups.manage', 'module' => 'backups', 'description' => 'Create, verify, and download backups'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['name' => $permission['name']], $permission);
        }
    }
}
