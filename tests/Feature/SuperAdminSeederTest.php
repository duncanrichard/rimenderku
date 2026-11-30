<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_uuid_super_admin_with_workspace_permissions(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $superAdmin = User::query()->where('email', config('auth.super_admin.email'))->firstOrFail();

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $superAdmin->id);
        $this->assertTrue($superAdmin->hasRole('Super Admin'));
        $this->assertTrue($superAdmin->can('schedules.view'));
        $this->assertTrue($superAdmin->can('schedules.create'));
        $this->assertTrue($superAdmin->can('schedules.update'));
        $this->assertTrue($superAdmin->can('schedules.delete'));
        $this->assertTrue($superAdmin->can('notes.view'));
        $this->assertTrue($superAdmin->can('notes.create'));
        $this->assertTrue($superAdmin->can('notes.update'));
        $this->assertTrue($superAdmin->can('notes.delete'));
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', Role::query()->value('id'));
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', Permission::query()->value('id'));
    }
}
