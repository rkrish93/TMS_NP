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
        $institutions = ($user && $user->isRestrictedToInstitution())
            ? Institution::where('id', $user->institution_id)->get()
            : Institution::orderBy('name')->get();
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

        // Apply strict Role-Based Access Control for Institution Users & identify Treasury User (non-Admin)
        $isInstitutionUser = false;
        if ($user && $user->isRestrictedToInstitution()) {
            $isInstitutionUser = true;
            $filters['institution_id'] = (int) $user->institution_id;
        } elseif ($request->filled('institution_id')) {
            $filters['institution_id'] = (int) $request->input('institution_id');
        }
        $isTreasuryUserOnly = !$isInstitutionUser && $user && !$user->isSuperAdmin() && !$user->isTreasuryAdmin();

        // 1. Financial Overview Metrics
        $selectedYear = $financialYears->firstWhere('id', $selectedYearId);
        $provincialGrantSummary = app(\App\Services\ProvincialGrantAllocationService::class)->getAnnualSummary($selectedYearId ? (int)$selectedYearId : null);
        $totalAnnualBudget = $this->balanceService->totalBudgetAllocation($filters);
        $totalSupplementary = $this->balanceService->totalSupplementaryAllocation($filters);
        $totalRevisedBudget = $this->balanceService->totalRevisedBudgetAllocation($filters);
        $totalDistributed = $this->balanceService->totalDistributedAllocation($filters);
        $remainingUndistributed = $this->balanceService->remainingUndistributedAllocation($filters);
        $totalAvailable = $this->balanceService->totalAvailableAllocation($filters);

        // 4 Executive KPI Cards: Total, Recurrent, Capital, Available Allocation
        $recurrentAllocation = $this->balanceService->totalRecurrentAllocation($filters);
        $capitalAllocation = $this->balanceService->totalCapitalAllocation($filters);
        $totalAllocation = $totalAvailable;
        $availableAllocation = $remainingUndistributed;

        // For Institution-scoped view: compute available allocation against issued imprests if applicable
        $utilizedAmount = $totalDistributed;
        if (!empty($filters['institution_id'])) {
            if ($totalAllocation <= 0 && $totalDistributed > 0) {
                $totalAllocation = $totalDistributed;
            }
            $issuedImprestsQuery = \App\Models\InstitutionImprestDistribution::whereHas('imprestRequest', function ($q) use ($filters) {
                $q->where('institution_id', $filters['institution_id'])
                  ->where('status', \App\Models\InstitutionImprestRequest::STATUS_ISSUED);
                if (!empty($filters['financial_year_id'])) {
                    $q->where('financial_year_id', $filters['financial_year_id']);
                }
                if (!empty($filters['vote_id'])) {
                    $q->where('vote_id', $filters['vote_id']);
                }
            });
            $utilizedAmount = (float) $issuedImprestsQuery->sum('released_amount');
            $availableAllocation = max(0.0, $totalAllocation - $utilizedAmount);
        }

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

        // 5b. Institution-specific Imprest Summary & Recent Requests (for professional Institutional Dashboard)
        $instImprestStats = [
            'total_requests'        => 0,
            'pending_certification' => 0,
            'at_treasury'           => 0,
            'issued_count'          => 0,
            'rejected_count'        => 0,
            'total_requested'       => 0.0,
            'total_issued'          => 0.0,
        ];
        $recentInstitutionImprests = collect();
        $institutionVotesCount = 0;

        if ($isInstitutionUser && $user->institution_id) {
            $baseImpQuery = \App\Models\InstitutionImprestRequest::where('institution_id', $user->institution_id);
            if ($selectedYearId) {
                $baseImpQuery->where('financial_year_id', $selectedYearId);
            }

            $instImprestStats['total_requests'] = (clone $baseImpQuery)->count();
            $instImprestStats['pending_certification'] = (clone $baseImpQuery)
                ->where('status', \App\Models\InstitutionImprestRequest::STATUS_SUBMITTED)->count();
            $instImprestStats['at_treasury'] = (clone $baseImpQuery)
                ->whereIn('status', [
                    \App\Models\InstitutionImprestRequest::STATUS_CERTIFIED,
                    \App\Models\InstitutionImprestRequest::STATUS_VERIFIED,
                    \App\Models\InstitutionImprestRequest::STATUS_READY_TO_RELEASE,
                    \App\Models\InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL,
                    \App\Models\InstitutionImprestRequest::STATUS_RELEASED,
                ])->count();
            $instImprestStats['issued_count'] = (clone $baseImpQuery)
                ->where('status', \App\Models\InstitutionImprestRequest::STATUS_ISSUED)->count();
            $instImprestStats['rejected_count'] = (clone $baseImpQuery)
                ->where('status', \App\Models\InstitutionImprestRequest::STATUS_REJECTED)->count();
            $instImprestStats['total_requested'] = (float) (clone $baseImpQuery)->sum('requested_amount');
            $instImprestStats['total_issued'] = (float) $utilizedAmount;

            $recentInstitutionImprests = (clone $baseImpQuery)
                ->with(['vote', 'items'])
                ->orderByDesc('created_at')
                ->limit(6)
                ->get();

            $institutionVotesCount = Vote::where('institution_id', $user->institution_id)->count();
        }

        // 5c. Treasury User (non-Admin) focused operational data
        $treasuryOpsStats = [
            'awaiting_check'  => 0,
            'ready_for_issue' => 0,
            'issued_count'    => 0,
            'total_tod_in'    => 0.0,
        ];
        $treasuryImprestQueue = collect();
        $recentTodReceipts = collect();

        if ($isTreasuryUserOnly) {
            $tImpQuery = \App\Models\InstitutionImprestRequest::query();
            if ($selectedYearId) {
                $tImpQuery->where('financial_year_id', $selectedYearId);
            }

            $treasuryOpsStats['awaiting_check'] = (clone $tImpQuery)
                ->where('status', \App\Models\InstitutionImprestRequest::STATUS_CERTIFIED)->count();
            $treasuryOpsStats['ready_for_issue'] = (clone $tImpQuery)
                ->where('status', \App\Models\InstitutionImprestRequest::STATUS_VERIFIED)->count();
            $treasuryOpsStats['issued_count'] = (clone $tImpQuery)
                ->where('status', \App\Models\InstitutionImprestRequest::STATUS_ISSUED)->count();

            $treasuryImprestQueue = (clone $tImpQuery)
                ->with(['institution', 'vote', 'items'])
                ->whereIn('status', [
                    \App\Models\InstitutionImprestRequest::STATUS_CERTIFIED,
                    \App\Models\InstitutionImprestRequest::STATUS_VERIFIED,
                ])
                ->orderByRaw("FIELD(status, 'certified', 'verified')")
                ->orderByDesc('updated_at')
                ->limit(6)
                ->get();

            if (\Illuminate\Support\Facades\Schema::hasTable('imprest_receipts')) {
                $todQuery = \App\Models\ImprestReceipt::query();
                if ($selectedYearId) {
                    $todQuery->whereHas('imprestRequest', function ($q) use ($selectedYearId) {
                        $q->where('financial_year_id', $selectedYearId);
                    });
                }
                $treasuryOpsStats['total_tod_in'] = (float) (clone $todQuery)->sum('received_amount');
                $recentTodReceipts = (clone $todQuery)
                    ->with(['imprestRequest', 'items.imprestType'])
                    ->orderByDesc('received_at')
                    ->limit(5)
                    ->get();
            }
        }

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
            'isTreasuryUserOnly',
            'totalAnnualBudget',
            'totalSupplementary',
            'totalRevisedBudget',
            'totalDistributed',
            'remainingUndistributed',
            'totalAvailable',
            'totalAllocation',
            'recurrentAllocation',
            'capitalAllocation',
            'availableAllocation',
            'utilizedAmount',
            'supplementaryBreakdown',
            'ministryWiseSummary',
            'institutionOverview',
            'pendingSummary',
            'recentApprovals',
            'recentAllocations',
            'recentSupplementary',
            'recentDistributions',
            'instImprestStats',
            'recentInstitutionImprests',
            'institutionVotesCount',
            'treasuryOpsStats',
            'treasuryImprestQueue',
            'recentTodReceipts',
            'distributionChart',
            'supplementaryChart',
            'topInstitutionsChart'
        ));
    }
}

