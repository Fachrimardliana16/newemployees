<?php

namespace Database\Seeders;

use App\Support\PermissionLabels;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        $defaultPermissions = [
            'access_admin_panel',
            'access_employee_panel',
            'access_user_panel',
            'view_any_activity_log',
            'import_employee_data',
            'export_employee_data',
            'report_employee_data',
        ];

        $actions = ['view_any', 'view', 'create', 'update', 'delete', 'restore', 'force_delete'];

        foreach (PermissionLabels::resourceSlugs() as $resource) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action}_{$resource}",
                    'guard_name' => 'web',
                ]);
            }
        }

        foreach ($defaultPermissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdminRole->syncPermissions(Permission::query()->where('guard_name', 'web')->get());

        $adminPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->where(function ($query): void {
                $query->whereIn('name', [
                    'access_employee_panel',
                    'access_user_panel',
                    'view_any_employee_permission',
                    'view_employee_permission',
                    'create_employee_permission',
                    'update_employee_permission',
                    'delete_employee_permission',
                    'import_employee_data',
                    'export_employee_data',
                    'report_employee_data',
                ])->orWhere('name', 'like', '%_employee');
            })
            ->get();

        $adminRole->givePermissionTo($adminPermissions);
        $userRole->givePermissionTo('access_user_panel');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Roles and permissions initialized successfully (without modifying users).');
    }
}
