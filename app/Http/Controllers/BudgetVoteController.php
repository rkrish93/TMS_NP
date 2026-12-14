<?php

namespace App\Http\Controllers;

use App\Models\Vote;
use App\Models\Institution;
use App\Models\SubProject;
use App\Models\FinancialHead;
use App\Models\FinancialYear;
use App\Services\BudgetImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BudgetVoteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $isInstitutionUser = !$user->isSuperAdmin() && !$user->isTreasuryUser();

        $availableYears = FinancialYear::where('year', '>=', 2026)->orderBy('year', 'asc')->pluck('year')->toArray();
        if (empty($availableYears)) {
            $availableYears = [2026, 2027, 2028];
        }
        $activeYear = FinancialYear::where('is_active', true)->value('year') ?? 2026;
        $selectedYear = (int)$request->input('year', $activeYear);

        $fy = FinancialYear::where('year', $selectedYear)->first();

        $query = Vote::whereNotNull('head_no')
            ->with([
                'institution',
                'subProject',
                'budgetAllocations' => function ($q) use ($fy) {
                    if ($fy) {
                        $q->where('financial_year_id', $fy->id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                },
                'supplementaryAllocations' => function ($q) use ($fy) {
                    if ($fy) {
                        $q->where('financial_year_id', $fy->id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                },
                'virements' => function ($q) use ($fy) {
                    if ($fy) {
                        $q->where('financial_year_id', $fy->id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                }
            ]);

        // Scope strictly to user's assigned institution if not Treasury/Super Admin
        if ($isInstitutionUser) {
            $userInstId = $user->institution_id;
            $query->where(function ($q) use ($userInstId) {
                $q->where('institution_id', $userInstId)
                  ->orWhereHas('institutions', function ($iq) use ($userInstId) {
                      $iq->where('institutions.id', $userInstId);
                  });
            });
        } elseif ($request->filled('institution_id')) {
            $instId = $request->input('institution_id');
            $query->where(function ($q) use ($instId) {
                $q->where('institution_id', $instId)
                  ->orWhereHas('institutions', function ($iq) use ($instId) {
                      $iq->where('institutions.id', $instId);
                  });
            });
        }

        if ($request->filled('head_no')) {
            $query->where('head_no', $request->input('head_no'));
        }

        if ($request->filled('sub_project')) {
            $query->where('sub_project', $request->input('sub_project'));
        }

        if ($request->filled('object_code')) {
            $query->where('object_code', $request->input('object_code'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('head_no', 'like', "%{$search}%")
                  ->orWhere('object_code', 'like', "%{$search}%");
            });
        }

        // Calculate KPI summaries based on the current scope and selected year
        $statsQuery = clone $query;
        $totalVotes = $statsQuery->count();

        // Calculate budget from BudgetAllocation for selected year
        $voteIds = (clone $query)->pluck('id');
        $allocQuery = \App\Models\BudgetAllocation::whereIn('vote_id', $voteIds);
        $suppQuery = \App\Models\SupplementaryAllocation::whereIn('vote_id', $voteIds);
        $virQuery = \App\Models\Virement::whereIn('vote_id', $voteIds);
        if ($fy) {
            $allocQuery->where('financial_year_id', $fy->id);
            $suppQuery->where('financial_year_id', $fy->id);
            $virQuery->where('financial_year_id', $fy->id);
        } else {
            $allocQuery->whereRaw('1 = 0');
            $suppQuery->whereRaw('1 = 0');
            $virQuery->whereRaw('1 = 0');
        }

        $baseAllocTotal = (float)(clone $allocQuery)->sum('amount');
        $totalSupplementary = (float)$suppQuery->sum('amount');
        $totalVirement = (float)$virQuery->sum('amount');

        // Fallback to initial_budget_2026 if 2026 selected and allocations not yet queried
        if ($baseAllocTotal == 0 && $selectedYear === 2026) {
            $baseAllocTotal = (float)$statsQuery->sum('initial_budget_2026');
            $recurrentBudget = (float)(clone $statsQuery)
                ->whereRaw('CAST(object_code AS UNSIGNED) < 2000')
                ->sum('initial_budget_2026');
            $capitalBudget = (float)(clone $statsQuery)
                ->whereRaw('CAST(object_code AS UNSIGNED) >= 2000')
                ->sum('initial_budget_2026');
        } elseif ($baseAllocTotal == 0) {
            $totalVotes = 0;
            $recurrentBudget = 0.0;
            $capitalBudget = 0.0;
        } else {
            $recurrentBudget = (float)(clone $allocQuery)->where('grant_type', 'recurrent')->sum('amount');
            $capitalBudget = (float)(clone $allocQuery)->where('grant_type', 'capital')->sum('amount');
        }

        // Net revised budget taking into account Treasury Supplementary (+) and Virement (-)
        $totalBudget = $baseAllocTotal + $totalSupplementary - $totalVirement;

        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 20;
        }

        if ($baseAllocTotal == 0 && $selectedYear !== 2026) {
            $votes = Vote::whereRaw('1 = 0')->paginate($perPage)->withQueryString();
        } else {
            $votes = $query->orderByRaw('CAST(head_no AS UNSIGNED) ASC, head_no ASC')
                ->orderBy('programme')
                ->orderBy('project')
                ->orderByRaw('CAST(sub_project AS UNSIGNED) ASC')
                ->orderBy('object_code')
                ->paginate($perPage)
                ->withQueryString();
        }

        $institutions = Institution::orderByRaw('CAST(head_no AS UNSIGNED) ASC, head_no ASC')->get();
        $subProjects = SubProject::orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')->get();
        $programmes = \App\Models\Programme::where('is_active', true)->orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')->get();
        $projects = \App\Models\Project::where('is_active', true)->orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')->get();
        $distinctObjects = Vote::whereNotNull('object_code')
            ->select('object_code', 'description')
            ->distinct()
            ->orderBy('object_code')
            ->get();

        return view('budget_votes.index', compact(
            'votes',
            'institutions',
            'subProjects',
            'programmes',
            'projects',
            'distinctObjects',
            'totalVotes',
            'totalBudget',
            'baseAllocTotal',
            'totalSupplementary',
            'totalVirement',
            'recurrentBudget',
            'capitalBudget',
            'isInstitutionUser',
            'perPage',
            'selectedYear',
            'activeYear',
            'availableYears'
        ));
    }

    public function importView(Request $request)
    {
        $this->authorizeAdmin();

        $activeFy = FinancialYear::where('is_active', true)->first();
        $activeYear = $activeFy ? $activeFy->year : 2026;
        $targetYear = (int)$request->input('year', $activeYear);

        $totalVotes = Vote::whereNotNull('head_no')->count();
        $totalBudget = (float)\App\Models\BudgetAllocation::where('financial_year_id', $activeFy?->id)
            ->whereHas('vote', function ($q) {
                $q->whereNotNull('head_no');
            })
            ->sum('amount');

        if ($totalBudget == 0) {
            $totalBudget = (float)Vote::whereNotNull('head_no')->sum('initial_budget_2026');
        }

        $distinctHeads = Vote::whereNotNull('head_no')->distinct('head_no')->count('head_no');

        $financialYears = FinancialYear::orderBy('year', 'desc')->get();

        return view('budget_votes.import', compact('totalVotes', 'totalBudget', 'distinctHeads', 'financialYears', 'activeYear', 'targetYear'));
    }

    public function activateYear(int $year)
    {
        $this->authorizeAdmin();

        $fy = FinancialYear::firstOrCreate(['year' => $year], [
            'start_date' => "{$year}-01-01",
            'end_date' => "{$year}-12-31",
            'is_active' => false,
        ]);

        FinancialYear::query()->update(['is_active' => false]);
        FinancialYear::where('year', $year)->update(['is_active' => true]);

        return redirect()->route('budget-votes.index', ['year' => $year])->with(
            'success',
            "Financial Year {$year} is now set as the ACTIVE Financial Year across the system!"
        );
    }

    public function importProcess(Request $request, BudgetImportService $service)
    {
        $this->authorizeAdmin();

        $year = (int)$request->input('financial_year', 2026);

        if ($request->hasFile('budget_file')) {
            $file = $request->file('budget_file');
            $request->validate([
                'budget_file' => 'required|file|mimes:xlsx,xls|max:51200',
                'financial_year' => 'nullable|integer|min:2020|max:2050',
            ]);
            $filePath = $file->getRealPath();
        } elseif (file_exists('C:\\Users\\vaish\\Downloads\\2026 Budget.xlsx')) {
            $filePath = 'C:\\Users\\vaish\\Downloads\\2026 Budget.xlsx';
        } else {
            return redirect()->back()->with('error', 'Please select a valid Excel file (.xlsx) to import.');
        }

        try {
            $stats = $service->import($filePath, Auth::id(), $year);

            return redirect()->route('budget-votes.index')->with(
                'success',
                "Budget for FY {$year} imported successfully! {$stats['imported_votes']} votes processed. Total Allocation: Rs. " .
                number_format($stats['total_allocated_budget'], 2) . " across " . count($stats['mapped_institutions']) . " institutions."
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', "Import failed: " . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'institution_id' => 'required|exists:institutions,id',
            'programme'      => 'required|string|max:10',
            'project'        => 'required|string|max:10',
            'sub_project'    => 'required|string|max:10',
            'object_code'    => 'required|string|max:10',
            'sub_object'     => 'nullable|string|max:10',
            'funding'        => 'nullable|string|max:10',
            'description'    => 'required|string|max:255',
            'financial_year' => 'nullable|integer',
            'initial_amount' => 'nullable|numeric|min:0',
            'budget_q1'      => 'nullable|numeric|min:0',
            'budget_q2'      => 'nullable|numeric|min:0',
            'budget_q3'      => 'nullable|numeric|min:0',
            'budget_q4'      => 'nullable|numeric|min:0',
        ]);

        $institution = Institution::findOrFail($request->input('institution_id'));
        $headNo = str_pad(trim($institution->head_no), 3, '0', STR_PAD_LEFT);
        $prog = str_pad(trim($request->input('programme')), 2, '0', STR_PAD_LEFT);
        $proj = str_pad(trim($request->input('project')), 2, '0', STR_PAD_LEFT);
        $subProj = str_pad(trim($request->input('sub_project')), 3, '0', STR_PAD_LEFT);
        $objCode = trim($request->input('object_code'));
        $subObj = str_pad(trim($request->input('sub_object', '000') ?: '000'), 3, '0', STR_PAD_LEFT);
        $funding = trim($request->input('funding', '11') ?: '11');

        $voteCode = sprintf('%s-%s-%s-%s-%s-%s/%s', $headNo, $prog, $proj, $subProj, $objCode, $subObj, $funding);
        $voteType = ((int)$objCode < 2000) ? 'recurrent' : 'capital';

        $subProjModel = SubProject::firstOrCreate(
            ['code' => $subProj],
            ['name' => 'Sub Project ' . $subProj, 'is_active' => true]
        );

        $targetYear = (int)$request->input('financial_year', 2026);
        $fy = FinancialYear::where('year', $targetYear)->first() 
            ?? FinancialYear::where('is_active', true)->first();

        $initialAmount = (float)$request->input('initial_amount', 0);
        $q1 = (float)$request->input('budget_q1', 0);
        $q2 = (float)$request->input('budget_q2', 0);
        $q3 = (float)$request->input('budget_q3', 0);
        $q4 = (float)$request->input('budget_q4', 0);

        $voteData = [
            'description'    => $request->input('description'),
            'is_active'      => true,
            'head_no'        => $headNo,
            'programme'      => $prog,
            'project'        => $proj,
            'sub_project'    => $subProj,
            'sub_project_id' => $subProjModel->id,
            'object_code'    => $objCode,
            'sub_object'     => $subObj,
            'funding'        => $funding,
            'vote_type'      => $voteType,
            'institution_id' => $institution->id,
        ];

        if ($targetYear === 2026) {
            $voteData['initial_budget_2026'] = $initialAmount;
            $voteData['budget_q1']           = $q1;
            $voteData['budget_q2']           = $q2;
            $voteData['budget_q3']           = $q3;
            $voteData['budget_q4']           = $q4;
        }

        $vote = Vote::updateOrCreate(
            ['number' => $voteCode],
            $voteData
        );

        // Explicitly attach vote to institution pivot table
        $institution->votes()->syncWithoutDetaching([$vote->id]);

        // If initial budget allocation provided, create or update BudgetAllocation
        if ($initialAmount > 0 && $fy) {
            $financialHead = FinancialHead::firstOrCreate(
                ['code' => $objCode],
                ['description' => $request->input('description'), 'is_active' => true]
            );

            \App\Models\BudgetAllocation::updateOrCreate(
                [
                    'financial_year_id' => $fy->id,
                    'vote_id'           => $vote->id,
                    'financial_head_id' => $financialHead->id,
                ],
                [
                    'grant_type'          => $voteType,
                    'amount'              => $initialAmount,
                    'reference_no'        => "BA/{$targetYear}/VOTE-{$vote->id}",
                    'description'         => "{$targetYear} Annual Budget Estimate - " . $request->input('description'),
                    'status'              => 'approved',
                    'recorded_at'         => "{$targetYear}-01-01",
                    'created_by_user_id'  => Auth::id(),
                    'approved_by_user_id' => Auth::id(),
                    'approved_at'         => now(),
                ]
            );
        }

        return redirect()->route('budget-votes.index', [
            'year'           => $targetYear,
            'institution_id' => $institution->id,
        ])->with(
            'success',
            "Budget Vote {$vote->formatted_code} successfully created and assigned to Head {$institution->head_no} ({$institution->name})!"
        );
    }

    public function destroy(Vote $vote)
    {
        $user = Auth::user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Access Restricted. Only Super Administrators can delete budget votes.');
        }

        // Prevent deleting votes with active financial history (distributions, imprests, supplementaries, virements)
        $blockingCount = $vote->allocationDistributions()->count()
            + $vote->institutionImprestRequests()->count()
            + $vote->imprestRequests()->count()
            + $vote->supplementaryAllocations()->count()
            + $vote->virements()->count();

        if ($blockingCount > 0) {
            return redirect()->back()->with(
                'error',
                "Cannot delete Vote {$vote->formatted_code} because it has {$blockingCount} linked transaction(s) (distributions, imprests, supplementary allocations, or virements)."
            );
        }

        $oldValues = $vote->toArray();
        $code = $vote->formatted_code;
        $desc = $vote->description;

        DB::transaction(function () use ($vote, $oldValues) {
            $voteId = $vote->id;
            $vote->budgetAllocations()->delete();
            $vote->institutions()->detach();
            $vote->delete();

            \App\Models\AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => 'DELETE_VOTE',
                'table_name'   => 'votes',
                'record_id'    => $voteId,
                'old_values'   => $oldValues,
                'new_values'   => null,
                'performed_at' => now(),
            ]);
        });

        return redirect()->back()->with(
            'success',
            "Budget Vote {$code} ({$desc}) and its initial allocation were deleted successfully."
        );
    }

    public function storeSupplementary(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'vote_id'      => 'required|exists:votes,id',
            'amount'       => 'required|numeric|min:1',
            'reference_no' => 'required|string|max:100',
            'received_at'  => 'nullable|date',
            'remarks'      => 'nullable|string|max:500',
            'financial_year' => 'nullable|integer',
        ]);

        $vote = Vote::findOrFail($request->input('vote_id'));
        $targetYear = (int)$request->input('financial_year', 2026);
        $fy = FinancialYear::where('year', $targetYear)->first() 
            ?? FinancialYear::where('is_active', true)->first();

        $financialHead = FinancialHead::where('code', $vote->object_code)->first() 
            ?? FinancialHead::first();

        \App\Models\SupplementaryAllocation::create([
            'financial_year_id'  => $fy->id,
            'vote_id'            => $vote->id,
            'financial_head_id'  => $financialHead?->id,
            'source'             => 'treasury',
            'amount'             => $request->input('amount'),
            'reference_no'       => $request->input('reference_no'),
            'description'        => $request->input('remarks') ?: "Supplementary Fund from Treasury for {$vote->formatted_code}",
            'remarks'            => $request->input('remarks'),
            'status'             => 'approved',
            'created_by_user_id' => Auth::id(),
            'approved_by_user_id'=> Auth::id(),
            'approved_at'        => now(),
            'received_at'        => $request->input('received_at') ?: now()->toDateString(),
        ]);

        return redirect()->back()->with(
            'success',
            "Supplementary Allocation of Rs. " . number_format($request->input('amount'), 2) . " successfully added from Treasury for Vote {$vote->formatted_code}."
        );
    }

    public function storeVirement(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'vote_id'       => 'required|exists:votes,id',
            'amount'        => 'required|numeric|min:1',
            'reference_no'  => 'required|string|max:100',
            'transacted_at' => 'nullable|date',
            'reason'        => 'nullable|string|max:500',
            'financial_year'=> 'nullable|integer',
        ]);

        $vote = Vote::findOrFail($request->input('vote_id'));
        $targetYear = (int)$request->input('financial_year', 2026);
        $fy = FinancialYear::where('year', $targetYear)->first() 
            ?? FinancialYear::where('is_active', true)->first();

        $financialHead = FinancialHead::where('code', $vote->object_code)->first() 
            ?? FinancialHead::first();

        \App\Models\Virement::create([
            'financial_year_id'  => $fy->id,
            'vote_id'            => $vote->id,
            'financial_head_id'  => $financialHead?->id,
            'type'               => 'surrender_to_treasury',
            'amount'             => $request->input('amount'),
            'reference_no'       => $request->input('reference_no'),
            'reason'             => $request->input('reason') ?: "Anticipated savings surrender to Treasury for {$vote->formatted_code}",
            'status'             => 'approved',
            'created_by_user_id' => Auth::id(),
            'approved_by_user_id'=> Auth::id(),
            'transacted_at'      => $request->input('transacted_at') ?: now()->toDateString(),
        ]);

        return redirect()->back()->with(
            'success',
            "Amount of Rs. " . number_format($request->input('amount'), 2) . " successfully returned / surrendered to Treasury for Vote {$vote->formatted_code}."
        );
    }

    private function authorizeAdmin(): void
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->isTreasuryUser()) {
            abort(403, 'Unauthorized. Only Provincial Treasury administrators can import or modify budget lines.');
        }
    }
}
