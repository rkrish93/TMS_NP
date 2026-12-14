<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $instAdminRole = Role::where('name', 'Institution Admin')->where('guard_name', 'web')->first();
        if ($instAdminRole) {
            $userPerms = [
                'view-users',
                'create-users',
                'edit-users',
                'delete-users',
                'manage-user-roles',
                'reset-user-passwords',
            ];
            foreach ($userPerms as $perm) {
                if ($instAdminRole->hasPermissionTo($perm)) {
                    $instAdminRole->revokePermissionTo($perm);
                }
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $instAdminRole = Role::where('name', 'Institution Admin')->where('guard_name', 'web')->first();
        if ($instAdminRole) {
            $instAdminRole->givePermissionTo(['view-users', 'create-users', 'edit-users', 'reset-user-passwords']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
