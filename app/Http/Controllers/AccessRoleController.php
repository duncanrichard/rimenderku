<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccessRoleRequest;
use App\Http\Requests\UpdateAccessRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AccessRoleController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-access');

        return Inertia::render('Access/Roles', [
            'permissions' => Permission::query()->orderBy('name')->get()->map(fn (Permission $permission): array => [
                'id' => $permission->id,
                'name' => $permission->name,
                'label' => str($permission->name)->replace('.', ': ')->headline()->toString(),
            ])->values(),
            'roles' => Role::query()->with('permissions:id,name')->orderBy('name')->get()->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'permission_ids' => $role->permissions->pluck('id')->values(),
                'is_super_admin' => $role->name === 'Super Admin',
            ])->values(),
            'status' => session('status'),
        ]);
    }

    public function store(StoreAccessRoleRequest $request): RedirectResponse
    {
        Role::query()->create(['name' => $request->validated('name'), 'guard_name' => 'web']);

        return to_route('access.roles.index')->with('status', 'Role berhasil dibuat.');
    }

    public function updatePermissions(UpdateAccessRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        Gate::authorize('manage-access');

        if ($role->name === 'Super Admin') {
            return to_route('access.roles.index')->with('status', 'Role Super Admin selalu memiliki seluruh akses.');
        }

        $role->syncPermissions($request->validated('permissions', []));

        return to_route('access.roles.index')->with('status', 'Permission role berhasil diperbarui.');
    }
}
