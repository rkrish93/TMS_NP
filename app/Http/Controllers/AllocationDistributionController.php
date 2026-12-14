<?php

namespace App\Http\Controllers;

use App\Http\Requests\AllocationDistributionStoreRequest;
use App\Models\AllocationDistribution;
use App\Services\AllocationDistributionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AllocationDistributionController extends Controller
{
    protected $service;

    public function __construct(AllocationDistributionService $service)
    {
        $this->middleware('auth');
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $query = AllocationDistribution::with([
            'institution',
            'financialYear',
            'vote',
            'financialHead',
            'createdBy',
            'approvedBy',
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($fy = $request->input('financial_year_id')) {
            $query->where('financial_year_id', $fy);
        }
        if ($institution = $request->input('institution_id')) {
            $query->where('institution_id', $institution);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $user = Auth::user();
        if ($user && $user->isRestrictedToInstitution()) {
            $query->where('institution_id', $user->institution_id);
        }

        $sort = $request->input('sort', 'distributed_at');
        $dir  = $request->input('dir', 'desc');
        $query->orderBy($sort, $dir);

        $distributions = $query->paginate(15)->appends($request->query());
        return view('allocation_distributions.index', compact('distributions'));
    }

    public function create()
    {
        $this->authorize('create', AllocationDistribution::class);
        return view('allocation_distributions.create');
    }

    public function store(AllocationDistributionStoreRequest $request)
    {
        $this->authorize('create', AllocationDistribution::class);
        $data = $request->validated();
        $data['created_by_user_id'] = Auth::id();
        $this->service->create($data);
        return redirect()->route('allocation-distributions.index')
            ->with('success', 'Distribution created in draft status.');
    }

    public function show(AllocationDistribution $allocationDistribution)
    {
        $this->authorize('view', $allocationDistribution);

        $allocationDistribution->load([
            'institution',
            'financialYear',
            'vote',
            'financialHead',
            'createdBy',
            'approvedBy',
        ]);
        return view('allocation_distributions.show', compact('allocationDistribution'));
    }

    public function edit(AllocationDistribution $allocationDistribution)
    {
        $this->authorize('update', $allocationDistribution);

        if ($allocationDistribution->status === 'approved') {
            return redirect()->back()->with('error', 'Approved distributions cannot be edited.');
        }
        return view('allocation_distributions.edit', compact('allocationDistribution'));
    }

    public function update(AllocationDistributionStoreRequest $request, AllocationDistribution $allocationDistribution)
    {
        $this->authorize('update', $allocationDistribution);

        if ($allocationDistribution->status === 'approved') {
            return redirect()->back()->with('error', 'Approved distributions cannot be edited.');
        }
        $data = $request->validated();
        $this->service->update($allocationDistribution, $data);
        return redirect()->route('allocation-distributions.index')
            ->with('success', 'Distribution updated.');
    }

    public function destroy(AllocationDistribution $allocationDistribution)
    {
        $this->authorize('delete', $allocationDistribution);
        if ($allocationDistribution->status === 'approved') {
            return redirect()->back()->with('error', 'Approved distributions cannot be deleted.');
        }
        $allocationDistribution->update(['status' => 'cancelled', 'approved_at' => now()]);
        return redirect()->route('allocation-distributions.index')
            ->with('success', 'Distribution cancelled.');
    }

    // Workflow actions ------------------------------------------------------
    public function submit(AllocationDistribution $allocationDistribution)
    {
        $this->authorize('submit', $allocationDistribution);
        $this->service->changeStatus($allocationDistribution, 'submitted');
        return back()->with('success', 'Distribution submitted for review.');
    }

    public function approve(AllocationDistribution $allocationDistribution)
    {
        $this->authorize('approve', $allocationDistribution);
        $this->service->approve($allocationDistribution, Auth::id());
        return back()->with('success', 'Distribution approved.');
    }

    public function reject(AllocationDistribution $allocationDistribution)
    {
        $this->authorize('reject', $allocationDistribution);
        $this->service->reject($allocationDistribution, Auth::id());
        return back()->with('success', 'Distribution rejected.');
    }
}
?>
