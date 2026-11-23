<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProvincialGrantAllocationRequest;
use App\Models\FinancialYear;
use App\Models\ProvincialGrantAllocation;
use App\Services\ProvincialGrantAllocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProvincialGrantAllocationController extends Controller
{
    protected ProvincialGrantAllocationService $grantService;

    public function __construct(ProvincialGrantAllocationService $grantService)
    {
        $this->middleware('auth');
        $this->grantService = $grantService;
    }

    /**
     * Display a listing of Annual Provincial Grant Allocations.
     */
    public function index(Request $request)
    {
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $selectedYearId = $request->input('financial_year_id');

        if (!$selectedYearId && $financialYears->isNotEmpty()) {
            $activeYear = $financialYears->firstWhere('is_active', true) ?? $financialYears->first();
            $selectedYearId = $activeYear->id;
        }

        $summary = $this->grantService->getAnnualSummary($selectedYearId ? (int)$selectedYearId : null);

        // Grouped by financial year for multi-year comparison
        $allYearsSummary = FinancialYear::with(['grantAllocations' => function ($q) {
            $q->orderBy('id');
        }])->orderBy('year', 'desc')->get();

        return view('grant_allocations.index', compact(
            'financialYears',
            'selectedYearId',
            'summary',
            'allYearsSummary'
        ));
    }

    /**
     * Show the form for entering start-of-year NPC budget allocation by grant type.
     */
    public function create(Request $request)
    {
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $selectedYearId = $request->input('financial_year_id');
        $activeYear = $selectedYearId 
            ? FinancialYear::find($selectedYearId) 
            : ($financialYears->firstWhere('is_active', true) ?? $financialYears->first());

        // Check if records already exist for this year
        $existingGrants = $activeYear 
            ? ProvincialGrantAllocation::where('financial_year_id', $activeYear->id)->get()->keyBy('grant_type') 
            : collect();

        $defaultStatute = $existingGrants->first()->statute_reference ?? 'NP/APPR/' . ($activeYear->year ?? date('Y')) . '/01';
        $defaultCircular = $existingGrants->first()->circular_reference ?? 'FC/NPC/' . ($activeYear->year ?? date('Y')) . '/01';
        $defaultDate = $existingGrants->first()->allocation_date?->format('Y-m-d') ?? ($activeYear ? $activeYear->year . '-01-01' : date('Y-01-01'));

        return view('grant_allocations.create', compact(
            'financialYears',
            'activeYear',
            'existingGrants',
            'defaultStatute',
            'defaultCircular',
            'defaultDate'
        ));
    }

    /**
     * Store or update annual budget allocation in storage.
     */
    public function store(StoreProvincialGrantAllocationRequest $request)
    {
        $saved = $this->grantService->saveAnnualAllocation($request->validated(), Auth::user());
        $total = array_sum(array_map(fn($g) => $g->amount, $saved));
        $fy = FinancialYear::find($request->input('financial_year_id'));

        return redirect()->route('grant-allocations.index', ['financial_year_id' => $fy->id])
            ->with('success', "Annual Budget Allocation for FY {$fy->year} of LKR " . number_format($total, 2) . " successfully saved.");
    }

    /**
     * Edit the annual budget allocation for a given financial year.
     */
    public function edit(int $financialYearId)
    {
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $activeYear = FinancialYear::findOrFail($financialYearId);
        $existingGrants = ProvincialGrantAllocation::where('financial_year_id', $activeYear->id)->get()->keyBy('grant_type');

        $defaultStatute = $existingGrants->first()->statute_reference ?? 'NP/APPR/' . $activeYear->year . '/01';
        $defaultCircular = $existingGrants->first()->circular_reference ?? 'FC/NPC/' . $activeYear->year . '/01';
        $defaultDate = $existingGrants->first()->allocation_date?->format('Y-m-d') ?? ($activeYear->year . '-01-01');

        return view('grant_allocations.create', compact(
            'financialYears',
            'activeYear',
            'existingGrants',
            'defaultStatute',
            'defaultCircular',
            'defaultDate'
        ));
    }

    /**
     * Approve the annual budget allocations for a financial year.
     */
    public function approve(int $financialYearId)
    {
        $fy = FinancialYear::findOrFail($financialYearId);
        $this->grantService->approve($fy->id, Auth::user());

        return redirect()->route('grant-allocations.index', ['financial_year_id' => $fy->id])
            ->with('success', "Annual Budget Allocation for FY {$fy->year} has been formally approved.");
    }
}
