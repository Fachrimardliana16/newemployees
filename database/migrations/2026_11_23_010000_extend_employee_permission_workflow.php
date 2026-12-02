<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employee_permissions', 'signed_form_path')) {
            Schema::table('employee_permissions', function (Blueprint $table): void {
                $table->string('signed_form_path')->nullable()->after('scan_doc');
            });
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $permissions = [
            'view_any_employee_permission',
            'view_employee_permission',
            'create_employee_permission',
            'update_employee_permission',
            'delete_employee_permission',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

        if ($admin) {
            $admin->givePermissionTo($permissions);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_permissions', 'signed_form_path')) {
            Schema::table('employee_permissions', function (Blueprint $table): void {
                $table->dropColumn('signed_form_path');
            });
        }
    }
};
