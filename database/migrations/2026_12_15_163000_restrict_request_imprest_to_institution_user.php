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

        $nonRequesterRoles = [
            'Treasury Admin',
            'Treasury User',
            'Institution Admin',
        ];

        Role::whereIn('name', $nonRequesterRoles)
            ->where('guard_name', 'web')
            ->get()
            ->each(function (Role $role) {
                if ($role->hasPermissionTo('request-imprest')) {
                    $role->revokePermissionTo('request-imprest');
                }
            });

        $instUserRole = Role::where('name', 'Institution User')->where('guard_name', 'web')->first();
        if ($instUserRole && !$instUserRole->hasPermissionTo('request-imprest')) {
            $instUserRole->givePermissionTo('request-imprest');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['Treasury Admin', 'Institution Admin'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo('request-imprest');
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
