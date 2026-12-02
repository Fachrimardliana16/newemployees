<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $names = [
            'import_employee_data',
            'export_employee_data',
            'report_employee_data',
        ];

        foreach ($names as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::query()
            ->whereIn('name', ['superadmin', 'admin'])
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($names));
    }

    public function down(): void
    {
        Permission::query()
            ->whereIn('name', [
                'import_employee_data',
                'export_employee_data',
                'report_employee_data',
            ])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
