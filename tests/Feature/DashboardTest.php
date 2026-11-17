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
        $admin = User::where('email', 'admin@npc.gov.lk')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Northern Provincial Council');
        $response->assertSee('Treasury Management & Budget Allocation System', false);
        $response->assertSee('Remaining Balance');
        $response->assertSee('Annual Budget');
    }

    public function test_institution_user_is_scoped_to_their_institution()
    {
        $instUser = User::where('email', 'rdhs.jaffna@npc.gov.lk')->first();
        $this->assertNotNull($instUser);
        $this->assertNotNull($instUser->institution_id);

        $response = $this->actingAs($instUser)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Institution Scoped Access');
        $response->assertSee('RDHS Jaffna Officer');
    }

    public function test_dashboard_filters_work_properly()
    {
        $admin = User::where('email', 'admin@npc.gov.lk')->first();
        $fy = FinancialYear::where('year', 2026)->first();

        $response = $this->actingAs($admin)->get('/dashboard?financial_year_id=' . $fy->id . '&source=treasury');
        $response->assertStatus(200);
        $response->assertSee('Official Treasury Control Filters');
    }
}
