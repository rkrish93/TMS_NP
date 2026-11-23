<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class UserManagementRoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. All system permissions
        $permissions = [
            'view-dashboard',
            'view-budget-allocations',
            'manage-budget-allocations',
            'approve-budget-allocations',
            'view-supplementary-allocations',
            'manage-supplementary-allocations',
            'approve-supplementary-allocations',
            'view-allocation-distributions',
            'manage-allocation-distributions',
            'approve-allocation-distributions',
            'manage-allocation-revisions',
            'view-institution-data',
            'view-audit-logs',
            'view-imprest',
            'request-imprest',
            'certify-imprest',
            'check-imprest-availability',
            'issue-imprest',
            'view-reports',
            // User Management specific permissions
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',
            'manage-user-roles',
            'reset-user-passwords',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // 2. Define the 8 Standard Roles with Role Hierarchies
        $rolesConfig = [
            'Super Administrator' => [
                'permissions' => Permission::all()->pluck('name')->toArray(),
            ],
            'Treasury Administrator' => [
                'permissions' => [
                    'view-dashboard',
                    'view-budget-allocations',
                    'manage-budget-allocations',
                    'approve-budget-allocations',
                    'view-supplementary-allocations',
                    'manage-supplementary-allocations',
                    'approve-supplementary-allocations',
                    'view-allocation-distributions',
                    'manage-allocation-distributions',
                    'approve-allocation-distributions',
                    'manage-allocation-revisions',
                    'view-institution-data',
                    'view-audit-logs',
                    'view-imprest',
                    'check-imprest-availability',
                    'issue-imprest',
                    'view-reports',
                    'view-users',
                    'create-users',
                    'edit-users',
                    'delete-users',
                    'manage-user-roles',
                    'reset-user-passwords',
                ],
            ],
            'Treasury Officer' => [
                'permissions' => [
                    'view-dashboard',
                    'view-budget-allocations',
                    'manage-budget-allocations',
                    'view-supplementary-allocations',
                    'manage-supplementary-allocations',
                    'view-allocation-distributions',
                    'manage-allocation-distributions',
                    'manage-allocation-revisions',
                    'view-institution-data',
                    'view-imprest',
                    'check-imprest-availability',
                    'view-reports',
                    'view-users',
                ],
            ],
            'Treasury Finance Officer' => [
                'permissions' => [
                    'view-dashboard',
                    'view-budget-allocations',
                    'manage-budget-allocations',
                    'view-supplementary-allocations',
                    'manage-supplementary-allocations',
                    'view-allocation-distributions',
                    'manage-allocation-distributions',
                    'view-institution-data',
                    'view-imprest',
                    'view-reports',
                    'view-users',
                ],
            ],
            'Institution Administrator' => [
                'permissions' => [
                    'view-dashboard',
                    'view-allocation-distributions',
                    'view-institution-data',
                    'view-imprest',
                    'request-imprest',
                    'certify-imprest',
                    'view-reports',
                    'view-users',
                    'create-users',
                    'edit-users',
                    'reset-user-passwords',
                ],
            ],
            'Institution Officer' => [
                'permissions' => [
                    'view-dashboard',
                    'view-allocation-distributions',
                    'view-institution-data',
                    'view-imprest',
                    'request-imprest',
                    'view-reports',
                ],
            ],
            'Auditor' => [
                'permissions' => [
                    'view-dashboard',
                    'view-budget-allocations',
                    'view-supplementary-allocations',
                    'view-allocation-distributions',
                    'view-institution-data',
                    'view-audit-logs',
                    'view-imprest',
                    'view-reports',
                    'view-users',
                ],
            ],
            'Report Viewer' => [
                'permissions' => [
                    'view-dashboard',
                    'view-allocation-distributions',
                    'view-reports',
                ],
            ],
        ];

        foreach ($rolesConfig as $roleName => $cfg) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($cfg['permissions']);
        }

        // 3. Ensure legacy roles also have user permissions so backward compatibility remains unbroken
        $legacyAdmin = Role::firstOrCreate(['name' => 'Provincial Treasury Admin', 'guard_name' => 'web']);
        $legacyAdmin->givePermissionTo(Permission::all());

        $legacyInstAdmin = Role::firstOrCreate(['name' => 'Institution Admin', 'guard_name' => 'web']);
        $legacyInstAdmin->givePermissionTo(['view-users', 'create-users', 'edit-users', 'reset-user-passwords']);

        // 4. Map existing demo users to their primary new standard roles
        $user1 = User::where('email', 'admin@npc.gov.lk')->first();
        if ($user1) {
            $user1->assignRole('Super Administrator', 'Treasury Administrator');
        }

        $user2 = User::where('email', 'approver@npc.gov.lk')->first();
        if ($user2) {
            $user2->assignRole('Treasury Administrator');
        }

        $user3 = User::where('email', 'officer@npc.gov.lk')->first();
        if ($user3) {
            $user3->assignRole('Treasury Officer');
        }

        $user4 = User::where('email', 'rdhs.jaffna@npc.gov.lk')->first();
        if ($user4) {
            $user4->assignRole('Institution Officer');
        }

        $user5 = User::where('email', 'doe.jaffna@npc.gov.lk')->first();
        if ($user5) {
            $user5->assignRole('Institution Officer');
        }

        $user6 = User::where('email', 'rdhs.admin@npc.gov.lk')->first();
        if ($user6) {
            $user6->assignRole('Institution Administrator');
        }
    }
}
