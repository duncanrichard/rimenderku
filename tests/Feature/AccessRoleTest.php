<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccessRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_role_permissions_while_other_users_cannot(): void
    {
        $this->seed(SuperAdminSeeder::class);
        $superAdmin = User::query()->where('email', config('auth.super_admin.email'))->sole();
        $user = User::factory()->create();
        $user->assignRole('User');

        $this->actingAs($user)->get(route('access.roles.index'))->assertForbidden();

        $this->actingAs($superAdmin)
            ->post(route('access.roles.store'), ['name' => 'Operator'])
            ->assertRedirect(route('access.roles.index'));

        $role = Role::query()->where('name', 'Operator')->sole();
        $permissions = Permission::query()->whereIn('name', ['schedules.view', 'notes.create'])->pluck('id')->all();

        $this->actingAs($superAdmin)
            ->put(route('access.roles.permissions.update', $role), ['permissions' => $permissions])
            ->assertRedirect(route('access.roles.index'));

        $this->assertTrue($role->fresh()->hasPermissionTo('schedules.view'));
        $this->assertTrue($role->fresh()->hasPermissionTo('notes.create'));
        $this->assertFalse($role->fresh()->hasPermissionTo('schedules.delete'));
        $this->assertTrue($superAdmin->can('schedules.delete'));

        $this->actingAs($superAdmin)->get(route('access.roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Access/Roles')
                ->has('roles', 3)
                ->has('permissions', 8));
    }
}
