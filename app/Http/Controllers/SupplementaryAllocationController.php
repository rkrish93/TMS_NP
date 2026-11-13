<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplementaryAllocationRequest;
use App\Http\Requests\UpdateSupplementaryAllocationRequest;
use App\Models\SupplementaryAllocation;
use App\Services\SupplementaryAllocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupplementaryAllocationController extends Controller
{
    protected $service;

    public function __construct(SupplementaryAllocationService $service)
    {
        $this->middleware('auth');
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $query = SupplementaryAllocation::with(['financialYear', 'vote', 'financialHead', 'ministry', 'createdBy', 'approvedBy']);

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
        if ($source = $request->input('source')) {
            $query->where('source', $source);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        $sort = $request->input('sort', 'received_at');
        $dir  = $request->input('dir', 'desc');
        $query->orderBy($sort, $dir);

        $allocations = $query->paginate(15)->appends($request->query());
        return view('supplementary_allocations.index', compact('allocations'));
    }

    public function create()
    {
        return view('supplementary_allocations.create');
    }

    public function store(StoreSupplementaryAllocationRequest $request)
    {
        $data = $request->validated();
        $data['created_by_user_id'] = Auth::id();
        $this->service->create($data);
        return redirect()->route('supplementary-allocations.index')
            ->with('success', 'Supplementary allocation created in draft status.');
    }

    public function show(SupplementaryAllocation $supplementaryAllocation)
    {
        $supplementaryAllocation->load(['financialYear', 'vote', 'financialHead', 'ministry', 'createdBy', 'approvedBy']);
        return view('supplementary_allocations.show', compact('supplementaryAllocation'));
    }

    public function edit(SupplementaryAllocation $supplementaryAllocation)
    {
        if ($supplementaryAllocation->status === 'approved') {
            return redirect()->back()->with('error', 'Approved allocations cannot be edited.');
        }
        return view('supplementary_allocations.edit', compact('supplementaryAllocation'));
    }

    public function update(UpdateSupplementaryAllocationRequest $request, SupplementaryAllocation $supplementaryAllocation)
    {
        if ($supplementaryAllocation->status === 'approved') {
            return redirect()->back()->with('error', 'Approved allocations cannot be edited.');
        }
        $data = $request->validated();
        $this->service->update($supplementaryAllocation, $data);
        return redirect()->route('supplementary-allocations.index')
            ->with('success', 'Supplementary allocation updated.');
    }

    public function destroy(SupplementaryAllocation $supplementaryAllocation)
    {
        if ($supplementaryAllocation->status === 'approved') {
            return redirect()->back()->with('error', 'Approved allocations cannot be deleted.');
        }
        $supplementaryAllocation->update(['status' => 'cancelled', 'approved_at' => now()]);
        return redirect()->route('supplementary-allocations.index')
            ->with('success', 'Supplementary allocation cancelled.');
    }

    // Workflow actions ------------------------------------------------------
    public function submit(SupplementaryAllocation $supplementaryAllocation)
    {
        $this->authorize('submit', $supplementaryAllocation);
        $this->service->changeStatus($supplementaryAllocation, 'submitted');
        return back()->with('success', 'Supplementary allocation submitted for review.');
    }

    public function approve(SupplementaryAllocation $supplementaryAllocation)
    {
        $this->authorize('approve', $supplementaryAllocation);
        $this->service->approve($supplementaryAllocation, Auth::id());
        return back()->with('success', 'Supplementary allocation approved.');
    }

    public function reject(SupplementaryAllocation $supplementaryAllocation)
    {
        $this->authorize('reject', $supplementaryAllocation);
        $this->service->reject($supplementaryAllocation, Auth::id());
        return back()->with('success', 'Supplementary allocation rejected.');
    }
}
?>
