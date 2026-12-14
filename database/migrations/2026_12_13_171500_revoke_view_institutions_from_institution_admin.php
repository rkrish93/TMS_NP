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
        if ($instAdminRole && $instAdminRole->hasPermissionTo('view-institutions')) {
            $instAdminRole->revokePermissionTo('view-institutions');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        $instAdminRole = Role::where('name', 'Institution Admin')->where('guard_name', 'web')->first();
        if ($instAdminRole) {
            $instAdminRole->givePermissionTo('view-institutions');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
