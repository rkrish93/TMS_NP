<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\AllocationDistribution;
use App\Services\FinancialBalanceService;

class FinancialBalanceServiceTest extends TestCase
{
    protected FinancialBalanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FinancialBalanceService::class);
    }

    public function test_it_calculates_total_approved_budget_allocation()
    {
        $fy = FinancialYear::where('year', 2026)->first();
        $this->assertNotNull($fy);

        $totalBudget = $this->service->totalBudgetAllocation(['financial_year_id' => $fy->id]);
        $this->assertGreaterThan(0, $totalBudget);
    }

    public function test_it_calculates_total_approved_supplementary_allocation()
    {
        $fy = FinancialYear::where('year', 2026)->first();
        $totalSupp = $this->service->totalSupplementaryAllocation(['financial_year_id' => $fy->id]);
        $this->assertGreaterThan(0, $totalSupp);

        $breakdown = $this->service->supplementarySourceBreakdown(['financial_year_id' => $fy->id]);
        $this->assertArrayHasKey('treasury', $breakdown);
        $this->assertArrayHasKey('ministries', $breakdown);
        $this->assertEquals($totalSupp, $breakdown['total']);
    }

    public function test_it_calculates_remaining_undistributed_allocation()
    {
        $fy = FinancialYear::where('year', 2026)->first();
        $remaining = $this->service->remainingUndistributedAllocation(['financial_year_id' => $fy->id]);
        $this->assertGreaterThanOrEqual(0, $remaining);
    }

    public function test_it_provides_summary_for_all_institutions()
    {
        $fy = FinancialYear::where('year', 2026)->first();
        $summary = $this->service->institutionWiseSummary(['financial_year_id' => $fy->id]);

        $expectedCount = Institution::count();
        $this->assertEquals($expectedCount, $summary['total_institutions']);
        $this->assertCount($expectedCount, $summary['institutions']);
        $this->assertGreaterThan(0, $summary['total_distributed']);
    }
}

