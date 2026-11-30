<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionNames = [
            'schedules.view',
            'schedules.create',
            'schedules.update',
            'schedules.delete',
            'notes.view',
            'notes.create',
            'notes.update',
            'notes.delete',
        ];

        $permissions = collect($permissionNames)
            ->map(fn (string $name): Permission => Permission::findOrCreate($name, 'web'));

        $userRole = Role::findOrCreate('User', 'web');
        $userRole->syncPermissions($permissions);

        $superAdminRole = Role::findOrCreate('Super Admin', 'web');
        $superAdminRole->syncPermissions($permissions);

        $email = config('auth.super_admin.email');
        $password = config('auth.super_admin.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('SUPER_ADMIN_EMAIL dan SUPER_ADMIN_PASSWORD wajib diisi.');
        }

        if (app()->isProduction() && $password === 'password') {
            throw new RuntimeException('Ganti SUPER_ADMIN_PASSWORD sebelum menjalankan seeder di production.');
        }

        $superAdmin = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => config('auth.super_admin.name'),
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );

        $superAdmin->syncRoles([$superAdminRole]);
    }
}
