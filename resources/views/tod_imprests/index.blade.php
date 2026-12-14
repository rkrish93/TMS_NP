@extends('layouts.app')

@section('title', 'Received Imprest from TOD - Northern Provincial Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header & Action Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-bank2 text-primary me-2"></i>Received Imprest from TOD (Treasury Operations Department)
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Record and track cash imprests received from National General Treasury (TOD) for Northern Provincial Council
            </span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(!Auth::user()->isRestrictedToInstitution() && Auth::user()->isCentralTreasury())
                <a href="{{ route('tod-imprest-types.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-diagram-3 me-1"></i> Imprest Types &amp; Sub-Types
                </a>
                <a href="{{ route('tod-imprests.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Received Imprest from TOD
                </a>
            @endif
        </div>
    </div>

    <!-- Macro Inflow vs Outflow Info Pill -->
    <div class="gov-card p-3 mb-4 bg-light border-primary-subtle border">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-success text-white p-2 rounded-circle" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                    <i class="bi bi-arrow-down-left"></i>
                </span>
                <div>
                    <strong class="d-block text-dark" style="font-size: 0.85rem;">Provincial Cash Inflow Channel: General Treasury (TOD) &rarr; Northern Provincial Treasury</strong>
                    <small class="text-muted" style="font-size: 0.75rem;">Imprests received directly from Central Government (TOD) and recorded by receipt number and imprest classification.</small>
                </div>
            </div>
            <a href="{{ route('imprests.index') }}" class="btn btn-sm btn-outline-primary" style="font-size: 0.78rem;">
                <i class="bi bi-arrow-up-right me-1"></i> View Institution Imprests (Outflows)
            </a>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Received from TOD -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-success h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="min-w-0">
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL RECEIVED FROM TOD</div>
                        <h5 class="fw-bold text-success mb-0 mt-1 text-nowrap">LKR {{ number_format($summary['total_received'], 2) }}</h5>
                    </div>
                    <div class="rounded-circle bg-success-subtle text-success p-3 flex-shrink-0">
                        <i class="bi bi-cash-coin fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    {{ $summary['total_receipts'] }} {{ \Illuminate\Support\Str::plural('Receipt', $summary['total_receipts']) }} Recorded
                </div>
            </div>
        </div>

        <!-- Recurrent Imprest Received -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-primary h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="min-w-0">
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">RECURRENT IMPREST RECEIVED</div>
                        <h5 class="fw-bold text-primary mb-0 mt-1 text-nowrap">LKR {{ number_format($summary['recurrent_received'], 2) }}</h5>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3 flex-shrink-0">
                        <i class="bi bi-arrow-repeat fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Salaries, Allowances &amp; Recurrent Expenses
                </div>
            </div>
        </div>

        <!-- Capital Imprest Received -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-warning h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="min-w-0">
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">CAPITAL IMPREST RECEIVED</div>
                        <h5 class="fw-bold text-warning-emphasis mb-0 mt-1 text-nowrap">LKR {{ number_format($summary['capital_received'], 2) }}</h5>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning p-3 flex-shrink-0">
                        <i class="bi bi-buildings fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Capital &amp; Line Ministry Capital Projects
                </div>
            </div>
        </div>

        <!-- Received This Month -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-info h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="min-w-0">
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">RECEIVED THIS MONTH</div>
                        <h5 class="fw-bold text-info mb-0 mt-1 text-nowrap">LKR {{ number_format($summary['current_month_received'], 2) }}</h5>
                    </div>
                    <div class="rounded-circle bg-info-subtle text-info p-3 flex-shrink-0">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    {{ $summary['current_month_count'] }} {{ \Illuminate\Support\Str::plural('Receipt', $summary['current_month_count']) }} in {{ now()->format('F Y') }}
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
                           placeholder="Reference No, Receipt No..."
                           value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">TYPE OF IMPREST</label>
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

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">FROM DATE</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
            </div>

            <div class="col-md-1">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">TO DATE</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <a href="{{ route('tod-imprests.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table of Received Imprests from TOD -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Reference Number</th>
                        <th>Receipt Number</th>
                        <th>Received Date</th>
                        <th>Type of Imprest</th>
                        <th class="text-end">Received Amount (LKR)</th>
                        <th class="text-end" style="min-width: 190px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $receipt)
                        <tr>
                            <!-- Reference Number -->
                            <td>
                                <a href="{{ route('tod-imprests.show', $receipt) }}" class="fw-bold font-monospace text-decoration-none text-primary" style="font-size: 0.85rem;">
                                    {{ $receipt->reference_no }}
                                </a>
                                @if($receipt->remarks)
                                    <div class="text-muted text-truncate" style="max-width: 240px; font-size: 0.72rem;" title="{{ $receipt->remarks }}">
                                        {{ $receipt->remarks }}
                                    </div>
                                @endif
                            </td>

                            <!-- Receipt Number -->
                            <td>
                                <span class="badge bg-light text-dark border font-monospace px-2 py-1" style="font-size: 0.8rem;">
                                    <i class="bi bi-receipt me-1 text-secondary"></i>{{ $receipt->receipt_number ?: '-' }}
                                </span>
                            </td>

                            <!-- Received Date -->
                            <td>
                                <div class="fw-semibold text-dark" style="font-size: 0.84rem;">
                                    {{ $receipt->received_at ? $receipt->received_at->format('d M Y') : '-' }}
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    @if($receipt->financialYear)
                                        FY {{ $receipt->financialYear->year }}
                                    @endif
                                    @if($receipt->receivedBy)
                                        &bull; By {{ $receipt->receivedBy->name }}
                                    @endif
                                </div>
                            </td>

                            <!-- Type of Imprest -->
                            <td>
                                @if($receipt->items->isNotEmpty())
                                    <div class="d-flex flex-column gap-1">
                                        @foreach($receipt->items as $item)
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 bg-light rounded px-2 py-1 border" style="font-size: 0.74rem;">
                                                <div>
                                                    @if($item->imprestType)
                                                        <span class="badge {{ $item->imprestType->category_badge_class }} py-0 px-1" style="font-size: 0.7rem;">
                                                            {{ $item->imprestType->name }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">Unclassified</span>
                                                    @endif
                                                    @if($item->imprestSubType)
                                                        <span class="text-secondary ms-1" style="font-size: 0.7rem;">
                                                            &rsaquo; {{ $item->imprestSubType->name }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($receipt->items->count() > 1)
                                                    <span class="font-monospace fw-semibold text-dark ms-2">
                                                        {{ number_format($item->amount, 2) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif($receipt->imprestType)
                                    <span class="badge {{ $receipt->imprestType->category_badge_class }} px-2 py-1" style="font-size: 0.74rem;">
                                        {{ $receipt->imprestType->name }}
                                    </span>
                                    @if($receipt->imprestSubType)
                                        <div class="mt-1">
                                            <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.7rem;">
                                                <i class="bi bi-tag me-1"></i>{{ $receipt->imprestSubType->name }}
                                            </span>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted small">Unclassified</span>
                                @endif
                            </td>

                            <!-- Received Amount -->
                            <td class="text-end font-monospace fw-bold text-success" style="font-size: 0.9rem;">
                                LKR {{ number_format($receipt->received_amount, 2) }}
                                @if($receipt->items->count() > 1)
                                    <div class="text-muted fw-normal" style="font-size: 0.7rem;">
                                        {{ $receipt->items->count() }} imprest types
                                    </div>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('tod-imprests.show', $receipt) }}"
                                       class="btn btn-outline-primary"
                                       title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('tod-imprests.receipts.voucher', $receipt) }}"
                                       target="_blank"
                                       class="btn btn-outline-secondary"
                                       title="Print Receipt Voucher">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    @if(!Auth::user()->isRestrictedToInstitution() && Auth::user()->isCentralTreasury())
                                        <a href="{{ route('tod-imprests.edit', $receipt) }}"
                                           class="btn btn-outline-warning"
                                           title="Edit Record">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('tod-imprests.destroy', $receipt) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete Received Imprest {{ $receipt->reference_no }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Delete Record">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-bank2 fs-1 d-block mb-2 text-secondary"></i>
                                <div>No received imprests from TOD recorded yet.</div>
                                @if(!Auth::user()->isRestrictedToInstitution() && Auth::user()->isCentralTreasury())
                                    <a href="{{ route('tod-imprests.create') }}" class="btn btn-primary btn-sm mt-3">
                                        <i class="bi bi-plus-circle me-1"></i> Record First Received Imprest from TOD
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3 pt-3 border-top">
            @if($receipts->hasPages())
                {{ $receipts->links() }}
            @else
                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.82rem;">
                    <span>Showing <strong class="text-dark">{{ $receipts->total() }}</strong> of <strong class="text-dark">{{ $receipts->total() }}</strong> received TOD imprests</span>
                    <span class="badge bg-light text-muted border">Page 1 of 1</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
