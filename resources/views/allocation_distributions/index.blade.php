@extends('layouts.app')

@section('title', 'Allocation Distributions')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-diagram-3 text-warning me-2"></i>Allocation Distributions to Institutions
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official distribution warrants to the 32 Northern Provincial Council Institutions
            </span>
        </div>
        <a href="{{ route('allocation-distributions.create') }}" class="btn btn-warning btn-sm text-dark fw-semibold">
            <i class="bi bi-plus-lg me-1"></i> New Distribution Warrant
        </a>
    </div>

    <!-- Filter Form -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('allocation-distributions.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SEARCH</label>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Reference or description..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">INSTITUTION</label>
                <select name="institution_id" class="form-select form-select-sm">
                    <option value="">All Institutions</option>
                    @foreach(App\Models\Institution::orderBy('name')->get() as $inst)
                        <option value="{{ $inst->id }}" {{ request('institution_id') == $inst->id ? 'selected' : '' }}>[{{ $inst->code }}] {{ $inst->name }}</option>
                    @endforeach
                </select>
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
                <a href="{{ route('allocation-distributions.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                        <th>Institution</th>
                        <th>Year & Vote</th>
                        <th>Source Type</th>
                        <th class="text-end">Amount (LKR)</th>
                        <th>Status</th>
                        <th>Distributed Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($distributions as $dist)
                        <tr>
                            <td class="fw-bold text-dark">{{ $dist->reference_no }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $dist->institution->name ?? 'N/A' }}</div>
                                <small class="text-muted">Code: {{ $dist->institution->code ?? '-' }}</small>
                            </td>
                            <td>
                                <div>FY {{ $dist->financialYear->year ?? '-' }}</div>
                                <small class="text-muted">Vote {{ $dist->vote->number ?? '-' }} / Head {{ $dist->financialHead->code ?? '-' }}</small>
                            </td>
                            <td>
                                <span class="badge {{ $dist->source_type === 'budget' ? 'bg-primary' : 'bg-info' }} px-2 py-1">
                                    {{ ucfirst($dist->source_type) }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($dist->amount, 2) }}
                            </td>
                            <td>
                                @if($dist->status === 'approved')
                                    <span class="badge badge-approved px-2 py-1"><i class="bi bi-check-circle me-1"></i>Approved</span>
                                @elseif($dist->status === 'submitted')
                                    <span class="badge badge-pending px-2 py-1"><i class="bi bi-hourglass-split me-1"></i>Submitted</span>
                                @elseif($dist->status === 'rejected')
                                    <span class="badge badge-rejected px-2 py-1"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                                @else
                                    <span class="badge badge-draft px-2 py-1">{{ ucfirst($dist->status) }}</span>
                                @endif
                            </td>
                            <td>
                                <small class="text-muted">{{ \Carbon\Carbon::parse($dist->distributed_at)->format('d M Y') }}</small>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @if(in_array($dist->status, ['draft', 'rejected']))
                                        <form action="{{ route('allocation-distributions.submit', $dist) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-warning btn-sm text-dark py-0">Submit</button>
                                        </form>
                                    @endif
                                    @if($dist->status === 'submitted' && (Auth::user()->hasRole('Approver') || Auth::user()->hasRole('Provincial Treasury Admin')))
                                        <form action="{{ route('allocation-distributions.approve', $dist) }}" method="POST" class="d-inline ms-1">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm py-0">Approve</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No allocation distributions found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3 pt-3 border-top">
            {{ $distributions->links() }}
        </div>
    </div>
</div>
@endsection

