<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Institution;
use App\Models\ObjectCode;
use App\Models\Programme;
use App\Models\Project;
use App\Models\SubProject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Super Admin
        $this->superAdmin = User::firstOrCreate(
            ['email' => 'admin@npc.gov.lk'],
            [
                'name'          => 'Super Admin',
                'nic'           => '198011112222',
                'mobile_number' => '+94 77 111 2222',
                'user_level'    => 'npc_treasury',
                'password'      => Hash::make('password123'),
                'is_active'     => true,
            ]
        );
        $this->superAdmin->syncRoles(['Super Admin']);

        // 2. Regular non-Super-Admin user
        $inst = Institution::first();
        $this->regularUser = User::firstOrCreate(
            ['email' => 'officer@test.npc.gov.lk'],
            [
                'name'           => 'Regular Officer',
                'nic'            => '199011119999',
                'mobile_number'  => '+94 77 999 8888',
                'user_level'     => 'provincial_institution',
                'institution_id' => $inst?->id,
                'password'       => Hash::make('password123'),
                'is_active'      => true,
            ]
        );
        $this->regularUser->syncRoles(['Institution User']);
    }

    protected function tearDown(): void
    {
        Role::where('name', 'like', 'Custom Auditor %')
            ->orWhere('name', 'like', 'Test Modifiable Role %')
            ->orWhere('name', 'like', 'Renamed Modifiable Role %')
            ->get()
            ->each(function (Role $role) {
                $role->syncPermissions([]);
                $role->delete();
            });

        Permission::where('name', 'like', 'export-audit-warrants-%')
            ->orWhere('name', 'like', 'temp-edit-perm-%')
            ->orWhere('name', 'like', 'updated-edit-perm-%')
            ->orWhere('name', 'like', 'test-auto-super-perm-%')
            ->get()
            ->each(function (Permission $perm) {
                $perm->syncRoles([]);
                $perm->delete();
            });

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    /**
     * Test non-super admin cannot access role or permission management routes.
     */
    public function test_non_super_admin_cannot_access_role_and_permission_management(): void
    {
        $role = Role::first();
        $perm = Permission::first();

        // Index
        $this->actingAs($this->regularUser)->get(route('roles-permissions.index'))->assertStatus(403);

        // Role Routes
        $this->actingAs($this->regularUser)->get(route('roles.create'))->assertStatus(403);
        $this->actingAs($this->regularUser)->post(route('roles.store'), ['name' => 'Hacker Role'])->assertStatus(403);
        $this->actingAs($this->regularUser)->get(route('roles.edit', $role))->assertStatus(403);
        $this->actingAs($this->regularUser)->put(route('roles.update', $role), ['name' => 'Hacked Role'])->assertStatus(403);

        // Permission Routes
        $this->actingAs($this->regularUser)->get(route('permissions.create'))->assertStatus(403);
        $this->actingAs($this->regularUser)->post(route('permissions.store'), ['name' => 'hack-perm'])->assertStatus(403);
        $this->actingAs($this->regularUser)->get(route('permissions.edit', $perm))->assertStatus(403);
        $this->actingAs($this->regularUser)->put(route('permissions.update', $perm), ['name' => 'hacked-perm'])->assertStatus(403);
    }

    /**
     * Test super admin can view roles index and see active roles & permissions tabs.
     */
    public function test_super_admin_can_view_roles_and_permissions_index(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('roles-permissions.index'));
        $response->assertStatus(200);
        $response->assertSee('Statutory Roles &amp; Permissions Matrix', false);
        $response->assertSee('Create Role');
        $response->assertSee('Create Permission');
        $response->assertSee('Role-Permission Matrix');
        $response->assertSee('Role Directory &amp; Specifications', false);
        $response->assertSee('Permissions Directory', false);
    }

    /**
     * Test super admin can create a new role with assigned permissions.
     */
    public function test_super_admin_can_create_role_with_permissions(): void
    {
        $roleName = 'Custom Auditor ' . time();
        $permissions = ['view-reports', 'view-audit-logs'];

        $createViewRes = $this->actingAs($this->superAdmin)->get(route('roles.create'));
        $createViewRes->assertStatus(200);
        $createViewRes->assertSee('Create New System Role');

        $response = $this->actingAs($this->superAdmin)->post(route('roles.store'), [
            'name'        => $roleName,
            'permissions' => $permissions,
        ]);

        $response->assertRedirect(route('roles-permissions.index'));
        $response->assertSessionHas('success');

        $role = Role::where('name', $roleName)->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('view-reports'));
        $this->assertTrue($role->hasPermissionTo('view-audit-logs'));
        $this->assertFalse($role->hasPermissionTo('create-users'));

        // Check AuditLog
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'CREATE_ROLE',
            'table_name' => 'roles',
            'record_id'  => $role->id,
            'user_id'    => $this->superAdmin->id,
        ]);
    }

    /**
     * Test super admin can edit an existing role and modify its permissions.
     */
    public function test_super_admin_can_edit_role_and_its_permissions(): void
    {
        $role = Role::create(['name' => 'Test Modifiable Role ' . time(), 'guard_name' => 'web']);
        $role->givePermissionTo('view-dashboard');

        $editViewRes = $this->actingAs($this->superAdmin)->get(route('roles.edit', $role));
        $editViewRes->assertStatus(200);
        $editViewRes->assertSee('Edit Role &amp; Permissions', false);
        $editViewRes->assertSee($role->name);

        $newRoleName = 'Renamed Modifiable Role ' . time();
        $newPermissions = ['view-imprest', 'request-imprest'];

        $updateRes = $this->actingAs($this->superAdmin)->put(route('roles.update', $role), [
            'name'        => $newRoleName,
            'permissions' => $newPermissions,
        ]);

        $updateRes->assertRedirect(route('roles-permissions.index'));
        $updateRes->assertSessionHas('success');

        $role->refresh();
        $this->assertEquals($newRoleName, $role->name);
        $this->assertTrue($role->hasPermissionTo('view-imprest'));
        $this->assertTrue($role->hasPermissionTo('request-imprest'));
        $this->assertFalse($role->hasPermissionTo('view-dashboard')); // Revoked

        // Check AuditLog
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'UPDATE_ROLE',
            'table_name' => 'roles',
            'record_id'  => $role->id,
            'user_id'    => $this->superAdmin->id,
        ]);
    }

    /**
     * Test validation prevents duplicate role names.
     */
    public function test_cannot_create_duplicate_role_name(): void
    {
        $existing = Role::first();

        $response = $this->actingAs($this->superAdmin)->post(route('roles.store'), [
            'name' => $existing->name,
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    /**
     * Test super admin can create a new permission and assign to roles.
     */
    public function test_super_admin_can_create_permission(): void
    {
        $permName = 'export-audit-warrants-' . time();

        $createViewRes = $this->actingAs($this->superAdmin)->get(route('permissions.create'));
        $createViewRes->assertStatus(200);
        $createViewRes->assertSee('Create New Permission');

        $storeRes = $this->actingAs($this->superAdmin)->post(route('permissions.store'), [
            'name'  => $permName,
            'roles' => ['Super Admin'],
        ]);

        $storeRes->assertRedirect(route('roles-permissions.index'));
        $storeRes->assertSessionHas('success');

        $perm = Permission::where('name', $permName)->first();
        $this->assertNotNull($perm);
        $this->assertTrue($perm->hasRole('Super Admin'));

        // Check AuditLog
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'CREATE_PERMISSION',
            'table_name' => 'permissions',
            'record_id'  => $perm->id,
            'user_id'    => $this->superAdmin->id,
        ]);
    }

    /**
     * Test super admin can edit an existing permission.
     */
    public function test_super_admin_can_edit_permission(): void
    {
        $perm = Permission::create(['name' => 'temp-edit-perm-' . time(), 'guard_name' => 'web']);

        $editViewRes = $this->actingAs($this->superAdmin)->get(route('permissions.edit', $perm));
        $editViewRes->assertStatus(200);
        $editViewRes->assertSee('Edit Operational Permission');
        $editViewRes->assertSee($perm->name);

        $newPermName = 'updated-edit-perm-' . time();

        $updateRes = $this->actingAs($this->superAdmin)->put(route('permissions.update', $perm), [
            'name'  => $newPermName,
            'roles' => ['Super Admin'],
        ]);

        $updateRes->assertRedirect(route('roles-permissions.index'));
        $updateRes->assertSessionHas('success');

        $perm->refresh();
        $this->assertEquals($newPermName, $perm->name);
        $this->assertTrue($perm->hasRole('Super Admin'));

        // Check AuditLog
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'UPDATE_PERMISSION',
            'table_name' => 'permissions',
            'record_id'  => $perm->id,
            'user_id'    => $this->superAdmin->id,
        ]);
    }

    /**
     * Test validation rejects invalid permission name format.
     */
    public function test_permission_name_validation(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('permissions.store'), [
            'name' => 'Invalid Permission Name With Spaces!',
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    /**
     * Test only Super Admin can see and execute delete actions on Budget Classifications (Programmes, Projects, Sub-Projects).
     */
    public function test_budget_classifications_delete_restricted_to_super_admin(): void
    {
        $suffix = (string) rand(800, 999);
        $programme = Programme::create([
            'code' => 'P' . $suffix,
            'name' => 'Temp Test Programme ' . $suffix,
            'is_active' => true,
        ]);
        $project = Project::create([
            'code' => 'J' . $suffix,
            'name' => 'Temp Test Project ' . $suffix,
            'is_active' => true,
        ]);
        $subProject = SubProject::create([
            'code' => '9' . $suffix,
            'name' => 'Temp Test SubProject ' . $suffix,
            'is_active' => true,
        ]);

        // Non-super-admin cannot delete any classification
        $this->actingAs($this->regularUser)
            ->delete(route('budget-classifications.programmes.destroy', $programme))
            ->assertStatus(403);
        $this->actingAs($this->regularUser)
            ->delete(route('budget-classifications.projects.destroy', $project))
            ->assertStatus(403);
        $this->actingAs($this->regularUser)
            ->delete(route('budget-classifications.sub-projects.destroy', $subProject))
            ->assertStatus(403);

        // Super Admin sees Delete buttons on all 3 tabs
        $viewRes = $this->actingAs($this->superAdmin)->get(route('budget-classifications.index'));
        $viewRes->assertStatus(200);
        $viewRes->assertSee(route('budget-classifications.programmes.destroy', $programme), false);
        $viewRes->assertSee(route('budget-classifications.projects.destroy', $project), false);
        $viewRes->assertSee(route('budget-classifications.sub-projects.destroy', $subProject), false);

        // Super Admin deletes Programme, Project, and Sub-Project
        $this->actingAs($this->superAdmin)
            ->delete(route('budget-classifications.programmes.destroy', $programme))
            ->assertRedirect(route('budget-classifications.index', ['tab' => 'programmes']));
        $this->assertDatabaseMissing('programmes', ['id' => $programme->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DELETE_PROGRAMME', 'record_id' => $programme->id]);

        $this->actingAs($this->superAdmin)
            ->delete(route('budget-classifications.projects.destroy', $project))
            ->assertRedirect(route('budget-classifications.index', ['tab' => 'projects']));
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DELETE_PROJECT', 'record_id' => $project->id]);

        $this->actingAs($this->superAdmin)
            ->delete(route('budget-classifications.sub-projects.destroy', $subProject))
            ->assertRedirect(route('budget-classifications.index', ['tab' => 'sub_projects']));
        $this->assertDatabaseMissing('sub_projects', ['id' => $subProject->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DELETE_SUB_PROJECT', 'record_id' => $subProject->id]);

        // 4. Object Code CRUD (stored in `object_code` table) - Super Admin Only
        $ocCode = '9' . $suffix;
        $this->actingAs($this->regularUser)
            ->post(route('budget-classifications.object-codes.store'), [
                'code'        => $ocCode,
                'description' => 'Blocked Object Code',
            ])
            ->assertStatus(403);

        $this->actingAs($this->superAdmin)
            ->post(route('budget-classifications.object-codes.store'), [
                'code'        => $ocCode,
                'description' => 'Temp Test Object Code',
            ])
            ->assertRedirect(route('budget-classifications.index', ['tab' => 'object_codes']));

        $objectCode = ObjectCode::where('code', $ocCode)->first();
        $this->assertNotNull($objectCode);
        $this->assertDatabaseHas('object_code', ['code' => $ocCode, 'description' => 'Temp Test Object Code']);

        $this->actingAs($this->superAdmin)
            ->put(route('budget-classifications.object-codes.update', $objectCode), [
                'description' => 'Updated Test Object Code',
                'is_active'   => 1,
            ])
            ->assertRedirect(route('budget-classifications.index', ['tab' => 'object_codes']));
        $this->assertDatabaseHas('object_code', ['id' => $objectCode->id, 'description' => 'Updated Test Object Code']);

        $this->actingAs($this->regularUser)
            ->delete(route('budget-classifications.object-codes.destroy', $objectCode))
            ->assertStatus(403);

        $this->actingAs($this->superAdmin)
            ->delete(route('budget-classifications.object-codes.destroy', $objectCode))
            ->assertRedirect(route('budget-classifications.index', ['tab' => 'object_codes']));
        $this->assertDatabaseMissing('object_code', ['id' => $objectCode->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DELETE_OBJECT_CODE', 'record_id' => $objectCode->id]);
    }

    /**
     * Test Super Admin automatically passes all permissions and can create a Super Administrator user while non-super-admins cannot.
     */
    public function test_super_admin_has_all_permissions_and_can_create_super_admin_user(): void
    {
        // 1. Newly created permission without checking Super Admin is auto-assigned to Super Admin
        $permName = 'test-auto-super-perm-' . time();
        $this->actingAs($this->superAdmin)->post(route('permissions.store'), [
            'name'  => $permName,
            'roles' => ['Treasury User'],
        ])->assertRedirect(route('roles-permissions.index'));

        $perm = Permission::where('name', $permName)->first();
        $this->assertNotNull($perm);
        $this->assertTrue($perm->hasRole('Super Admin'));
        $this->assertTrue($this->superAdmin->fresh()->can($permName));
        $this->assertTrue($this->superAdmin->can('any-arbitrary-future-permission'));

        // 2. Super Admin can see and create a user with Super Admin role
        $createPage = $this->actingAs($this->superAdmin)->get(route('users.create'));
        $createPage->assertStatus(200);
        $this->assertContains('Super Admin', $createPage->viewData('assignableRoles'));

        $uNum = time() . rand(10, 99);
        $storeRes = $this->actingAs($this->superAdmin)->post(route('users.store'), [
            'name'                  => 'Secondary Super Admin',
            'nic'                   => '1981' . substr($uNum, -8),
            'email'                 => 'super2.' . $uNum . '@npc.gov.lk',
            'mobile_number'         => '+94 77 ' . substr($uNum, -7),
            'designation'           => 'Chief Accountant',
            'user_level'            => 'npc_treasury',
            'role'                  => 'Super Admin',
            'password'              => 'SuperSecret123!',
            'password_confirmation' => 'SuperSecret123!',
            'is_active'             => '1',
        ]);

        $newSuperAdmin = User::where('email', 'super2.' . $uNum . '@npc.gov.lk')->first();
        $this->assertNotNull($newSuperAdmin);
        $this->assertTrue($newSuperAdmin->isSuperAdmin());
        $storeRes->assertRedirect(route('users.show', $newSuperAdmin));

        // 3. Treasury Admin (non-super-admin) cannot create a Super Admin user
        $treasuryAdmin = User::create([
            'name'          => 'Treasury Admin Tester',
            'nic'           => '1982' . substr($uNum, -8),
            'email'         => 'tadmin.' . $uNum . '@npc.gov.lk',
            'mobile_number' => '+94 76 ' . substr($uNum, -7),
            'user_level'    => 'npc_treasury',
            'password'      => Hash::make('password123'),
            'is_active'     => true,
        ]);
        $treasuryAdmin->syncRoles(['Treasury Admin']);

        $blockedRes = $this->actingAs($treasuryAdmin)->post(route('users.store'), [
            'name'                  => 'Unauthorized Super Admin',
            'nic'                   => '1983' . substr($uNum, -8),
            'email'                 => 'unauth.super.' . $uNum . '@npc.gov.lk',
            'mobile_number'         => '+94 75 ' . substr($uNum, -7),
            'user_level'            => 'npc_treasury',
            'role'                  => 'Super Admin',
            'password'              => 'SuperSecret123!',
            'password_confirmation' => 'SuperSecret123!',
        ]);
        $blockedRes->assertSessionHasErrors(['role']);

        // Clean up created user/permission in case non-transactional tables exist
        $newSuperAdmin->syncRoles([]);
        $newSuperAdmin->delete();
        $treasuryAdmin->syncRoles([]);
        $treasuryAdmin->delete();
        $perm->delete();
    }
}
