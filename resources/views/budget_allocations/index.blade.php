@extends('layouts.app')

@section('title', 'Annual Budget Allocations')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-calendar-check text-primary me-2"></i>Annual Budget Allocations
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official annual appropriations assigned by Vote and Financial Head for the Northern Provincial Council
            </span>
        </div>
        <a href="{{ route('budget-allocations.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Budget Allocation
        </a>
    </div>

    <!-- Filter Form -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('budget-allocations.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SEARCH</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Reference or description..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">FINANCIAL YEAR</label>
                <select name="financial_year_id" class="form-select form-select-sm">
                    <option value="">All Years</option>
                    @foreach(App\Models\FinancialYear::orderBy('year', 'desc')->get() as $fy)
                        <option value="{{ $fy->id }}" {{ request('financial_year_id') == $fy->id ? 'selected' : '' }}>{{ $fy->year }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">VOTE</label>
                <select name="vote_id" class="form-select form-select-sm">
                    <option value="">All Votes</option>
                    @foreach(App\Models\Vote::orderBy('number')->get() as $vote)
                        <option value="{{ $vote->id }}" {{ request('vote_id') == $vote->id ? 'selected' : '' }}>Vote {{ $vote->number }} - {{ Str::limit($vote->description, 25) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(['draft','submitted','under_review','approved','rejected','cancelled'] as $st)
                        <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                <a href="{{ route('budget-allocations.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Year</th>
                        <th>Vote / Head</th>
                        <th>Description</th>
                        <th class="text-end">Amount (LKR)</th>
                        <th>Status</th>
                        <th>Prepared By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allocations as $alloc)
                        <tr>
                            <td class="fw-bold text-dark">{{ $alloc->reference_no }}</td>
                            <td>{{ $alloc->financialYear->year ?? '-' }}</td>
                            <td>
                                <div><span class="badge bg-light text-dark border">Vote {{ $alloc->vote->number ?? '-' }}</span></div>
                                <small class="text-muted">Head {{ $alloc->financialHead->code ?? '-' }}</small>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 250px;">{{ $alloc->description ?? 'N/A' }}</div>
                            </td>
                            <td class="text-end fw-bold text-primary">
                                {{ number_format($alloc->amount, 2) }}
                            </td>
                            <td>
                                @if($alloc->status === 'approved')
                                    <span class="badge badge-approved px-2 py-1"><i class="bi bi-check-circle me-1"></i>Approved</span>
                                @elseif($alloc->status === 'submitted')
                                    <span class="badge badge-pending px-2 py-1"><i class="bi bi-hourglass-split me-1"></i>Submitted</span>
                                @elseif($alloc->status === 'rejected')
                                    <span class="badge badge-rejected px-2 py-1"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                                @else
                                    <span class="badge badge-draft px-2 py-1">{{ ucfirst($alloc->status) }}</span>
                                @endif
                            </td>
                            <td>
                                <small class="text-muted">{{ $alloc->createdBy->name ?? 'System' }}</small>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @if(in_array($alloc->status, ['draft', 'rejected']))
                                        <form action="{{ route('budget-allocations.submit', $alloc) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-primary btn-sm py-0" title="Submit for Approval">
                                                Submit
                                            </button>
                                        </form>
                                    @endif
                                    @if($alloc->status === 'submitted' && (Auth::user()->hasRole('Approver') || Auth::user()->hasRole('Provincial Treasury Admin')))
                                        <form action="{{ route('budget-allocations.approve', $alloc) }}" method="POST" class="d-inline ms-1">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm py-0" title="Approve">
                                                Approve
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No budget allocations found matching query.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3 pt-3 border-top">
            {{ $allocations->links() }}
        </div>
    </div>
</div>
@endsection
