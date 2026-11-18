@extends('layouts.app')

@section('title', 'Imprest from TOD - Northern Provincial Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header & Action Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-bank2 text-primary me-2"></i>Imprest from TOD (Treasury Operations Department)
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                National General Treasury cash imprest requisitions, CBSL RTGS settlements, and remittance receipts for Northern Province
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tod-imprest-types.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-diagram-3 me-1"></i> Imprest Types & Sub-Types
            </a>
            <a href="{{ route('tod-imprests.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Requisition Imprest from TOD
            </a>
        </div>
    </div>

    <!-- Macro Inflow vs Outflow Info Pill -->
    <div class="gov-card p-3 mb-4 bg-light border-primary-subtle border">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary text-white p-2 rounded-circle" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                    <i class="bi bi-arrow-down-left"></i>
                </span>
                <div>
                    <strong class="d-block text-dark" style="font-size: 0.85rem;">Provincial Cash Inflow Channel: General Treasury (TOD) &rarr; Northern Provincial Treasury</strong>
                    <small class="text-muted" style="font-size: 0.75rem;">Funds requisitioned here are remitted by Central Government and subsequently advanced to Provincial Institutions.</small>
                </div>
            </div>
            <a href="{{ route('imprests.index') }}" class="btn btn-sm btn-outline-primary" style="font-size: 0.78rem;">
                <i class="bi bi-arrow-up-right me-1"></i> View Institution Imprests (Outflows)
            </a>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Requested from TOD -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL REQUESTED FROM TOD</div>
                        <h4 class="fw-bold text-dark mb-0 mt-1">LKR {{ number_format($summary['total_requested'], 2) }}</h4>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="bi bi-send-check fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    {{ $summary['total_requests'] }} Requisitions Submitted
                </div>
            </div>
        </div>

        <!-- Total Received from TOD -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL RECEIVED FROM TOD</div>
                        <h4 class="fw-bold text-success mb-0 mt-1">LKR {{ number_format($summary['total_received'], 2) }}</h4>
                    </div>
                    <div class="rounded-circle bg-success-subtle text-success p-3">
                        <i class="bi bi-check2-all fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    {{ $summary['completed_count'] }} Requisitions Fully Satisfied
                </div>
            </div>
        </div>

        <!-- Pending / Receivable from TOD -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">PENDING FROM TOD</div>
                        <h4 class="fw-bold text-warning mb-0 mt-1">LKR {{ number_format($summary['balance_pending'], 2) }}</h4>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning p-3">
                        <i class="bi bi-hourglass-split fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    {{ $summary['pending_count'] + $summary['partial_count'] }} Awaiting Remittance
                </div>
            </div>
        </div>

        <!-- TOD Fulfillment Rate -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOD FULFILLMENT RATE</div>
                        <h3 class="fw-bold text-info mb-0 mt-1">{{ $summary['fulfillment_rate'] }}%</h3>
                    </div>
                    <div class="rounded-circle bg-info-subtle text-info p-3">
                        <i class="bi bi-pie-chart fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Central Treasury Cash Flow Index
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('tod-imprests.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SEARCH</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="Search Requisition No, Purpose..." 
                           value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">IMPREST TYPE</label>
                <select name="imprest_type_id" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    @foreach($todImprestTypes as $t)
                        <option value="{{ $t->id }}" {{ request('imprest_type_id') == $t->id ? 'selected' : '' }}>
                            {{ $t->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending TOD Release</option>
                    <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partially Received</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Fully Received</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected by TOD</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">FINANCIAL YEAR</label>
                <select name="financial_year_id" class="form-select form-select-sm">
                    <option value="">All Years</option>
                    @foreach($financialYears as $fy)
                        <option value="{{ $fy->id }}" {{ request('financial_year_id') == $fy->id ? 'selected' : '' }}>
                            FY {{ $fy->year }} {{ $fy->is_active ? '(Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-1">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">BUDGET VOTE</label>
                <select name="vote_id" class="form-select form-select-sm">
                    <option value="">All Votes</option>
                    @foreach($votes as $v)
                        <option value="{{ $v->id }}" {{ request('vote_id') == $v->id ? 'selected' : '' }}>
                            Vote {{ $v->number }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <a href="{{ route('tod-imprests.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table of Imprests from TOD -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 150px;">Requisition Ref</th>
                        <th>Budget Classification</th>
                        <th>Month &amp; Submitted Date</th>
                        <th class="text-end">Requested from TOD</th>
                        <th class="text-end">Received from TOD</th>
                        <th style="width: 160px;">Fulfillment Progress</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="min-width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr>
                            <!-- Requisition Ref -->
                            <td>
                                <a href="{{ route('tod-imprests.show', $req) }}" class="fw-bold font-monospace text-decoration-none text-primary" style="font-size: 0.82rem;">
                                    {{ $req->reference_no }}
                                </a>
                                <div class="text-muted text-truncate" style="max-width: 200px; font-size: 0.72rem;" title="{{ $req->description }}">
                                    {{ $req->description ?: 'Provincial cash requirement' }}
                                </div>
                            </td>

                            <!-- Budget Classification -->
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.72rem;">
                                        Vote {{ $req->vote->number }}
                                    </span>
                                    @if($req->imprestType)
                                        <span class="badge {{ $req->imprestType->category_badge_class }}" style="font-size: 0.7rem;">
                                            {{ $req->imprestType->name }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-muted font-monospace" style="font-size: 0.72rem;">
                                    Head {{ $req->financialHead->code }} - {{ \Illuminate\Support\Str::limit($req->financialHead->description, 24) }}
                                </div>
                                @if($req->imprestSubType)
                                    <div class="mt-1">
                                        <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.68rem;">
                                            <i class="bi bi-tag me-1"></i>{{ $req->imprestSubType->name }}
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <!-- Month & Submitted Date -->
                            <td>
                                <span class="badge bg-light text-dark border fw-medium" style="font-size: 0.75rem;">
                                    {{ $req->month_name }}
                                </span>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    {{ $req->submitted_at ? $req->submitted_at->format('d M Y') : '-' }} &bull; FY {{ $req->financialYear->year }}
                                </div>
                            </td>

                            <!-- Requested from TOD -->
                            <td class="text-end font-monospace fw-bold text-dark" style="font-size: 0.85rem;">
                                LKR {{ number_format($req->requested_amount, 2) }}
                            </td>

                            <!-- Received from TOD -->
                            <td class="text-end font-monospace fw-bold text-success" style="font-size: 0.85rem;">
                                LKR {{ number_format($req->total_received_amount, 2) }}
                                @if($req->balance_due > 0)
                                    <div class="text-muted" style="font-size: 0.7rem;">
                                        Due: {{ number_format($req->balance_due, 2) }}
                                    </div>
                                @endif
                            </td>

                            <!-- Fulfillment Progress -->
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 7px;">
                                        <div class="progress-bar {{ $req->fulfillment_percentage >= 100 ? 'bg-success' : ($req->fulfillment_percentage > 0 ? 'bg-info' : 'bg-secondary') }}" 
                                             role="progressbar" 
                                             style="width: {{ $req->fulfillment_percentage }}%" 
                                             aria-valuenow="{{ $req->fulfillment_percentage }}" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100"></div>
                                    </div>
                                    <span class="fw-semibold text-dark font-monospace" style="font-size: 0.72rem;">
                                        {{ $req->fulfillment_percentage }}%
                                    </span>
                                </div>
                                <small class="text-muted" style="font-size: 0.68rem;">
                                    {{ $req->receipts->count() }} {{ \Illuminate\Support\Str::plural('receipt', $req->receipts->count()) }} recorded
                                </small>
                            </td>

                            <!-- Status Badge -->
                            <td class="text-center">
                                <span class="badge {{ $req->status_badge_class }} px-2 py-1" style="font-size: 0.72rem;">
                                    {{ $req->status_label }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('tod-imprests.show', $req) }}" 
                                       class="btn btn-outline-primary" 
                                       title="View Requisition & Receipts">
                                        <i class="bi bi-eye"></i> Details
                                    </a>
                                    @if(!$req->isCompleted())
                                        <a href="{{ route('tod-imprests.show', $req) }}#record-receipt-section" 
                                           class="btn btn-sm btn-outline-success" 
                                           title="Record Imprest Receipt from TOD">
                                            <i class="bi bi-receipt"></i> Receive
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-bank2 fs-1 d-block mb-2 text-secondary"></i>
                                <div>No imprest requisitions to TOD found.</div>
                                <a href="{{ route('tod-imprests.create') }}" class="btn btn-primary btn-sm mt-3">
                                    <i class="bi bi-plus-circle me-1"></i> Create First TOD Imprest Requisition
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3 pt-3 border-top">
            @if($requests->hasPages())
                {{ $requests->links() }}
            @else
                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.82rem;">
                    <span>Showing <strong class="text-dark">{{ $requests->total() }}</strong> of <strong class="text-dark">{{ $requests->total() }}</strong> TOD requisitions</span>
                    <span class="badge bg-light text-muted border">Page 1 of 1</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
