<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MenuPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // All sidebar menu permissions + operational capabilities
        $allPermissions = [
            // Core Treasury
            'view-dashboard',

            // Budget Management Menus & Operations
            'view-budget-votes',
            'manage-budget-classifications',
            'view-grant-allocations',
            'view-budget-allocations',
            'manage-budget-allocations',
            'approve-budget-allocations',
            'view-supplementary-allocations',
            'manage-supplementary-allocations',
            'approve-supplementary-allocations',
            'view-allocation-distributions',
            'manage-allocation-distributions',
            'approve-allocation-distributions',
            'view-allocation-revisions',
            'manage-allocation-revisions',

            // TOD Management Menus
            'view-tod-imprests',
            'manage-tod-imprest-types',

            // Imprest Management Menus & Workflow
            'view-imprest',
            'request-imprest',
            'certify-imprest',
            'check-imprest-availability',
            'issue-imprest',

            // Settings Menus
            'manage-imprest-type-settings',

            // Governance, Institutions & User Administration Menus
            'view-institutions',
            'view-institution-data',
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',
            'manage-user-roles',
            'reset-user-passwords',
            'manage-roles-permissions',
            'view-approval-workflow',

            // Auditing & Reports
            'view-reports',
            'view-audit-logs',
        ];

        foreach ($allPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Ensure ONLY the 5 canonical roles exist & have clean permissions
        $allPermissionNames = Permission::pluck('name')->toArray();

        $roleGrants = [
            'Super Admin' => $allPermissionNames,

            'Treasury Admin' => [
                'view-dashboard',
                'view-budget-votes',
                'view-grant-allocations',
                'view-budget-allocations',
                'manage-budget-allocations',
                'approve-budget-allocations',
                'view-supplementary-allocations',
                'manage-supplementary-allocations',
                'approve-supplementary-allocations',
                'view-allocation-distributions',
                'manage-allocation-distributions',
                'approve-allocation-distributions',
                'view-allocation-revisions',
                'manage-allocation-revisions',
                'view-tod-imprests',
                'manage-tod-imprest-types',
                'view-imprest',
                'request-imprest',
                'certify-imprest',
                'check-imprest-availability',
                'issue-imprest',
                'manage-imprest-type-settings',
                'view-institutions',
                'view-institution-data',
                'view-users',
                'create-users',
                'edit-users',
                'delete-users',
                'manage-user-roles',
                'reset-user-passwords',
                'view-approval-workflow',
                'view-reports',
                'view-audit-logs',
            ],

            'Treasury User' => [
                'view-dashboard',
                'view-budget-votes',
                'view-grant-allocations',
                'view-budget-allocations',
                'manage-budget-allocations',
                'view-supplementary-allocations',
                'manage-supplementary-allocations',
                'view-allocation-distributions',
                'manage-allocation-distributions',
                'view-allocation-revisions',
                'manage-allocation-revisions',
                'view-tod-imprests',
                'manage-tod-imprest-types',
                'view-imprest',
                'check-imprest-availability',
                'manage-imprest-type-settings',
                'view-institutions',
                'view-institution-data',
                'view-approval-workflow',
                'view-reports',
            ],

            'Institution Admin' => [
                'view-dashboard',
                'view-budget-votes',
                'view-allocation-distributions',
                'view-imprest',
                'request-imprest',
                'certify-imprest',
                'view-institution-data',
                'view-approval-workflow',
                'view-reports',
            ],

            'Institution User' => [
                'view-dashboard',
                'view-budget-votes',
                'view-allocation-distributions',
                'view-imprest',
                'request-imprest',
                'view-institution-data',
            ],
        ];

        foreach ($roleGrants as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
