@extends('layouts.app')

@section('title', 'Supplementary Allocations')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-file-earmark-plus text-info me-2"></i>Supplementary Allocations
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                State Treasury special allocations and Line Ministry program grants for Northern Province
            </span>
        </div>
        <a href="{{ route('supplementary-allocations.create') }}" class="btn btn-info btn-sm text-white">
            <i class="bi bi-plus-lg me-1"></i> New Supplementary Allocation
        </a>
    </div>

    <!-- Filter Form -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('supplementary-allocations.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SEARCH</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Reference or description..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SOURCE</label>
                <select name="source" class="form-select form-select-sm">
                    <option value="">All Sources</option>
                    <option value="treasury" {{ request('source') === 'treasury' ? 'selected' : '' }}>State Treasury</option>
                    <option value="ministry" {{ request('source') === 'ministry' ? 'selected' : '' }}>Line Ministry</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">VOTE</label>
                <select name="vote_id" class="form-select form-select-sm">
                    <option value="">All Votes</option>
                    @foreach(App\Models\Vote::orderBy('number')->get() as $vote)
                        <option value="{{ $vote->id }}" {{ request('vote_id') == $vote->id ? 'selected' : '' }}>Vote {{ $vote->number }}</option>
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
                <button type="submit" class="btn btn-sm btn-info text-white w-100">Filter</button>
                <a href="{{ route('supplementary-allocations.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                        <th>Source & Ministry</th>
                        <th>Vote / Head</th>
                        <th>Description</th>
                        <th class="text-end">Amount (LKR)</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allocations as $item)
                        <tr>
                            <td class="fw-bold text-dark">{{ $item->reference_no }}</td>
                            <td>{{ $item->financialYear->year ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $item->source === 'treasury' ? 'bg-primary' : 'bg-info' }} px-2 py-1">
                                    {{ ucfirst($item->source) }}
                                </span>
                                @if($item->ministry)
                                    <div class="small text-muted mt-1">{{ $item->ministry->name }}</div>
                                @endif
                            </td>
                            <td>
                                <div><span class="badge bg-light text-dark border">Vote {{ $item->vote->number ?? '-' }}</span></div>
                                <small class="text-muted">Head {{ $item->financialHead->code ?? '-' }}</small>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 250px;">{{ $item->description ?? 'N/A' }}</div>
                            </td>
                            <td class="text-end fw-bold text-info">
                                {{ number_format($item->amount, 2) }}
                            </td>
                            <td>
                                @if($item->status === 'approved')
                                    <span class="badge badge-approved px-2 py-1"><i class="bi bi-check-circle me-1"></i>Approved</span>
                                @elseif($item->status === 'submitted')
                                    <span class="badge badge-pending px-2 py-1"><i class="bi bi-hourglass-split me-1"></i>Submitted</span>
                                @elseif($item->status === 'rejected')
                                    <span class="badge badge-rejected px-2 py-1"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                                @else
                                    <span class="badge badge-draft px-2 py-1">{{ ucfirst($item->status) }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @if(in_array($item->status, ['draft', 'rejected']))
                                        <form action="{{ route('supplementary-allocations.submit', $item) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-info btn-sm py-0">Submit</button>
                                        </form>
                                    @endif
                                    @if($item->status === 'submitted' && (Auth::user()->hasRole('Approver') || Auth::user()->hasRole('Provincial Treasury Admin')))
                                        <form action="{{ route('supplementary-allocations.approve', $item) }}" method="POST" class="d-inline ms-1">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm py-0">Approve</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No supplementary allocations found.</td>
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

