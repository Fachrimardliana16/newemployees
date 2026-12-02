<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'access_user_panel',
            'guard_name' => 'web',
        ]);

        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

        if ($admin) {
            $admin->givePermissionTo($permission);
        }
    }

    public function down(): void
    {
        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();
        $permission = Permission::query()->where('name', 'access_user_panel')->where('guard_name', 'web')->first();

        if ($admin && $permission) {
            $admin->revokePermissionTo($permission);
        }
    }
};
