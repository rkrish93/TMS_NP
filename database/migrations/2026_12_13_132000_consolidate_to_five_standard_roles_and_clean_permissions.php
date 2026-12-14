<?php

use App\Models\User;
use Database\Seeders\MenuPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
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

        $standardRoles = [
            'Super Admin',
            'Treasury Admin',
            'Treasury User',
            'Institution Admin',
            'Institution User',
        ];

        // 1. Ensure the 5 canonical roles exist
        foreach ($standardRoles as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // 2. Migrate every existing user cleanly to their matching canonical role (highest priority first)
        $rolePriorityMap = [
            'Super Admin'               => ['rank' => 100, 'target' => 'Super Admin'],
            'Super Administrator'       => ['rank' => 100, 'target' => 'Super Admin'],
            'Provincial Treasury Admin' => ['rank' => 95,  'target' => 'Super Admin'],
            'Treasury Admin'            => ['rank' => 80,  'target' => 'Treasury Admin'],
            'Treasury Administrator'    => ['rank' => 80,  'target' => 'Treasury Admin'],
            'Approver'                  => ['rank' => 80,  'target' => 'Treasury Admin'],
            'Treasury User'             => ['rank' => 70,  'target' => 'Treasury User'],
            'Treasury Officer'          => ['rank' => 70,  'target' => 'Treasury User'],
            'Treasury Finance Officer'  => ['rank' => 70,  'target' => 'Treasury User'],
            'Budget Officer'            => ['rank' => 70,  'target' => 'Treasury User'],
            'Auditor'                   => ['rank' => 70,  'target' => 'Treasury User'],
            'Report Viewer'             => ['rank' => 70,  'target' => 'Treasury User'],
            'Institution Admin'         => ['rank' => 60,  'target' => 'Institution Admin'],
            'Institution Administrator' => ['rank' => 60,  'target' => 'Institution Admin'],
            'Institution User'          => ['rank' => 40,  'target' => 'Institution User'],
            'Institution Officer'       => ['rank' => 40,  'target' => 'Institution User'],
        ];

        User::with('roles')->get()->each(function (User $user) use ($rolePriorityMap) {
            $bestRank = -1;
            $targetRole = null;

            foreach ($user->roles as $role) {
                if (isset($rolePriorityMap[$role->name]) && $rolePriorityMap[$role->name]['rank'] > $bestRank) {
                    $bestRank = $rolePriorityMap[$role->name]['rank'];
                    $targetRole = $rolePriorityMap[$role->name]['target'];
                }
            }

            if (!$targetRole) {
                $targetRole = $user->user_level === 'npc_treasury' ? 'Treasury User' : 'Institution User';
            }

            $user->syncRoles([$targetRole]);
        });

        // 3. Remove all non-standard / duplicate / leftover test roles
        Role::whereNotIn('name', $standardRoles)->get()->each(function (Role $role) {
            $role->syncPermissions([]);
            $role->delete();
        });

        // 4. Clean up leftover temporary test permissions
        Permission::where('name', 'like', 'export-audit-warrants-%')
            ->orWhere('name', 'like', 'updated-edit-perm-%')
            ->orWhere('name', 'like', 'temp-edit-perm-%')
            ->orWhere('name', 'like', 'test-auto-super-perm-%')
            ->get()
            ->each(function (Permission $perm) {
                $perm->syncRoles([]);
                $perm->delete();
            });

        // 5. Seed all menu + operational permissions cleanly across the 5 roles
        (new MenuPermissionsSeeder())->run();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Consolidation migration — non-destructive down
    }
};
