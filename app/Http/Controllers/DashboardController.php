<?php

namespace App\Http\Controllers;

use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\Institution;
use App\Models\Ministry;
use App\Services\FinancialBalanceService;
use App\Services\ApprovalWorkflowService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected FinancialBalanceService $balanceService;
    protected ApprovalWorkflowService $workflowService;
    protected AuditService $auditService;

    public function __construct(
        FinancialBalanceService $balanceService,
        ApprovalWorkflowService $workflowService,
        AuditService $auditService
    ) {
        $this->middleware('auth');
        $this->balanceService = $balanceService;
        $this->workflowService = $workflowService;
        $this->auditService = $auditService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        // Available filter options
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $votes = Vote::orderBy('number')->get();
        $financialHeads = FinancialHead::orderBy('code')->get();
        $institutions = Institution::orderBy('name')->get();
        $ministries = Ministry::orderBy('name')->get();

        // Default to active or most recent financial year if not explicitly selected
        $selectedYearId = $request->input('financial_year_id');
        if (!$selectedYearId && $financialYears->isNotEmpty()) {
            $activeYear = $financialYears->firstWhere('is_active', true) ?? $financialYears->first();
            $selectedYearId = $activeYear->id;
        }

        // Build filter array
        $filters = [];
        if ($selectedYearId) {
            $filters['financial_year_id'] = (int) $selectedYearId;
        }
        if ($request->filled('vote_id')) {
            $filters['vote_id'] = (int) $request->input('vote_id');
        }
        if ($request->filled('financial_head_id')) {
            $filters['financial_head_id'] = (int) $request->input('financial_head_id');
        }
        if ($request->filled('source')) {
            $filters['source'] = $request->input('source');
        }

        // Apply strict Role-Based Access Control for Institution Users
        $isInstitutionUser = false;
        if ($user && ($user->hasRole('Institution User') || !empty($user->institution_id))) {
            $isInstitutionUser = true;
            $filters['institution_id'] = (int) $user->institution_id;
        } elseif ($request->filled('institution_id')) {
            $filters['institution_id'] = (int) $request->input('institution_id');
        }

        // 1. Financial Overview Metrics
        $selectedYear = $financialYears->firstWhere('id', $selectedYearId);
        $provincialGrantSummary = app(\App\Services\ProvincialGrantAllocationService::class)->getAnnualSummary($selectedYearId ? (int)$selectedYearId : null);
        $totalAnnualBudget = $this->balanceService->totalBudgetAllocation($filters);
        $totalSupplementary = $this->balanceService->totalSupplementaryAllocation($filters);
        $totalRevisedBudget = $this->balanceService->totalRevisedBudgetAllocation($filters);
        $totalDistributed = $this->balanceService->totalDistributedAllocation($filters);
        $remainingUndistributed = $this->balanceService->remainingUndistributedAllocation($filters);
        $totalAvailable = $this->balanceService->totalAvailableAllocation($filters);

        // 2. Supplementary Allocation Overview
        $supplementaryBreakdown = $this->balanceService->supplementarySourceBreakdown($filters);
        $ministryWiseSummary = $this->balanceService->ministryWiseSupplementarySummary($filters);

        // 3. Institution Overview (32 Institutions)
        $institutionOverview = $this->balanceService->institutionWiseSummary($filters);

        // 4. Approval Overview
        $pendingSummary = $this->workflowService->getPendingSummary($filters);
        $recentApprovals = $this->workflowService->getRecentApprovalHistory(6);

        // 5. Recent Activities
        $recentAllocations = $this->auditService->getRecentAllocations(5, $filters);
        $recentSupplementary = $this->auditService->getRecentSupplementary(5, $filters);
        $recentDistributions = $this->auditService->getRecentDistributions(5, $filters);

        // 6. Chart.js Data Preparation
        $distributionChart = [
            'labels' => ['Distributed to Institutions', 'Remaining Undistributed'],
            'data' => [round($totalDistributed, 2), round($remainingUndistributed, 2)],
        ];

        $supplementaryChart = [
            'labels' => ['State Treasury', 'Line Ministries'],
            'data' => [round($supplementaryBreakdown['treasury'], 2), round($supplementaryBreakdown['ministries'], 2)],
        ];

        // Top institutions chart data (up to top 8)
        $sortedInstitutions = collect($institutionOverview['institutions'])
            ->sortByDesc('approved_allocation')
            ->take(8)
            ->values();

        $topInstitutionsChart = [
            'labels' => $sortedInstitutions->pluck('code')->toArray(),
            'names' => $sortedInstitutions->pluck('name')->toArray(),
            'data' => $sortedInstitutions->pluck('approved_allocation')->toArray(),
        ];

        return view('dashboard.index', compact(
            'financialYears',
            'votes',
            'financialHeads',
            'institutions',
            'ministries',
            'selectedYearId',
            'selectedYear',
            'provincialGrantSummary',
            'filters',
            'isInstitutionUser',
            'totalAnnualBudget',
            'totalSupplementary',
            'totalRevisedBudget',
            'totalDistributed',
            'remainingUndistributed',
            'totalAvailable',
            'supplementaryBreakdown',
            'ministryWiseSummary',
            'institutionOverview',
            'pendingSummary',
            'recentApprovals',
            'recentAllocations',
            'recentSupplementary',
            'recentDistributions',
            'distributionChart',
            'supplementaryChart',
            'topInstitutionsChart'
        ));
    }
}

