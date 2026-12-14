<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Institution;
use App\Models\Vote;
use App\Models\SubProject;
use App\Services\BudgetImportService;

class BudgetVoteManagementTest extends TestCase
{
    protected User $adminUser;
    protected User $institutionUser;
    protected Institution $institutionHealth;
    protected Institution $institutionAgri;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::role('Super Admin')->first()
            ?? User::where('email', 'admin@npc.gov.lk')->first()
            ?? User::first();

        $this->institutionHealth = Institution::where('head_no', '413')->first() ?? Institution::first();
        $this->institutionAgri = Institution::where('head_no', '411')->first() ?? Institution::where('id', '!=', $this->institutionHealth->id)->first();

        $this->institutionUser = User::where('institution_id', $this->institutionHealth->id)->first() ?? User::factory()->create([
            'institution_id' => $this->institutionHealth->id,
        ]);
    }

    public function test_guest_is_redirected_from_budget_votes(): void
    {
        $response = $this->get(route('budget-votes.index'));
        $response->assertRedirect(route('login'));

        $response2 = $this->get(route('sub-projects.index'));
        $response2->assertRedirect(route('login'));
    }

    public function test_admin_can_view_budget_votes_and_kpis(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('budget-votes.index'));
        $response->assertStatus(200);
        $response->assertSee('2026 Provincial Budget &amp; Vote Allocations', false);
        $response->assertSee('HEAD - PROGRAMME - PROJECT - SUB_PROJECT - OBJECT - SUB_OBJECT / FUNDING');
    }

    public function test_institution_user_is_strictly_scoped_to_their_institution_votes(): void
    {
        $response = $this->actingAs($this->institutionUser)->get(route('budget-votes.index'));
        $response->assertStatus(200);

        // Should see their head number (e.g. 413)
        $response->assertSee('Head ' . $this->institutionHealth->head_no);
        $response->assertSee($this->institutionHealth->name);

        // The query should strictly not return other institutions' votes
        $responseVotes = $response->viewData('votes');
        foreach ($responseVotes as $v) {
            $this->assertEquals($this->institutionHealth->id, $v->institution_id);
        }
    }

    public function test_can_view_and_update_sub_project_names(): void
    {
        $subProj = SubProject::firstOrCreate(
            ['code' => '1'],
            ['name' => 'General Administration & Establishment', 'is_active' => true]
        );

        $response = $this->actingAs($this->adminUser)->get(route('budget-classifications.index', ['tab' => 'sub_projects']));
        $response->assertStatus(200);
        $response->assertSee('Budget Classification Masters');
        $response->assertSee($subProj->name);

        // Update sub-project name
        $updatedName = 'Executive Administration & Management Services';
        $updateResp = $this->actingAs($this->adminUser)->put(route('budget-classifications.sub-projects.update', $subProj), [
            'name' => $updatedName,
            'description' => 'Updated scope of recurrent administrative services.',
            'is_active' => 1,
        ]);

        $updateResp->assertRedirect(route('budget-classifications.index', ['tab' => 'sub_projects']));
        $this->assertDatabaseHas('sub_projects', [
            'id' => $subProj->id,
            'name' => $updatedName,
        ]);
    }

    public function test_non_super_admin_cannot_access_budget_classifications(): void
    {
        $response = $this->actingAs($this->institutionUser)->get(route('budget-classifications.index'));
        $response->assertStatus(403);

        $response2 = $this->actingAs($this->institutionUser)->get(route('sub-projects.index'));
        $response2->assertStatus(403);
    }

    public function test_super_admin_can_add_and_update_programmes(): void
    {
        $progCode = '99';
        \App\Models\Programme::where('code', $progCode)->delete();

        $storeResp = $this->actingAs($this->adminUser)->post(route('budget-classifications.programmes.store'), [
            'code' => $progCode,
            'name' => 'Provincial Renewable Energy & Climate Transition',
            'description' => 'Solar power parks and climate adaptation projects.',
        ]);
        $storeResp->assertRedirect(route('budget-classifications.index', ['tab' => 'programmes']));

        $this->assertDatabaseHas('programmes', [
            'code' => $progCode,
            'name' => 'Provincial Renewable Energy & Climate Transition',
        ]);

        $prog = \App\Models\Programme::where('code', $progCode)->first();
        $updateResp = $this->actingAs($this->adminUser)->put(route('budget-classifications.programmes.update', $prog), [
            'name' => 'Renewable Energy & Green Transition',
            'description' => 'Updated scope of green projects.',
            'is_active' => 1,
        ]);
        $updateResp->assertRedirect(route('budget-classifications.index', ['tab' => 'programmes']));

        $this->assertDatabaseHas('programmes', [
            'id' => $prog->id,
            'name' => 'Renewable Energy & Green Transition',
        ]);
    }

    public function test_financial_year_2025_not_present_and_upcoming_years_available(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('budget-votes.index'));
        $response->assertStatus(200);

        // 2025 should not be in the year selection dropdown
        $response->assertDontSee('FY 2025');
        // Upcoming years should be present
        $response->assertSee('FY 2026 (Active)');
        $response->assertSee('FY 2027');
        $response->assertSee('FY 2028');
    }

    public function test_vote_has_formatted_seven_segment_code(): void
    {
        $vote = Vote::whereNotNull('head_no')
            ->whereNotNull('object_code')
            ->first();

        if ($vote) {
            $formatted = $vote->formatted_code;
            // Matches format: 3digits-2digits-2digits-3digits-4digits-3digits/funding
            $this->assertMatchesRegularExpression('/^\d{3}-\d{2}-\d{2}-\d{3}-\d{4}-\d{3}\/\d+$/', $formatted);
        }
    }

    public function test_budget_import_preview_accessible_to_admin(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('budget-votes.import'));
        $response->assertStatus(200);
        $response->assertSee('Import Provincial Council Budget Allocations');
        $response->assertSee('Sheet6');
    }

    public function test_unimported_year_shows_warning_banner_and_hides_vote_table(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('budget-votes.index', ['year' => 2027]));
        $response->assertStatus(200);
        $response->assertSee('No Budget Allocations Found for Financial Year 2027');
        $response->assertSee('The budget for FY 2027 has not been imported yet');
        // Total budget should be 0.00
        $this->assertEquals(0, $response->viewData('totalBudget'));
        $this->assertEquals(0, $response->viewData('totalVotes'));
        // Votes table is not rendered
        $response->assertDontSee('7-Segment Vote Code');
    }

    public function test_admin_can_activate_financial_year(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('financial-years.activate', 2027));
        $response->assertRedirect(route('budget-votes.index', ['year' => 2027]));

        $this->assertDatabaseHas('financial_years', [
            'year' => 2027,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('financial_years', [
            'year' => 2026,
            'is_active' => false,
        ]);

        // Reset 2026 as active
        $this->actingAs($this->adminUser)->post(route('financial-years.activate', 2026));
        $this->assertDatabaseHas('financial_years', [
            'year' => 2026,
            'is_active' => true,
        ]);
    }

    public function test_pagination_and_per_page_controls_in_footer(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('budget-votes.index', ['year' => 2026, 'per_page' => 10]));
        $response->assertStatus(200);
        $response->assertSee('7-Segment Vote Code');
        $response->assertSee('Per Page:');
        $response->assertSee('Showing 1 to 10 of');
    }

    public function test_admin_can_add_supplementary_allocation_from_treasury(): void
    {
        $vote = Vote::whereNotNull('head_no')->first();

        $ref = 'TEST/SUPP/' . uniqid();
        $response = $this->actingAs($this->adminUser)->post(route('budget-votes.supplementary.store'), [
            'vote_id'        => $vote->id,
            'financial_year' => 2026,
            'amount'         => 750000.00,
            'reference_no'   => $ref,
            'received_at'    => '2026-03-15',
            'remarks'        => 'Emergency supplementary grant from Treasury',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('supplementary_allocations', [
            'vote_id'      => $vote->id,
            'amount'       => 750000.00,
            'reference_no' => $ref,
            'source'       => 'treasury',
        ]);

        // Clean up test record immediately
        \App\Models\SupplementaryAllocation::where('reference_no', $ref)->delete();
    }

    public function test_admin_can_add_virement_surrender_to_treasury(): void
    {
        $vote = Vote::whereNotNull('head_no')->first();

        $ref = 'TEST/SURR/' . uniqid();
        $response = $this->actingAs($this->adminUser)->post(route('budget-votes.virement.store'), [
            'vote_id'        => $vote->id,
            'financial_year' => 2026,
            'amount'         => 250000.00,
            'reference_no'   => $ref,
            'transacted_at'  => '2026-06-30',
            'reason'         => 'Anticipated savings surrender under FR 66',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('virements', [
            'vote_id'      => $vote->id,
            'amount'       => 250000.00,
            'reference_no' => $ref,
            'type'         => 'surrender_to_treasury',
        ]);

        // Clean up test record immediately
        \App\Models\Virement::where('reference_no', $ref)->delete();
    }

    public function test_budget_votes_view_has_action_buttons_and_modals(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('budget-votes.index', ['year' => 2026]));
        $response->assertStatus(200);
        $response->assertSee('Quarters');
        $response->assertSee('Q1-Q4');
        $response->assertSee('Supplementary (Treasury)');
        $response->assertSee('Virement / Surrender');
        $response->assertSee('New Budget Vote');
        $response->assertSee('createVoteModal');
        $response->assertSee('supplementaryModal');
        $response->assertSee('virementModal');
    }

    public function test_admin_can_manually_create_vote_and_assign_to_head(): void
    {
        $inst = Institution::whereNotNull('head_no')->first();
        $uniqueObj = '99' . rand(10, 99);

        $response = $this->actingAs($this->adminUser)->post(route('budget-votes.store'), [
            'institution_id' => $inst->id,
            'programme'      => '03',
            'project'        => '01',
            'sub_project'    => '001',
            'object_code'    => $uniqueObj,
            'sub_object'     => '000',
            'funding'        => '11',
            'description'    => 'Manual Test Vote Assignment',
            'financial_year' => 2026,
            'initial_amount' => 500000.00,
        ]);

        $response->assertSessionHas('success');

        $expectedCode = sprintf('%03d-03-01-001-%s-000/11', (int)$inst->head_no, $uniqueObj);
        $this->assertDatabaseHas('votes', [
            'number'         => $expectedCode,
            'institution_id' => $inst->id,
            'head_no'        => str_pad($inst->head_no, 3, '0', STR_PAD_LEFT),
            'description'    => 'Manual Test Vote Assignment',
        ]);

        $createdVote = Vote::where('number', $expectedCode)->first();
        $this->assertNotNull($createdVote);
        $this->assertTrue($inst->votes()->where('votes.id', $createdVote->id)->exists());

        // Clean up test data
        \App\Models\BudgetAllocation::where('vote_id', $createdVote->id)->delete();
        $inst->votes()->detach($createdVote->id);
        $createdVote->delete();
    }
}
