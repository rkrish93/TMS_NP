<?php

namespace App\Http\Controllers;

use App\Http\Requests\AllocationRevisionStoreRequest;
use App\Http\Requests\AllocationRevisionUpdateRequest;
use App\Models\AllocationRevision;
use App\Services\AllocationRevisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AllocationRevisionController extends Controller
{
    protected $service;

    public function __construct(AllocationRevisionService $service)
    {
        $this->middleware('auth');
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $query = AllocationRevision::with(['budgetAllocation', 'createdBy']);

        if ($search = $request->input('search')) {
            $query->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
        }
        if ($budgetId = $request->input('budget_allocation_id')) {
            $query->where('budget_allocation_id', $budgetId);
        }
        $sort = $request->input('sort', 'revised_at');
        $dir  = $request->input('dir', 'desc');
        $query->orderBy($sort, $dir);

        $revisions = $query->paginate(15)->appends($request->query());
        return view('allocation_revisions.index', compact('revisions'));
    }

    public function create()
    {
        return view('allocation_revisions.create');
    }

    public function store(AllocationRevisionStoreRequest $request)
    {
        $data = $request->validated();
        $data['created_by_user_id'] = Auth::id();
        $this->service->create($data);
        return redirect()->route('allocation-revisions.index')
            ->with('success', 'Revision created.');
    }

    public function show(AllocationRevision $allocationRevision)
    {
        $allocationRevision->load(['budgetAllocation', 'createdBy']);
        return view('allocation_revisions.show', compact('allocationRevision'));
    }

    public function edit(AllocationRevision $allocationRevision)
    {
        // Revisions are immutable after creation; allow edit only in draft status if needed
        if ($allocationRevision->status ?? null === 'approved') {
            return redirect()->back()->with('error', 'Approved revisions cannot be edited.');
        }
        return view('allocation_revisions.edit', compact('allocationRevision'));
    }

    public function update(AllocationRevisionUpdateRequest $request, AllocationRevision $allocationRevision)
    {
        if ($allocationRevision->status ?? null === 'approved') {
            return redirect()->back()->with('error', 'Approved revisions cannot be edited.');
        }
        $data = $request->validated();
        $this->service->update($allocationRevision, $data);
        return redirect()->route('allocation-revisions.index')
            ->with('success', 'Revision updated.');
    }

    public function destroy(AllocationRevision $allocationRevision)
    {
        // Deleting a revision is not allowed; instead, cancel it via workflow if needed
        return redirect()->back()->with('error', 'Revisions cannot be deleted.');
    }
}
?>
