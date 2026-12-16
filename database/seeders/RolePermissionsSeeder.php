<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $allPermissions = Permission::query()->pluck('id', 'name');

        $matrix = [
            'Super Admin' => $allPermissions->keys()->all(),
            'Administrator' => $allPermissions->keys()->reject(fn (string $name): bool => $name === 'licenses.manage')->values()->all(),
            'Registrar' => [
                'dashboard.view',
                'records.view', 'records.create', 'records.update', 'records.verify',
                'records.void', 'records.annotate', 'records.override_number', 'records.print',
                'documents.view', 'documents.upload', 'documents.detach', 'documents.manage_verified',
                'books.view', 'books.manage',
                'persons.view', 'persons.manage',
                'locations.view', 'locations.manage',
                'maintenance.view', 'maintenance.manage',
                'reports.view', 'reports.export',
                'audit.view',
            ],
            'Verifier' => [
                'dashboard.view',
                'records.view', 'records.verify', 'records.print',
                'documents.view',
                'books.view',
                'persons.view',
                'locations.view',
                'reports.view', 'reports.export',
            ],
            'Encoder' => [
                'dashboard.view',
                'records.view', 'records.create', 'records.update', 'records.print',
                'documents.view', 'documents.upload',
                'books.view',
                'persons.view', 'persons.manage',
                'locations.view',
            ],
            'Viewer' => [
                'dashboard.view',
                'records.view',
                'documents.view',
                'books.view',
                'persons.view',
                'locations.view',
                'reports.view',
            ],
        ];

        foreach ($matrix as $roleName => $permissionNames) {
            $role = Role::query()->where('name', $roleName)->first();
            if ($role === null) {
                continue;
            }

            $ids = collect($permissionNames)
                ->map(fn (string $name) => $allPermissions->get($name))
                ->filter()
                ->values()
                ->all();

            $role->permissions()->sync($ids);
        }
    }
}
