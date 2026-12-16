<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    public function index(Request $request): View
    {
        $this->authorize('users.manage');

        $actor = $request->user();
        $search = trim($request->string('search')->toString());

        $users = User::query()
            ->with('role')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::query()
            ->with('permissions')
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'Super Admin'))
            ->orderBy('name')
            ->get();

        $permissions = Permission::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'licenses.manage'))
            ->orderBy('module')
            ->orderBy('name')
            ->get();

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
            'permissions' => $permissions,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('users.manage');

        return view('users.create', [
            'user' => new User(['is_active' => true]),
            'roles' => $this->assignableRolesFor($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('users.manage');

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:64', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $targetRole = Role::query()->findOrFail($validated['role_id']);
        $this->assertCanAssignRole($request->user(), $targetRole);

        $user = User::query()->create([
            'username' => $validated['username'],
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditTrail->log('users', 'USER_CREATED', null, null, [
            'user_id' => $user->id,
            'username' => $user->username,
            'role_id' => $user->role_id,
        ]);

        return redirect()->route('users.index')->with('status', "User \"{$user->username}\" created.");
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorize('users.manage');
        $this->assertCanManageTargetUser($request->user(), $user);

        return view('users.edit', [
            'user' => $user,
            'roles' => $this->assignableRolesFor($request->user()),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('users.manage');
        $this->assertCanManageTargetUser($request->user(), $user);

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $targetRole = Role::query()->findOrFail($validated['role_id']);
        $this->assertCanAssignRole($request->user(), $targetRole);

        $old = ['username' => $user->username, 'role_id' => $user->role_id, 'is_active' => $user->is_active];

        $payload = [
            'username' => $validated['username'],
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'role_id' => $validated['role_id'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        $this->auditTrail->log('users', 'USER_UPDATED', null, $old, [
            'username' => $user->username,
            'role_id' => $user->role_id,
            'is_active' => $user->is_active,
        ]);

        return redirect()->route('users.index')->with('status', "User \"{$user->username}\" updated.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('users.manage');
        $this->assertCanManageTargetUser($request->user(), $user);

        if ($request->user()->id === $user->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active session account.']);
        }

        $old = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        $this->auditTrail->log('users', $user->is_active ? 'USER_ACTIVATED' : 'USER_DEACTIVATED', null, $old, ['is_active' => $user->is_active]);

        return back()->with('status', "User \"{$user->username}\" status updated.");
    }

    public function unlock(Request $request, User $user): RedirectResponse
    {
        $this->authorize('users.manage');
        $this->assertCanManageTargetUser($request->user(), $user);

        $user->update(['failed_login_attempts' => 0, 'locked_until' => null]);
        $this->auditTrail->log('users', 'USER_UNLOCKED', null, null, ['username' => $user->username]);

        return back()->with('status', "User \"{$user->username}\" unlocked.");
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('users.manage');

        if ($role->name === 'Super Admin' && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can modify Super Admin permissions.');
        }

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $permissionIds = $validated['permissions'] ?? [];

        if (! $request->user()->isSuperAdmin()) {
            $protectedId = Permission::query()->where('name', 'licenses.manage')->value('id');
            if ($protectedId !== null) {
                $permissionIds = array_values(array_filter(
                    $permissionIds,
                    fn (int|string $id): bool => (int) $id !== (int) $protectedId
                ));
            }
        }

        $old = $role->permissions()->pluck('name')->all();
        $role->permissions()->sync($permissionIds);
        $new = $role->permissions()->pluck('name')->all();

        $this->auditTrail->log('roles', 'ROLE_PERMISSIONS_UPDATED', null, ['role' => $role->name, 'permissions' => $old], ['role' => $role->name, 'permissions' => $new]);

        return back()->with('status', "Permissions updated for role \"{$role->name}\".");
    }

    protected function assignableRolesFor(User $actor): Collection
    {
        return Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'Super Admin'))
            ->orderBy('name')
            ->get();
    }

    protected function assertCanAssignRole(User $actor, Role $role): void
    {
        if ($role->name === 'Super Admin' && ! $actor->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }
    }

    protected function assertCanManageTargetUser(User $actor, User $target): void
    {
        if ($target->role?->name === 'Super Admin' && ! $actor->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can manage Super Admin accounts.');
        }
    }
}
