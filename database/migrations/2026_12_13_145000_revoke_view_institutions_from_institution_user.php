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

        $instUserRole = Role::where('name', 'Institution User')->where('guard_name', 'web')->first();
        if ($instUserRole && $instUserRole->hasPermissionTo('view-institutions')) {
            $instUserRole->revokePermissionTo('view-institutions');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        $instUserRole = Role::where('name', 'Institution User')->where('guard_name', 'web')->first();
        if ($instUserRole) {
            $instUserRole->givePermissionTo('view-institutions');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
