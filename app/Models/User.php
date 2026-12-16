<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'username',
    'name',
    'email',
    'password',
    'role_id',
    'is_active',
    'failed_login_attempts',
    'locked_until',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function createdRecords(): HasMany
    {
        return $this->hasMany(RegistryRecord::class, 'created_by');
    }

    public function verifiedRecords(): HasMany
    {
        return $this->hasMany(RegistryRecord::class, 'verified_by');
    }

    public function auditTrails(): HasMany
    {
        return $this->hasMany(AuditTrail::class);
    }

    public function hasRole(string|array $roles): bool
    {
        $roleName = $this->role?->name;

        if ($roleName === null) {
            return false;
        }

        return in_array($roleName, (array) $roles, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_active && $this->role?->name === 'Super Admin';
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active || ! $this->role) {
            return false;
        }

        if ($this->role->name === 'Super Admin') {
            return true;
        }

        if ($this->role->name === 'Administrator' && $permission !== 'licenses.manage') {
            return true;
        }

        return $this->role->permissions()->where('name', $permission)->exists();
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
