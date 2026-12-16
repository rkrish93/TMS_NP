<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Institution;
use App\Models\FinancialYear;

class DashboardTest extends TestCase
{
    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_full_dashboard()
    {
        $admin = User::role('Super Admin')->first()
            ?? User::where('user_level', 'npc_treasury')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Northern Provincial Council');
        $response->assertSee('Treasury Management Information System');
        $response->assertSee('Total Allocation');
        $response->assertSee('Recurrent Allocation');
        $response->assertSee('Capital Allocation');
        $response->assertSee('Available Allocation');
        $response->assertSee('All amounts shown in LKR Millions (M)');
    }

    public function test_institution_user_is_scoped_to_their_institution()
    {
        $instUser = User::role('Institution User')->whereNotNull('institution_id')->first();
        $this->assertNotNull($instUser);
        $this->assertNotNull($instUser->institution_id);

        $response = $this->actingAs($instUser)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee($instUser->name);
        $response->assertSee($instUser->institution->name);
        $response->assertSee('Total Allocation');
        $response->assertSee('Recurrent Allocation');
        $response->assertSee('Capital Allocation');
        $response->assertSee('Available Allocation');
        $response->assertSee('Budget Composition');
        $response->assertSee('Imprest Request Status Summary');

        // Treasury controls, provincial appropriation banner, and Provincial Institutions menu must NOT appear for Institution User
        $response->assertDontSee('Official Treasury Control Filters');
        $response->assertDontSee('Approved Provincial Budget Allocation');
        $response->assertDontSee('Provincial Institutions');

        // User Profile: Institutional Jurisdiction hidden from Institution User, visible to Institution Admin
        $profileRes = $this->actingAs($instUser)->get(route('users.show', $instUser));
        $profileRes->assertStatus(200);
        $profileRes->assertDontSee('Institutional Jurisdiction');

        $instAdmin = User::role('Institution Admin')
            ->where('institution_id', $instUser->institution_id)
            ->first();
        if ($instAdmin) {
            // Institution Admin sees Certify Imprests button (not Request Imprest) on dashboard
            $adminDashRes = $this->actingAs($instAdmin)->get('/dashboard');
            $adminDashRes->assertStatus(200);
            $adminDashRes->assertSee('Certify Imprests');
            $adminDashRes->assertSee(route('imprests.index', ['status' => 'submitted']), false);
            $adminDashRes->assertDontSee('Request Imprest');

            // Institution Admin sees Institutional Jurisdiction on their own profile, but has NO User Management access
            $adminProfileRes = $this->actingAs($instAdmin)->get(route('users.show', $instAdmin));
            $adminProfileRes->assertStatus(200);
            $adminProfileRes->assertSee('Institutional Jurisdiction');
            $adminProfileRes->assertDontSee('User Management');
            $adminProfileRes->assertDontSee('Provincial Institutions');

            $this->actingAs($instAdmin)->get(route('users.index'))->assertStatus(403);
            $this->actingAs($instAdmin)->get(route('users.create'))->assertStatus(403);
        }
    }

    public function test_dashboard_filters_work_properly()
    {
        $admin = User::role('Super Admin')->first()
            ?? User::where('user_level', 'npc_treasury')->first();
        $fy = FinancialYear::where('year', 2026)->first();

        $response = $this->actingAs($admin)->get('/dashboard?financial_year_id=' . $fy->id . '&source=treasury');
        $response->assertStatus(200);
        $response->assertSee('Official Treasury Control Filters');
    }

    public function test_treasury_user_sees_focused_operations_dashboard()
    {
        $treasuryUser = User::role('Treasury User')->first();
        $this->assertNotNull($treasuryUser);

        $response = $this->actingAs($treasuryUser)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Treasury Operations Dashboard');
        $response->assertSee('Imprest Verification Queue');
        $response->assertSee('Recent TOD Imprest Receipts');
        $response->assertSee('Total Allocation');
        $response->assertSee('Available Allocation');

        // Heavy Admin-only sections must NOT clutter Treasury User dashboard
        $response->assertDontSee('Official Treasury Control Filters');
        $response->assertDontSee('Approved Provincial Budget Allocation');
        $response->assertDontSee('Treasury Approval Pipeline Overview');
    }
}
