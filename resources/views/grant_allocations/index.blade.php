@extends('layouts.app')

@section('title', 'Provincial Budget Allocation by Grant Type - NPC Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header & Action Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-wallet2 text-primary me-2"></i>Provincial Budget Allocation by Grant Type
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official Annual Budget Appropriation for Northern Provincial Council allocated by Central Government &amp; Finance Commission
            </span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('budget-allocations.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-card-checklist me-1"></i> Departmental Vote Allocations
            </a>
            <a href="{{ route('grant-allocations.create', ['financial_year_id' => $summary['financial_year']?->id]) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Enter / Edit Annual Allocation
            </a>
        </div>
    </div>

    <!-- Financial Year Switcher Bar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('grant-allocations.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-2">
                    <label class="form-label fw-bold text-dark mb-0 small text-nowrap">Financial Year:</label>
                    <select name="financial_year_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach($financialYears as $fy)
                            <option value="{{ $fy->id }}" {{ $selectedYearId == $fy->id ? 'selected' : '' }}>
                                FY {{ $fy->year }} {{ $fy->is_active ? '(Active Year)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-7 text-md-end text-muted small">
                @if($summary['financial_year'])
                    <i class="bi bi-calendar3 me-1"></i> Period: 
                    <strong>{{ $summary['financial_year']->start_date }}</strong> to 
                    <strong>{{ $summary['financial_year']->end_date }}</strong>
                @endif
            </div>
        </form>
    </div>

    <!-- Macro KPI Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Provincial Allocation -->
        <div class="col-12 col-xl-4">
            <div class="gov-card p-3 border-start border-4 border-primary h-100" style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL PROVINCIAL ALLOCATION</div>
                        <h3 class="fw-bold text-primary mb-0 mt-1">
                            LKR {{ number_format($summary['total_allocation'], 2) }}
                        </h3>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="bi bi-bank2 fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between text-muted" style="font-size: 0.75rem;">
                    <span>NPC Annual Statute Envelope</span>
                    <strong class="text-dark">100%</strong>
                </div>
            </div>
        </div>

        <!-- Block Grant -->
        <div class="col-sm-6 col-xl-2">
            <div class="gov-card p-3 border-start border-4 border-info h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">BLOCK GRANT</div>
                <h5 class="fw-bold text-dark mb-0 mt-1">
                    LKR {{ number_format($summary['block_grant'] / 1000000000, 2) }} B
                </h5>
                <div class="text-muted small" style="font-size: 0.72rem;">
                    LKR {{ number_format($summary['block_grant'], 0) }}
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.72rem;">
                    Recurrent &bull; <strong>{{ $summary['total_allocation'] > 0 ? number_format(($summary['block_grant'] / $summary['total_allocation']) * 100, 1) : 0 }}%</strong>
                </div>
            </div>
        </div>

        <!-- PSDG -->
        <div class="col-sm-6 col-xl-2">
            <div class="gov-card p-3 border-start border-4 border-success h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">PSDG (CAPITAL)</div>
                <h5 class="fw-bold text-dark mb-0 mt-1">
                    LKR {{ number_format($summary['psdg'] / 1000000000, 2) }} B
                </h5>
                <div class="text-muted small" style="font-size: 0.72rem;">
                    LKR {{ number_format($summary['psdg'], 0) }}
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.72rem;">
                    Capital Dev &bull; <strong>{{ $summary['total_allocation'] > 0 ? number_format(($summary['psdg'] / $summary['total_allocation']) * 100, 1) : 0 }}%</strong>
                </div>
            </div>
        </div>

        <!-- CBG -->
        <div class="col-sm-6 col-xl-2">
            <div class="gov-card p-3 border-start border-4 border-warning h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">CBG (CRITERIA)</div>
                <h5 class="fw-bold text-dark mb-0 mt-1">
                    LKR {{ number_format($summary['cbg'] / 1000000000, 2) }} B
                </h5>
                <div class="text-muted small" style="font-size: 0.72rem;">
                    LKR {{ number_format($summary['cbg'], 0) }}
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.72rem;">
                    District Equity &bull; <strong>{{ $summary['total_allocation'] > 0 ? number_format(($summary['cbg'] / $summary['total_allocation']) * 100, 1) : 0 }}%</strong>
                </div>
            </div>
        </div>

        <!-- Other Approved Grants -->
        <div class="col-sm-6 col-xl-2">
            <div class="gov-card p-3 border-start border-4 border-secondary h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">OTHER GRANTS</div>
                <h5 class="fw-bold text-dark mb-0 mt-1">
                    LKR {{ number_format($summary['other_approved'] / 1000000000, 2) }} B
                </h5>
                <div class="text-muted small" style="font-size: 0.72rem;">
                    LKR {{ number_format($summary['other_approved'], 0) }}
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.72rem;">
                    Special/Line &bull; <strong>{{ $summary['total_allocation'] > 0 ? number_format(($summary['other_approved'] / $summary['total_allocation']) * 100, 1) : 0 }}%</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Visual Proportion Bar -->
    @if($summary['total_allocation'] > 0)
        <div class="gov-card p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark small">
                    <i class="bi bi-pie-chart-fill text-primary me-1"></i> Grant Composition Breakdown (Total: LKR {{ number_format($summary['total_allocation'], 2) }})
                </span>
                <span class="badge bg-light text-dark border font-monospace small">FY {{ $summary['financial_year']?->year }}</span>
            </div>
            @php
                $tot = $summary['total_allocation'];
                $pBlock = round(($summary['block_grant'] / $tot) * 100, 1);
                $pPsdg  = round(($summary['psdg'] / $tot) * 100, 1);
                $pCbg   = round(($summary['cbg'] / $tot) * 100, 1);
                $pOther = round(($summary['other_approved'] / $tot) * 100, 1);
            @endphp
            <div class="progress" style="height: 22px; border-radius: 6px; overflow: hidden;">
                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $pBlock }}%;" title="Block Grant: LKR {{ number_format($summary['block_grant'], 2) }} ({{ $pBlock }}%)">
                    Block Grant {{ $pBlock }}%
                </div>
                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pPsdg }}%;" title="PSDG: LKR {{ number_format($summary['psdg'], 2) }} ({{ $pPsdg }}%)">
                    PSDG {{ $pPsdg }}%
                </div>
                <div class="progress-bar bg-warning text-dark" role="progressbar" style="width: {{ $pCbg }}%;" title="CBG: LKR {{ number_format($summary['cbg'], 2) }} ({{ $pCbg }}%)">
                    CBG {{ $pCbg }}%
                </div>
                <div class="progress-bar bg-secondary" role="progressbar" style="width: {{ $pOther }}%;" title="Other Grants: LKR {{ number_format($summary['other_approved'], 2) }} ({{ $pOther }}%)">
                    Other {{ $pOther }}%
                </div>
            </div>
            <div class="d-flex flex-wrap gap-4 mt-2 pt-2 border-top text-muted small" style="font-size: 0.78rem;">
                <div><span class="badge bg-primary me-1">&nbsp;</span> Block Grant: LKR 40,000,000,000 ({{ $pBlock }}%)</div>
                <div><span class="badge bg-success me-1">&nbsp;</span> PSDG: LKR 5,000,000,000 ({{ $pPsdg }}%)</div>
                <div><span class="badge bg-warning me-1">&nbsp;</span> CBG: LKR 2,000,000,000 ({{ $pCbg }}%)</div>
                <div><span class="badge bg-secondary me-1">&nbsp;</span> Other approved grants: LKR 1,000,000,000 ({{ $pOther }}%)</div>
            </div>
        </div>
    @endif

    <!-- Grant Type Allocation Table -->
    <div class="gov-card p-3 mb-4">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
            <div>
                <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-table text-primary me-2"></i>Official Grant Allocations for Financial Year {{ $summary['financial_year']?->year ?? date('Y') }}
                </h6>
                <small class="text-muted">Statutory appropriations sanctioned by Northern Provincial Council Statute and Central Government</small>
            </div>
            <a href="{{ route('grant-allocations.create', ['financial_year_id' => $summary['financial_year']?->id]) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-pencil-square me-1"></i> Edit Amounts
            </a>
        </div>

        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 140px;">Grant Code</th>
                        <th>Grant Classification &amp; Description</th>
                        <th style="width: 120px;">Category</th>
                        <th style="width: 170px;">Statute Reference</th>
                        <th class="text-end" style="width: 180px;">Allocated Amount</th>
                        <th class="text-center" style="width: 90px;">% Share</th>
                        <th class="text-center" style="width: 110px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sum = 0; @endphp
                    @forelse($summary['grants'] as $grant)
                        @php 
                            $sum += $grant->amount; 
                            $pct = $summary['total_allocation'] > 0 ? ($grant->amount / $summary['total_allocation']) * 100 : 0;
                        @endphp
                        <tr>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace fw-bold px-2 py-1" style="font-size: 0.78rem;">
                                    {{ $grant->grant_type }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                                    {{ $grant->grant_name }}
                                </div>
                                <div class="text-muted small mt-1" style="font-size: 0.78rem;">
                                    {{ $grant->description }}
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $grant->badge_class }}" style="font-size: 0.72rem;">
                                    {{ $grant->category }}
                                </span>
                            </td>
                            <td>
                                <div class="font-monospace text-dark small fw-semibold">
                                    {{ $grant->statute_reference ?: 'N/A' }}
                                </div>
                                @if($grant->circular_reference)
                                    <div class="text-muted small" style="font-size: 0.72rem;">
                                        Circ: {{ $grant->circular_reference }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="fw-bold text-primary font-monospace" style="font-size: 0.95rem;">
                                    LKR {{ number_format($grant->amount, 2) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border">
                                    {{ number_format($pct, 1) }}%
                                </span>
                            </td>
                            <td class="text-center">
                                @if($grant->status === 'approved')
                                    <span class="badge badge-approved px-2 py-1"><i class="bi bi-check-circle me-1"></i>Approved</span>
                                @elseif($grant->status === 'submitted')
                                    <span class="badge badge-pending px-2 py-1"><i class="bi bi-hourglass-split me-1"></i>Submitted</span>
                                @else
                                    <span class="badge badge-draft px-2 py-1">{{ ucfirst($grant->status) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-info-circle me-1"></i> No grant allocations entered for FY {{ $summary['financial_year']?->year }}.
                                <a href="{{ route('grant-allocations.create', ['financial_year_id' => $summary['financial_year']?->id]) }}" class="ms-2 fw-semibold">
                                    + Enter FY Allocation Now
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($summary['grants']->isNotEmpty())
                    <tfoot class="table-light border-top">
                        <tr class="fw-bold">
                            <td colspan="4" class="text-end text-dark">
                                TOTAL APPROVED PROVINCIAL BUDGET ALLOCATION:
                            </td>
                            <td class="text-end text-primary font-monospace" style="font-size: 1.05rem;">
                                LKR {{ number_format($sum, 2) }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary text-white">100.0%</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success-subtle text-success">Sanctioned</span>
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- Relationship with Vote Allocations & TOD Imprests -->
    <div class="row g-3">
        <div class="col-md-6">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-diagram-3-fill text-primary fs-5"></i>
                    <h6 class="fw-bold text-dark mb-0">Departmental Vote Distribution</h6>
                </div>
                <p class="text-muted small mb-2" style="font-size: 0.8rem;">
                    Once the Total Provincial Allocation (LKR {{ number_format($summary['total_allocation'], 2) }}) is authorized at the start of the year, it is apportioned across the 5 Provincial Ministries and 32 Institutions through <strong>Annual Budget Allocations (Votes 301 - 305)</strong>.
                </p>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                    <span class="text-muted">Total Apportioned to Votes:</span>
                    <strong class="text-dark font-monospace">LKR {{ number_format($summary['vote_allocated'], 2) }}</strong>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="gov-card p-3 border-start border-4 border-success">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-bank2 text-success fs-5"></i>
                    <h6 class="fw-bold text-dark mb-0">TOD Cash Requisitions Alignment</h6>
                </div>
                <p class="text-muted small mb-2" style="font-size: 0.8rem;">
                    Monthly cash requests sent to the General Treasury Department of Treasury Operations (TOD) directly correspond to these grants:
                    <strong>Recurrent Imprests</strong> draw against the <strong>Block Grant</strong>, while <strong>Capital Imprests</strong> draw against <strong>PSDG &amp; CBG</strong>.
                </p>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                    <span class="text-muted">Inflow Channel:</span>
                    <a href="{{ route('tod-imprests.index') }}" class="fw-semibold text-success text-decoration-none">
                        Manage Imprests from TOD &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
