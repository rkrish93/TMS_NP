<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Institution;
use App\Models\AuditLog;
use App\Models\InstitutionImprestRequest;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $treasuryAdmin;
    protected User $instituteAdmin;
    protected User $instituteOfficer;
    protected User $auditor;
    protected Institution $rdhsInstitution;
    protected Institution $doeInstitution;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rdhsInstitution = Institution::where('head_no', '450')
            ->orWhere('name', 'like', '%Health%')
            ->first() ?? Institution::first();

        $this->doeInstitution = Institution::where('head_no', '460')
            ->orWhere('name', 'like', '%Education%')
            ->first() ?? Institution::skip(1)->first();

        // 1. Super Admin
        $this->superAdmin = User::where('email', 'admin@npc.gov.lk')->first();
        if (!$this->superAdmin) {
            $this->superAdmin = User::create([
                'name'          => 'Super Administrator',
                'nic'           => '198011112222',
                'email'         => 'admin@npc.gov.lk',
                'mobile_number' => '+94 77 111 2222',
                'user_level'    => 'npc_treasury',
                'password'      => Hash::make('password123'),
                'is_active'     => true,
            ]);
        }
        $this->superAdmin->syncRoles(['Super Administrator', 'Treasury Administrator']);

        // 2. Treasury Administrator
        $this->treasuryAdmin = User::where('email', 'approver@npc.gov.lk')->first();
        if (!$this->treasuryAdmin) {
            $this->treasuryAdmin = User::create([
                'name'          => 'Treasury Administrator',
                'nic'           => '198233334444',
                'email'         => 'approver@npc.gov.lk',
                'mobile_number' => '+94 77 333 4444',
                'user_level'    => 'npc_treasury',
                'password'      => Hash::make('password123'),
                'is_active'     => true,
            ]);
        }
        $this->treasuryAdmin->syncRoles(['Treasury Administrator']);

        // 3. Institution Admin (RDHS Jaffna)
        $this->instituteAdmin = User::where('email', 'rdhs.admin@npc.gov.lk')->first();
        if (!$this->instituteAdmin) {
            $this->instituteAdmin = User::create([
                'name'           => 'RDHS Admin Head',
                'nic'            => '198355556666',
                'email'          => 'rdhs.admin@npc.gov.lk',
                'mobile_number'  => '+94 77 555 6666',
                'institution_id' => $this->rdhsInstitution->id,
                'user_level'     => 'provincial_institution',
                'password'       => Hash::make('password123'),
                'is_active'      => true,
            ]);
        }
        $this->instituteAdmin->syncRoles(['Institution Administrator']);

        // 4. Institution Officer (RDHS Jaffna)
        $this->instituteOfficer = User::where('email', 'rdhs.jaffna@npc.gov.lk')->first();
        if (!$this->instituteOfficer) {
            $this->instituteOfficer = User::create([
                'name'           => 'RDHS Finance Officer',
                'nic'            => '198477778888',
                'email'          => 'rdhs.jaffna@npc.gov.lk',
                'mobile_number'  => '+94 77 777 8888',
                'institution_id' => $this->rdhsInstitution->id,
                'user_level'     => 'provincial_institution',
                'password'       => Hash::make('password123'),
                'is_active'      => true,
            ]);
        }
        $this->instituteOfficer->syncRoles(['Institution Officer']);

        // 5. Auditor
        $this->auditor = User::firstOrCreate(
            ['email' => 'auditor@npc.gov.lk'],
            [
                'name'          => 'Provincial Auditor',
                'nic'           => '197999990000',
                'mobile_number' => '+94 77 999 0000',
                'user_level'    => 'npc_treasury',
                'password'      => Hash::make('password123'),
                'is_active'     => true,
            ]
        );
        $this->auditor->syncRoles(['Auditor']);
    }

    protected function tearDown(): void
    {
        InstitutionImprestRequest::where('description', 'like', '%Test Imprest Request with financial history%')->delete();
        User::where('id', '>', 6)->delete();
        AuditLog::where('record_id', '>', 6)->where('table_name', 'users')->delete();
        parent::tearDown();
    }

    public function test_guest_is_redirected_from_user_management(): void
    {
        $response = $this->get(route('users.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_super_admin_can_view_user_index_with_kpi_and_filters(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('users.index'));
        $response->assertStatus(200);
        $response->assertSee('User Management Directory');
        $response->assertSee('TOTAL REGISTERED USERS');
        $response->assertSee('ACTIVE ACCOUNTS');
        $response->assertSee('NPC TREASURY USERS');
        $response->assertSee('PROVINCIAL INSTITUTIONS');
        $response->assertSee($this->superAdmin->name);
        $response->assertSee($this->instituteAdmin->name);

        // Filter by user level
        $filterResponse = $this->actingAs($this->superAdmin)->get(route('users.index', ['user_level' => 'provincial_institution']));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee($this->instituteAdmin->name);
    }

    public function test_institution_user_is_strictly_scoped_to_their_institution_users(): void
    {
        // RDHS Institution Admin visits user index
        $response = $this->actingAs($this->instituteAdmin)->get(route('users.index'));
        $response->assertStatus(200);

        // Should see users belonging to RDHS
        $response->assertSee($this->instituteAdmin->name);
        $response->assertSee($this->instituteOfficer->name);

        // Must NOT see central Treasury admin or other institutions' users
        $response->assertDontSee($this->superAdmin->name);
    }

    public function test_can_create_new_user_with_npc_treasury_level(): void
    {
        $uniqueNum = time();
        $payload = [
            'name'                  => 'K. Treasury Examiner',
            'nic'                   => '1990' . substr($uniqueNum, -8),
            'email'                 => 'examiner.' . $uniqueNum . '@npc.gov.lk',
            'mobile_number'         => '+94 77 ' . substr($uniqueNum, -7),
            'designation'           => 'Treasury Examiner',
            'user_level'            => 'npc_treasury',
            'role'                  => 'Treasury Officer',
            'password'              => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'is_active'             => '1',
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('users.store'), $payload);

        $user = User::where('email', $payload['email'])->first();
        $this->assertNotNull($user);
        $this->assertEquals('K. Treasury Examiner', $user->name);
        $this->assertEquals('npc_treasury', $user->user_level);
        $this->assertTrue($user->hasRole('Treasury Officer'));
        $this->assertTrue($user->is_active);

        // Check redirect to profile with success
        $response->assertRedirect(route('users.show', $user));

        // Check AuditLog was created (Requirement 10)
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'CREATE_USER',
            'table_name' => 'users',
            'record_id'  => $user->id,
        ]);
    }

    public function test_can_create_new_user_with_provincial_institution_level(): void
    {
        $uniqueNum = time() + 10;
        $payload = [
            'name'                  => 'V. Education Clerk',
            'nic'                   => '1992' . substr($uniqueNum, -8),
            'email'                 => 'educlerk.' . $uniqueNum . '@npc.gov.lk',
            'mobile_number'         => '+94 77 ' . substr($uniqueNum, -7),
            'designation'           => 'Accounts Clerk',
            'user_level'            => 'provincial_institution',
            'institution_id'        => $this->doeInstitution->id,
            'role'                  => 'Institution Officer',
            'password'              => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'is_active'             => '1',
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('users.store'), $payload);

        $user = User::where('email', $payload['email'])->first();
        $this->assertNotNull($user);
        $this->assertEquals($this->doeInstitution->id, $user->institution_id);
        $this->assertEquals('provincial_institution', $user->user_level);
        $this->assertTrue($user->hasRole('Institution Officer'));
    }

    public function test_validation_enforces_unique_nic_phone_and_email(): void
    {
        $existing = $this->superAdmin;

        $payload = [
            'name'                  => 'Duplicate Tester',
            'nic'                   => $existing->nic,
            'email'                 => $existing->email,
            'mobile_number'         => $existing->mobile_number,
            'user_level'            => 'npc_treasury',
            'role'                  => 'Treasury Officer',
            'password'              => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('users.store'), $payload);
        $response->assertSessionHasErrors(['nic', 'email', 'mobile_number']);
    }

    public function test_validation_requires_institution_when_provincial_institution_selected(): void
    {
        $payload = [
            'name'                  => 'Missing Inst User',
            'nic'                   => '199512345678',
            'email'                 => 'missing.inst@npc.gov.lk',
            'mobile_number'         => '+94 77 987 6543',
            'user_level'            => 'provincial_institution',
            'institution_id'        => '', // missing
            'role'                  => 'Institution Officer',
            'password'              => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('users.store'), $payload);
        $response->assertSessionHasErrors(['institution_id']);
    }

    public function test_institution_admin_cannot_assign_treasury_roles_and_can_assign_registered_institution(): void
    {
        // 1. Institution Admin tries to create a Treasury role user -> blocked
        $payload1 = [
            'name'                  => 'Unauthorized Treasury Officer',
            'nic'                   => '199312345678',
            'email'                 => 'unauth1.' . time() . '@npc.gov.lk',
            'mobile_number'         => '+94 77 222 3344',
            'user_level'            => 'npc_treasury',
            'role'                  => 'Treasury Administrator',
            'password'              => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ];

        $res1 = $this->actingAs($this->instituteAdmin)->post(route('users.store'), $payload1);
        $res1->assertSessionHasErrors(['role', 'user_level']);

        // 2. Can assign user to any registered institution from institution management
        $payload2 = [
            'name'                  => 'Other Inst User',
            'nic'                   => '199412345678',
            'email'                 => 'otherinst.' . time() . '@npc.gov.lk',
            'mobile_number'         => '+94 77 444 5566',
            'user_level'            => 'provincial_institution',
            'institution_id'        => $this->doeInstitution->id,
            'role'                  => 'Institution Officer',
            'password'              => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'is_active'             => '1',
        ];

        $res2 = $this->actingAs($this->instituteAdmin)->post(route('users.store'), $payload2);
        $createdUser = User::where('email', $payload2['email'])->first();
        $this->assertNotNull($createdUser);
        $this->assertEquals($this->doeInstitution->id, $createdUser->institution_id);
    }

    public function test_user_cannot_self_escalate_privileges(): void
    {
        // Institution Admin tries to edit own profile and change role to Super Administrator
        $payload = [
            'name'          => $this->instituteAdmin->name,
            'nic'           => $this->instituteAdmin->nic,
            'email'         => $this->instituteAdmin->email,
            'mobile_number' => $this->instituteAdmin->mobile_number,
            'user_level'    => 'npc_treasury',
            'role'          => 'Super Administrator', // Attempted escalation!
        ];

        $response = $this->actingAs($this->instituteAdmin)->put(route('users.update', $this->instituteAdmin), $payload);
        $response->assertSessionHasErrors(['role']);
    }

    public function test_non_admin_cannot_create_or_delete_users(): void
    {
        // Institution Officer cannot create users
        $createRes = $this->actingAs($this->instituteOfficer)->get(route('users.create'));
        $createRes->assertStatus(403);

        // Institution Officer cannot delete users
        $delRes = $this->actingAs($this->instituteOfficer)->delete(route('users.destroy', $this->instituteAdmin));
        $delRes->assertStatus(403);
    }

    public function test_can_update_user_and_role_change_is_audit_logged(): void
    {
        $targetUser = User::create([
            'name'           => 'Target Test Officer',
            'nic'            => '1985' . rand(10000000, 99999999),
            'email'          => 'target.' . time() . rand(10, 99) . '@npc.gov.lk',
            'mobile_number'  => '+94 77 ' . rand(1000000, 9999999),
            'institution_id' => $this->rdhsInstitution->id,
            'user_level'     => 'provincial_institution',
            'password'       => Hash::make('password123'),
            'is_active'      => true,
        ]);
        $targetUser->syncRoles(['Institution Officer']);

        $updatePayload = [
            'name'          => 'RDHS Senior Finance Officer',
            'nic'           => $targetUser->nic,
            'email'         => $targetUser->email,
            'mobile_number' => '+94 77 ' . rand(1000000, 9999999),
            'designation'   => 'Senior Finance Officer',
            'user_level'    => 'provincial_institution',
            'institution_id'=> $this->rdhsInstitution->id,
            'role'          => 'Report Viewer', // Role changed
            'is_active'     => '1',
        ];

        $response = $this->actingAs($this->superAdmin)->put(route('users.update', $targetUser), $updatePayload);
        $response->assertRedirect(route('users.show', $targetUser));

        $targetUser->refresh();
        $this->assertEquals('RDHS Senior Finance Officer', $targetUser->name);
        $this->assertTrue($targetUser->hasRole('Report Viewer'));

        // Verify Audit Log records role change
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'USER_ROLE_CHANGED',
            'table_name' => 'users',
            'record_id'  => $targetUser->id,
        ]);
    }

    public function test_can_toggle_user_status_and_audit_logged(): void
    {
        $targetUser = User::create([
            'name'           => 'Status Toggle Officer',
            'nic'            => '1986' . rand(10000000, 99999999),
            'email'          => 'toggle.' . time() . rand(10, 99) . '@npc.gov.lk',
            'mobile_number'  => '+94 77 ' . rand(1000000, 9999999),
            'institution_id' => $this->rdhsInstitution->id,
            'user_level'     => 'provincial_institution',
            'password'       => Hash::make('password123'),
            'is_active'      => true,
        ]);
        $targetUser->syncRoles(['Institution Officer']);

        $initialStatus = $targetUser->is_active;

        $response = $this->actingAs($this->superAdmin)->patch(route('users.toggle-status', $targetUser));
        $response->assertRedirect();

        $targetUser->refresh();
        $this->assertNotEquals($initialStatus, $targetUser->is_active);

        // Audit Log verification
        $this->assertDatabaseHas('audit_logs', [
            'action'     => $targetUser->is_active ? 'USER_ACTIVATED' : 'USER_DEACTIVATED',
            'table_name' => 'users',
            'record_id'  => $targetUser->id,
        ]);
    }

    public function test_can_reset_user_password_and_audit_logged(): void
    {
        $targetUser = User::create([
            'name'           => 'Password Reset Officer',
            'nic'            => '1987' . rand(10000000, 99999999),
            'email'          => 'reset.' . time() . rand(10, 99) . '@npc.gov.lk',
            'mobile_number'  => '+94 77 ' . rand(1000000, 9999999),
            'institution_id' => $this->rdhsInstitution->id,
            'user_level'     => 'provincial_institution',
            'password'       => Hash::make('password123'),
            'is_active'      => true,
        ]);
        $targetUser->syncRoles(['Institution Officer']);

        $newPassword = 'BrandNewPassword99!';
        $response = $this->actingAs($this->superAdmin)->post(route('users.reset-password', $targetUser), [
            'password'              => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect();

        $targetUser->refresh();
        $this->assertTrue(Hash::check($newPassword, $targetUser->password));

        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'USER_PASSWORD_RESET',
            'table_name' => 'users',
            'record_id'  => $targetUser->id,
        ]);
    }

    public function test_user_with_financial_transaction_history_cannot_be_deleted_and_is_deactivated_instead(): void
    {
        $uNum = time() . rand(100, 999);
        // 1. Create a user and attach an imprest financial transaction record
        $finUser = User::create([
            'name'           => 'Financial Actor Officer',
            'nic'            => '1987' . substr($uNum, -8),
            'email'          => 'finactor.' . $uNum . '@npc.gov.lk',
            'mobile_number'  => '+94 77 ' . substr($uNum, -7),
            'institution_id' => $this->rdhsInstitution->id,
            'user_level'     => 'provincial_institution',
            'password'       => Hash::make('password123'),
            'is_active'      => true,
        ]);
        $finUser->syncRoles(['Institution Officer']);

        $fy = FinancialYear::first() ?? FinancialYear::create(['year' => 2026, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_active' => true]);
        $vote = Vote::first();
        $head = FinancialHead::first();

        // Attach an imprest request created by this user
        InstitutionImprestRequest::create([
            'institution_id'    => $this->rdhsInstitution->id,
            'financial_year_id' => $fy->id,
            'vote_id'           => $vote->id,
            'financial_head_id' => $head->id,
            'month'             => 11,
            'requested_amount'  => 500000,
            'description'       => 'Test Imprest Request with financial history',
            'status'            => 'submitted',
            'created_by_user_id'=> $finUser->id,
            'reference_no'      => 'IMP-HIST-' . time(),
            'submitted_at'      => now(),
        ]);

        $this->assertTrue($finUser->hasFinancialHistory());

        // Attempt delete
        $response = $this->actingAs($this->superAdmin)->delete(route('users.destroy', $finUser));
        $response->assertRedirect(route('users.index'));

        // Check user was NOT deleted from table
        $this->assertDatabaseHas('users', ['id' => $finUser->id]);

        // Check user was deactivated instead (Requirement 12)
        $finUser->refresh();
        $this->assertFalse($finUser->is_active);

        // Check audit log recorded this safe deactivation
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'USER_DEACTIVATED_FINANCIAL_HISTORY',
            'table_name' => 'users',
            'record_id'  => $finUser->id,
        ]);
    }

    public function test_user_without_financial_history_can_be_deleted(): void
    {
        $uNum = (time() + 100) . rand(100, 999);
        $tempUser = User::create([
            'name'          => 'Temporary User Without History',
            'nic'           => '1999' . substr($uNum, -8),
            'email'         => 'tempuser.' . $uNum . '@npc.gov.lk',
            'mobile_number' => '+94 77 ' . substr($uNum, -7),
            'user_level'    => 'npc_treasury',
            'password'      => Hash::make('password123'),
            'is_active'     => true,
        ]);
        $tempUser->syncRoles(['Report Viewer']);

        $this->assertFalse($tempUser->hasFinancialHistory());

        $response = $this->actingAs($this->superAdmin)->delete(route('users.destroy', $tempUser));
        $response->assertRedirect(route('users.index'));

        // Check user was hard deleted
        $this->assertDatabaseMissing('users', ['id' => $tempUser->id]);
    }

    public function test_roles_filtered_by_user_level(): void
    {
        $treasuryRoles = User::rolesForUserLevel('npc_treasury');
        $this->assertEquals(['Treasury Administrator', 'Treasury Officer'], $treasuryRoles);

        $institutionRoles = User::rolesForUserLevel('provincial_institution');
        $this->assertEquals(['Institution Administrator', 'Institution Officer'], $institutionRoles);

        // Verify create view delivers these roles and all registered institutions to the view
        $response = $this->actingAs($this->superAdmin)->get(route('users.create'));
        $response->assertStatus(200);
        $response->assertViewHas('treasuryRoles', ['Treasury Administrator', 'Treasury Officer']);
        $response->assertViewHas('institutionRoles', ['Institution Administrator', 'Institution Officer']);
        $this->assertEquals(Institution::count(), $response->viewData('institutions')->count());

        // Verify institute admin also receives all registered institutions in the dropdown
        $instAdminResponse = $this->actingAs($this->instituteAdmin)->get(route('users.create'));
        $instAdminResponse->assertStatus(200);
        $this->assertEquals(Institution::count(), $instAdminResponse->viewData('institutions')->count());
    }

    public function test_roles_and_permissions_sidebar_and_access_restricted_to_super_admin(): void
    {
        // 1. Guest redirected
        $guestResponse = $this->get(route('roles-permissions.index'));
        $guestResponse->assertRedirect(route('login'));

        // 2. Non-Super-Admin (Institution Admin) visits dashboard -> cannot see Roles & Permissions link
        $instDashboard = $this->actingAs($this->instituteAdmin)->get(route('dashboard'));
        $instDashboard->assertStatus(200);
        $instDashboard->assertDontSee('Roles & Permissions');

        // 3. Non-Super-Admin visits roles-permissions route directly -> 403 Forbidden
        $forbiddenResponse = $this->actingAs($this->instituteAdmin)->get(route('roles-permissions.index'));
        $forbiddenResponse->assertStatus(403);

        // 4. Super Admin visits dashboard -> can see Roles & Permissions in side menu
        $superDashboard = $this->actingAs($this->superAdmin)->get(route('dashboard'));
        $superDashboard->assertStatus(200);
        $superDashboard->assertSee('Roles & Permissions');

        // 5. Super Admin accesses roles-permissions page -> 200 OK with matrix and all standard roles
        $superResponse = $this->actingAs($this->superAdmin)->get(route('roles-permissions.index'));
        $superResponse->assertStatus(200);
        $superResponse->assertSee('Statutory Roles & Permissions Matrix');
        $superResponse->assertSee('Super Administrator');
        $superResponse->assertSee('Treasury Administrator');
        $superResponse->assertSee('Institution Administrator');
        $superResponse->assertSee('Auditor');
    }

    public function test_logout_buttons_rendered_and_logout_endpoints_work(): void
    {
        // 1. Authenticated user sees logout buttons in navbar and sidebar
        $response = $this->actingAs($this->superAdmin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Logout');
        $response->assertSee('Sign Out / Logout');
        $response->assertSee(route('logout'));

        // 2. POST /logout logs out successfully
        $postLogout = $this->actingAs($this->superAdmin)->post(route('logout'));
        $postLogout->assertRedirect(route('login'));
        $this->assertGuest();

        // 3. GET /logout also logs out cleanly without 405 error
        $this->actingAs($this->instituteAdmin);
        $getLogout = $this->get(route('logout'));
        $getLogout->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
