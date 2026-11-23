<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    /**
     * Display the Roles and Permissions matrix.
     * Strictly restricted to Super Administrators.
     */
    public function index()
    {
        /** @var User $actor */
        $actor = Auth::user();

        // Enforce Super Admin only view
        abort_if(!$actor || !$actor->isSuperAdmin(), 403, 'Access Restricted: Only Super Administrators are authorized to view Roles & Permissions.');

        // Load standard 8 roles with their permissions and user counts
        $standardRoleNames = User::standardRoles();

        $roles = Role::whereIn('name', $standardRoleNames)
            ->with(['permissions', 'users'])
            ->get()
            ->sortBy(function ($role) {
                $ranks = User::roleRanks();
                return -($ranks[$role->name] ?? 0);
            })
            ->values();

        // All system permissions grouped by functional module
        $permissionGroups = [
            'Budget Allocations & Management' => [
                'icon'        => 'bi-calendar-check',
                'description' => 'Appropriation envelope, vote allocations, revisions and distributions',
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
                ],
            ],
            'Imprest & Cash Flow Operations' => [
                'icon'        => 'bi-cash-stack',
                'description' => '4-step institutional imprest requisitions and TOD transfers',
                'permissions' => [
                    'view-imprest',
                    'request-imprest',
                    'certify-imprest',
                    'check-imprest-availability',
                    'issue-imprest',
                ],
            ],
            'Provincial Institutions Governance' => [
                'icon'        => 'bi-buildings',
                'description' => 'Ministry, department, and cluster institutional records',
                'permissions' => [
                    'view-institution-data',
                ],
            ],
            'User & Security Administration' => [
                'icon'        => 'bi-person-badge-fill',
                'description' => 'Account provisioning, RBAC role assignment, password resets',
                'permissions' => [
                    'view-users',
                    'create-users',
                    'edit-users',
                    'delete-users',
                    'manage-user-roles',
                    'reset-user-passwords',
                ],
            ],
            'Auditing & Transparency' => [
                'icon'        => 'bi-shield-shaded',
                'description' => 'Statutory audit trails, system activity logs, and financial reports',
                'permissions' => [
                    'view-reports',
                    'view-audit-logs',
                ],
            ],
        ];

        // Metadata on role descriptions, levels, ranks
        $roleMetadata = [
            'Super Administrator' => [
                'level'       => 'All Levels (Global)',
                'level_code'  => 'global',
                'badge_class' => 'bg-danger',
                'description' => 'Complete statutory authority over all Treasury operations, user provisioning, system security, and audit management.',
            ],
            'Treasury Administrator' => [
                'level'       => 'NPC Treasury',
                'level_code'  => 'npc_treasury',
                'badge_class' => 'bg-primary',
                'description' => 'Senior Treasury administrator managing budget appropriations, supplementary votes, imprest issuances, and user oversight.',
            ],
            'Treasury Officer' => [
                'level'       => 'NPC Treasury',
                'level_code'  => 'npc_treasury',
                'badge_class' => 'bg-info text-dark',
                'description' => 'Treasury operational officer reviewing budget allocations, imprest balance availability, and financial records.',
            ],
            'Treasury Finance Officer' => [
                'level'       => 'NPC Treasury',
                'level_code'  => 'npc_treasury',
                'badge_class' => 'bg-secondary',
                'description' => 'Provincial finance analyst examining cash allocations, distributions, and TOD imprest requisitions.',
            ],
            'Institution Administrator' => [
                'level'       => 'Provincial Institution',
                'level_code'  => 'provincial_institution',
                'badge_class' => 'bg-warning text-dark',
                'description' => 'Head of institutional finance/administration certifying imprest requests and managing department personnel accounts.',
            ],
            'Institution Officer' => [
                'level'       => 'Provincial Institution',
                'level_code'  => 'provincial_institution',
                'badge_class' => 'bg-light text-dark border',
                'description' => 'Departmental accountant or clerk preparing and submitting monthly imprest requisitions for approval.',
            ],
            'Auditor' => [
                'level'       => 'Independent Provincial Oversight',
                'level_code'  => 'oversight',
                'badge_class' => 'bg-dark',
                'description' => 'Internal and statutory auditor with read-only inspection access across all departmental vote appropriations and ledger journals.',
            ],
            'Report Viewer' => [
                'level'       => 'Restricted Read-Only',
                'level_code'  => 'viewer',
                'badge_class' => 'bg-secondary',
                'description' => 'Read-only statistical reporting access for non-operational review and dashboard analytics.',
            ],
        ];

        $totalRoles = $roles->count();
        $totalPermissions = Permission::count();
        $totalUsersWithRoles = User::role($standardRoleNames)->count();
        $superAdminCount = User::role('Super Administrator')->count();

        return view('roles_permissions.index', compact(
            'roles',
            'permissionGroups',
            'roleMetadata',
            'totalRoles',
            'totalPermissions',
            'totalUsersWithRoles',
            'superAdminCount'
        ));
    }
}
