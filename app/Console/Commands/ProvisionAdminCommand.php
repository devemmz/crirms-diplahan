<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ProvisionAdminCommand extends Command
{
    protected $signature = 'crirms:provision-admin
                            {--role=Administrator : Role name (Administrator or Super Admin)}
                            {--username= : Unique administrator username}
                            {--name= : Full name of the administrator}
                            {--email= : Optional email address}';

    protected $description = 'Securely provision or update a production Administrator or Super Admin account without hard-coded passwords.';

    public function handle(): int
    {
        $roleName = (string) $this->option('role');
        if (! in_array($roleName, ['Administrator', 'Super Admin'], true)) {
            $this->error('Role must be "Administrator" or "Super Admin".');

            return self::FAILURE;
        }

        $role = Role::query()->where('name', $roleName)->first();
        if ($role === null) {
            $this->error("{$roleName} role not found. Run php artisan db:seed --class=RolesSeeder first.");

            return self::FAILURE;
        }

        $username = $this->option('username') ?: $this->ask('Administrator username');
        $name = $this->option('name') ?: $this->ask('Administrator full name');
        $email = $this->option('email') ?: $this->ask('Administrator email (optional)', '');

        $password = $this->secret('Enter a strong password (min 12 characters)');
        $confirm = $this->secret('Confirm password');

        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Password must be at least 12 characters.');

            return self::FAILURE;
        }

        if ($password !== $confirm) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        User::query()->updateOrCreate(
            ['username' => trim((string) $username)],
            [
                'name' => trim((string) $name),
                'email' => trim((string) $email) !== '' ? trim((string) $email) : null,
                'password' => Hash::make($password),
                'role_id' => $role->id,
                'is_active' => true,
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'email_verified_at' => now(),
            ]
        );

        $this->info("Administrator account \"{$username}\" provisioned successfully.");

        return self::SUCCESS;
    }
}
