<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetAllocationRequest;
use App\Http\Requests\UpdateBudgetAllocationRequest;
use App\Models\BudgetAllocation;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\ProvincialGrantAllocation;
use App\Services\BudgetAllocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BudgetAllocationController extends Controller
{
    protected $service;

    public function __construct(BudgetAllocationService $service)
    {
        $this->middleware('auth');
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $query = BudgetAllocation::with(['financialYear', 'vote', 'financialHead', 'createdBy', 'approvedBy']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($fy = $request->input('financial_year_id')) {
            $query->where('financial_year_id', $fy);
        }
        if ($vote = $request->input('vote_id')) {
            $query->where('vote_id', $vote);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        $sort = $request->input('sort', 'recorded_at');
        $dir  = $request->input('dir', 'desc');
        $query->orderBy($sort, $dir);

        $allocations = $query->paginate(15)->appends($request->query());
        return view('budget_allocations.index', compact('allocations'));
    }

    public function create()
    {
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $votes          = Vote::where('is_active', true)->orderBy('number')->get();
        $financialHeads = FinancialHead::where('is_active', true)->orderBy('code')->get();
        $grantTypes     = ProvincialGrantAllocation::standardGrantTypes();

        return view('budget_allocations.create', compact('financialYears', 'votes', 'financialHeads', 'grantTypes'));
    }

    public function store(StoreBudgetAllocationRequest $request)
    {
        $data = $request->validated();
        $data['created_by_user_id'] = Auth::id();
        $this->service->create($data);
        return redirect()->route('budget-allocations.index')
            ->with('success', 'Budget allocation created in draft status.');
    }

    public function show(BudgetAllocation $budgetAllocation)
    {
        $budgetAllocation->load(['financialYear', 'vote', 'financialHead', 'createdBy', 'approvedBy']);
        return view('budget_allocations.show', compact('budgetAllocation'));
    }

    public function edit(BudgetAllocation $budgetAllocation)
    {
        // Only allow editing when not approved
        if ($budgetAllocation->status === 'approved') {
            return redirect()->back()->with('error', 'Approved allocations cannot be edited.');
        }

        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $votes          = Vote::where('is_active', true)->orderBy('number')->get();
        $financialHeads = FinancialHead::where('is_active', true)->orderBy('code')->get();
        $grantTypes     = ProvincialGrantAllocation::standardGrantTypes();

        return view('budget_allocations.edit', compact('budgetAllocation', 'financialYears', 'votes', 'financialHeads', 'grantTypes'));
    }

    public function update(UpdateBudgetAllocationRequest $request, BudgetAllocation $budgetAllocation)
    {
        if ($budgetAllocation->status === 'approved') {
            return redirect()->back()->with('error', 'Approved allocations cannot be edited.');
        }
        $data = $request->validated();
        $this->service->update($budgetAllocation, $data);
        return redirect()->route('budget-allocations.index')
            ->with('success', 'Budget allocation updated.');
    }

    public function destroy(BudgetAllocation $budgetAllocation)
    {
        // Soft delete via status change
        if ($budgetAllocation->status === 'approved') {
            return redirect()->back()->with('error', 'Approved allocations cannot be deleted.');
        }
        $budgetAllocation->update(['status' => 'cancelled', 'approved_at' => now()]);
        return redirect()->route('budget-allocations.index')
            ->with('success', 'Budget allocation cancelled.');
    }

    // Additional actions for workflow -------------------------------------------------
    public function submit(BudgetAllocation $budgetAllocation)
    {
        $this->authorize('submit', $budgetAllocation);
        $this->service->changeStatus($budgetAllocation, 'submitted');
        return back()->with('success', 'Allocation submitted for review.');
    }

    public function approve(BudgetAllocation $budgetAllocation)
    {
        $this->authorize('approve', $budgetAllocation);
        $this->service->approve($budgetAllocation, Auth::id());
        return back()->with('success', 'Allocation approved.');
    }

    public function reject(BudgetAllocation $budgetAllocation)
    {
        $this->authorize('reject', $budgetAllocation);
        $this->service->reject($budgetAllocation, Auth::id());
        return back()->with('success', 'Allocation rejected.');
    }
}
?>
