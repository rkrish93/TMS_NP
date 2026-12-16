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

        $treasuryAdmin = Role::where('name', 'Treasury Admin')->where('guard_name', 'web')->first();
        if ($treasuryAdmin) {
            foreach (['certify-imprest', 'check-imprest-availability'] as $perm) {
                if ($treasuryAdmin->hasPermissionTo($perm)) {
                    $treasuryAdmin->revokePermissionTo($perm);
                }
            }
        }

        $instAdmin = Role::where('name', 'Institution Admin')->where('guard_name', 'web')->first();
        if ($instAdmin && !$instAdmin->hasPermissionTo('certify-imprest')) {
            $instAdmin->givePermissionTo('certify-imprest');
        }

        $treasuryUser = Role::where('name', 'Treasury User')->where('guard_name', 'web')->first();
        if ($treasuryUser && !$treasuryUser->hasPermissionTo('check-imprest-availability')) {
            $treasuryUser->givePermissionTo('check-imprest-availability');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('permissions')) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $treasuryAdmin = Role::where('name', 'Treasury Admin')->where('guard_name', 'web')->first();
        if ($treasuryAdmin) {
            $treasuryAdmin->givePermissionTo(['certify-imprest', 'check-imprest-availability']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
