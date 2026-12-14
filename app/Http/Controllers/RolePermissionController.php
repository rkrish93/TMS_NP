<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            /** @var User $actor */
            $actor = Auth::user();
            abort_if(!$actor || !$actor->isSuperAdmin(), 403, 'Access Restricted: Only Super Administrators are authorized to manage Roles & Permissions.');
            return $next($request);
        });
    }

    /**
     * Display the Roles and Permissions matrix and directories.
     */
    public function index()
    {
        // Load all system roles with their permissions and users
        $roles = Role::with(['permissions', 'users'])
            ->get()
            ->sortBy(function ($role) {
                $ranks = User::roleRanks();
                return -($ranks[$role->name] ?? 10);
            })
            ->values();

        // Load all permissions with their assigned roles
        $permissions = Permission::with('roles')
            ->orderBy('name')
            ->get();

        // Grouped permissions (incorporating static modules + any custom permissions)
        $permissionGroups = $this->getGroupedPermissions();

        // Metadata on role descriptions, levels, ranks
        $roleMetadata = $this->getRoleMetadata();

        $totalRoles = $roles->count();
        $totalPermissions = $permissions->count();
        $totalUsersWithRoles = User::has('roles')->count();
        $superAdminCount = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['Super Admin', 'Super Administrator']);
        })->count();

        return view('roles_permissions.index', compact(
            'roles',
            'permissions',
            'permissionGroups',
            'roleMetadata',
            'totalRoles',
            'totalPermissions',
            'totalUsersWithRoles',
            'superAdminCount'
        ));
    }

    /**
     * Show form to create a new role.
     */
    public function createRole()
    {
        $permissionGroups = $this->getGroupedPermissions();
        return view('roles_permissions.create_role', compact('permissionGroups'));
    }

    /**
     * Store a newly created role with its assigned permissions.
     */
    public function storeRole(Request $request)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.unique' => "A role named '{$request->input('name')}' already exists in the system.",
        ]);

        $role = Role::create([
            'name'       => trim($validated['name']),
            'guard_name' => 'web',
        ]);

        if (!empty($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'CREATE_ROLE',
            'table_name'   => 'roles',
            'record_id'    => $role->id,
            'old_values'   => null,
            'new_values'   => [
                'name'        => $role->name,
                'permissions' => $role->permissions->pluck('name')->toArray(),
            ],
            'performed_at' => now(),
        ]);

        return redirect()->route('roles-permissions.index')
            ->with('success', "Role '{$role->name}' was created successfully with " . count($validated['permissions'] ?? []) . " permission(s).");
    }

    /**
     * Show form to edit role and its permissions.
     */
    public function editRole(Role $role)
    {
        $role->load('permissions');
        $permissionGroups = $this->getGroupedPermissions();
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        $roleMetadata = $this->getRoleMetadata();

        return view('roles_permissions.edit_role', compact(
            'role',
            'permissionGroups',
            'rolePermissions',
            'roleMetadata'
        ));
    }

    /**
     * Update specified role and sync its permissions.
     */
    public function updateRole(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:100', 'unique:roles,name,' . $role->id],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $oldValues = [
            'name'        => $role->name,
            'permissions' => $role->permissions->pluck('name')->toArray(),
        ];

        // Root Super Admin role name is immutable and always retains ALL system permissions
        if (in_array($role->name, ['Super Admin', 'Super Administrator'], true)) {
            $role->syncPermissions(Permission::pluck('name')->toArray());
        } else {
            $role->name = trim($validated['name']);
            $role->save();

            // Sync selected permissions
            $role->syncPermissions($validated['permissions'] ?? []);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'UPDATE_ROLE',
            'table_name'   => 'roles',
            'record_id'    => $role->id,
            'old_values'   => $oldValues,
            'new_values'   => [
                'name'        => $role->name,
                'permissions' => $role->fresh()->permissions->pluck('name')->toArray(),
            ],
            'performed_at' => now(),
        ]);

        return redirect()->route('roles-permissions.index')
            ->with('success', "Role '{$role->name}' and its permissions have been updated successfully.");
    }

    /**
     * Show form to create a new permission.
     */
    public function createPermission()
    {
        $roles = Role::orderBy('name')->get();
        return view('roles_permissions.create_permission', compact('roles'));
    }

    /**
     * Store a newly created permission in storage.
     */
    public function storePermission(Request $request)
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:100', 'unique:permissions,name', 'regex:/^[a-z0-9\-_]+$/i'],
            'roles'   => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ], [
            'name.unique' => "The permission '{$request->input('name')}' already exists.",
            'name.regex'  => 'The permission name must contain only letters, numbers, hyphens, and underscores (e.g. export-financial-reports).',
        ]);

        $permName = strtolower(trim($validated['name']));

        $permission = Permission::create([
            'name'       => $permName,
            'guard_name' => 'web',
        ]);

        $assignedRoles = $validated['roles'] ?? [];
        $superAdminRole = Role::whereIn('name', ['Super Admin', 'Super Administrator'])->value('name');
        if ($superAdminRole && !in_array($superAdminRole, $assignedRoles, true)) {
            $assignedRoles[] = $superAdminRole;
        }
        if (!empty($assignedRoles)) {
            $permission->syncRoles($assignedRoles);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'CREATE_PERMISSION',
            'table_name'   => 'permissions',
            'record_id'    => $permission->id,
            'old_values'   => null,
            'new_values'   => [
                'name'  => $permission->name,
                'roles' => $permission->roles->pluck('name')->toArray(),
            ],
            'performed_at' => now(),
        ]);

        return redirect()->route('roles-permissions.index')
            ->with('success', "Permission '{$permission->name}' has been created and assigned to " . count($assignedRoles) . " role(s).");
    }

    /**
     * Show form to edit an existing permission.
     */
    public function editPermission(Permission $permission)
    {
        $permission->load('roles');
        $roles = Role::orderBy('name')->get();
        $permissionRoles = $permission->roles->pluck('name')->toArray();

        return view('roles_permissions.edit_permission', compact(
            'permission',
            'roles',
            'permissionRoles'
        ));
    }

    /**
     * Update specified permission in storage.
     */
    public function updatePermission(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'name'    => ['required', 'string', 'max:100', 'unique:permissions,name,' . $permission->id, 'regex:/^[a-z0-9\-_]+$/i'],
            'roles'   => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ], [
            'name.unique' => "The permission '{$request->input('name')}' is already taken.",
            'name.regex'  => 'The permission name must contain only letters, numbers, hyphens, and underscores.',
        ]);

        $oldValues = [
            'name'  => $permission->name,
            'roles' => $permission->roles->pluck('name')->toArray(),
        ];

        $permission->name = strtolower(trim($validated['name']));
        $permission->save();

        if (isset($validated['roles'])) {
            $assignedRoles = $validated['roles'];
            $superAdminRole = Role::whereIn('name', ['Super Admin', 'Super Administrator'])->value('name');
            if ($superAdminRole && !in_array($superAdminRole, $assignedRoles, true)) {
                $assignedRoles[] = $superAdminRole;
            }
            $permission->syncRoles($assignedRoles);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AuditLog::create([
            'user_id'      => Auth::id(),
            'action'       => 'UPDATE_PERMISSION',
            'table_name'   => 'permissions',
            'record_id'    => $permission->id,
            'old_values'   => $oldValues,
            'new_values'   => [
                'name'  => $permission->name,
                'roles' => $permission->fresh()->roles->pluck('name')->toArray(),
            ],
            'performed_at' => now(),
        ]);

        return redirect()->route('roles-permissions.index')
            ->with('success', "Permission '{$permission->name}' was updated successfully.");
    }

    /**
     * Dynamic permission groupings across standard functional domains plus custom additions.
     */
    protected function getGroupedPermissions(): array
    {
        $allPermissions = Permission::orderBy('name')->get();
        $assignedPermNames = [];

        $groups = [
            'Core Treasury & Dashboard' => [
                'icon'        => 'bi-speedometer2',
                'description' => 'Executive Treasury dashboard and overview analytics',
                'permissions' => [
                    'view-dashboard',
                ],
            ],
            'Budget Management Menus & Operations' => [
                'icon'        => 'bi-calendar-check',
                'description' => 'Budget votes, classifications, grant allocations, revisions and distributions',
                'permissions' => [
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
                ],
            ],
            'TOD Management Menus' => [
                'icon'        => 'bi-bank2',
                'description' => 'Received Imprest from TOD and TOD Imprest Types configuration',
                'permissions' => [
                    'view-tod-imprests',
                    'manage-tod-imprest-types',
                ],
            ],
            'Imprest Management Menus & Workflow' => [
                'icon'        => 'bi-cash-stack',
                'description' => 'Institution Imprests, Request Imprest, and 4-step certification/issuance workflow',
                'permissions' => [
                    'view-imprest',
                    'request-imprest',
                    'certify-imprest',
                    'check-imprest-availability',
                    'issue-imprest',
                ],
            ],
            'Settings Menus' => [
                'icon'        => 'bi-sliders',
                'description' => 'System configuration settings such as Imprest Types (Recurrent, Capital, Line Ministry)',
                'permissions' => [
                    'manage-imprest-type-settings',
                ],
            ],
            'Governance, Institutions & User Administration' => [
                'icon'        => 'bi-buildings',
                'description' => 'Provincial institutions, user accounts, roles/permissions, and approval workflow',
                'permissions' => [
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

        foreach ($groups as $g) {
            foreach ($g['permissions'] as $pName) {
                $assignedPermNames[] = $pName;
            }
        }

        // Attach any newly created or custom permissions
        $customPerms = $allPermissions->filter(function ($p) use ($assignedPermNames) {
            return !in_array($p->name, $assignedPermNames);
        })->pluck('name')->toArray();

        if (!empty($customPerms)) {
            $groups['Additional & Custom Permissions'] = [
                'icon'        => 'bi-stars',
                'description' => 'User-created custom and operational permissions',
                'permissions' => $customPerms,
            ];
        }

        return $groups;
    }

    /**
     * Standard role metadata dictionary.
     */
    protected function getRoleMetadata(): array
    {
        return [
            'Super Admin' => [
                'level'       => 'All Levels (Global)',
                'level_code'  => 'global',
                'badge_class' => 'bg-danger',
                'description' => 'Complete statutory authority over all Treasury operations, budget classifications, user provisioning, roles & permissions, and audit management.',
            ],
            'Treasury Admin' => [
                'level'       => 'NPC Treasury',
                'level_code'  => 'npc_treasury',
                'badge_class' => 'bg-primary',
                'description' => 'Senior Provincial Treasury administrator approving budget allocations, supplementary votes, imprest issuances, and overseeing institutional users.',
            ],
            'Treasury User' => [
                'level'       => 'NPC Treasury',
                'level_code'  => 'npc_treasury',
                'badge_class' => 'bg-info text-dark',
                'description' => 'Provincial Treasury officer managing budget allocations, TOD imprest receipts, fund availability verification, and operational records.',
            ],
            'Institution Admin' => [
                'level'       => 'Provincial Institution',
                'level_code'  => 'provincial_institution',
                'badge_class' => 'bg-warning text-dark',
                'description' => 'Head of institutional finance/administration certifying imprest requests and managing department user accounts.',
            ],
            'Institution User' => [
                'level'       => 'Provincial Institution',
                'level_code'  => 'provincial_institution',
                'badge_class' => 'bg-success',
                'description' => 'Departmental officer preparing and submitting monthly imprest requests and monitoring assigned institutional allocations.',
            ],
        ];
    }
}
