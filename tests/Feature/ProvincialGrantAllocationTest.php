<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\FinancialYear;
use App\Models\ProvincialGrantAllocation;
use App\Services\ProvincialGrantAllocationService;

class ProvincialGrantAllocationTest extends TestCase
{
    protected User $adminUser;
    protected FinancialYear $financialYear;
    protected array $createdYearIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->financialYear = FinancialYear::where('year', 2026)->first() ?? FinancialYear::first();
        $this->adminUser = User::where('email', 'admin@npc.gov.lk')->first() ?? User::factory()->create();

        if (!$this->adminUser->hasRole('Super Admin') && !$this->adminUser->hasRole('Treasury Admin')) {
            $this->adminUser->assignRole('Super Admin');
        }
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdYearIds)) {
            ProvincialGrantAllocation::whereIn('financial_year_id', $this->createdYearIds)->delete();
            FinancialYear::whereIn('id', $this->createdYearIds)->delete();
        }

        parent::tearDown();
    }

    public function test_guest_is_redirected_from_grant_allocations(): void
    {
        $response = $this->get(route('grant-allocations.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_grant_allocations_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('grant-allocations.index'));
        $response->assertStatus(200);
        $response->assertSee('Provincial Budget Allocation by Grant Type');
        $response->assertSee('Block Grant');
        $response->assertSee('PSDG');
        $response->assertSee('CBG');
        $response->assertSee('Other approved grants');
    }

    public function test_user_can_view_create_annual_allocation_form(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('grant-allocations.create'));
        $response->assertStatus(200);
        $response->assertSee('Enter Start-of-Year Provincial Budget Allocation');
        $response->assertSee('Block Grant');
        $response->assertSee('PSDG');
        $response->assertSee('CBG');
    }

    public function test_can_save_start_of_year_provincial_budget_allocation(): void
    {
        // Create a test financial year (e.g. 2027)
        $testFy = FinancialYear::firstOrCreate(
            ['year' => 2027],
            ['start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'is_active' => false]
        );
        $this->createdYearIds[] = $testFy->id;

        $payload = [
            'financial_year_id'     => $testFy->id,
            'statute_reference'      => 'NP/APPR/2027/01',
            'circular_reference'     => 'FC/NPC/2027/01',
            'allocation_date'        => '2027-01-01',
            'block_grant_amount'     => 40000000000.00,
            'psdg_amount'            => 5000000000.00,
            'cbg_amount'             => 2000000000.00,
            'other_approved_amount'  => 1000000000.00,
            'status'                 => 'approved',
            'remarks'                => 'Northern Province Approved Budget 2027',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('grant-allocations.store'), $payload);
        $response->assertRedirect(route('grant-allocations.index', ['financial_year_id' => $testFy->id]));
        $response->assertSessionHas('success');

        // Check records in database
        $grants = ProvincialGrantAllocation::where('financial_year_id', $testFy->id)->get();
        $this->assertCount(4, $grants);

        $total = $grants->sum('amount');
        $this->assertEquals(48000000000.00, $total);

        $block = $grants->firstWhere('grant_type', ProvincialGrantAllocation::GRANT_BLOCK);
        $this->assertEquals(40000000000.00, $block->amount);

        $psdg = $grants->firstWhere('grant_type', ProvincialGrantAllocation::GRANT_PSDG);
        $this->assertEquals(5000000000.00, $psdg->amount);

        $cbg = $grants->firstWhere('grant_type', ProvincialGrantAllocation::GRANT_CBG);
        $this->assertEquals(2000000000.00, $cbg->amount);

        $other = $grants->firstWhere('grant_type', ProvincialGrantAllocation::GRANT_OTHER);
        $this->assertEquals(1000000000.00, $other->amount);
    }

    public function test_validation_rejects_missing_required_fields(): void
    {
        $payload = [
            'financial_year_id'  => '',
            'statute_reference' => '',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('grant-allocations.store'), $payload);
        $response->assertSessionHasErrors(['financial_year_id', 'statute_reference', 'allocation_date']);
    }

    public function test_grant_service_calculates_correct_summary(): void
    {
        $service = app(ProvincialGrantAllocationService::class);
        $summary = $service->getAnnualSummary($this->financialYear->id);

        $this->assertEquals($this->financialYear->id, $summary['financial_year']->id);
        $this->assertGreaterThanOrEqual(48000000000.00, $summary['total_allocation']);
        $this->assertEquals(40000000000.00, $summary['block_grant']);
        $this->assertEquals(5000000000.00, $summary['psdg']);
        $this->assertEquals(2000000000.00, $summary['cbg']);
        $this->assertEquals(1000000000.00, $summary['other_approved']);
    }

    public function test_dashboard_displays_provincial_grant_envelope(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Approved Provincial Budget Allocation');
        $response->assertSee('BLOCK GRANT');
        $response->assertSee('PSDG');
        $response->assertSee('CBG');
    }
}
