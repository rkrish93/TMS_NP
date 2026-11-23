@extends('layouts.app')

@section('title', 'Treasury Executive Dashboard')

@section('content')
<div class="container-fluid px-0">

    <!-- Government Official Header Banner -->
    <div class="gov-banner mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2 bg-white bg-opacity-10 rounded-3 border border-white border-opacity-20">
                        <i class="bi bi-bank2 text-warning fs-2"></i>
                    </div>
                    <div>
                        <div class="text-warning text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 1.5px;">
                            வடக்கு மாகாண சபை • Northern Provincial Council • උතුරු පළාත් සභාව
                        </div>
                        <h2 class="h4 text-white fw-bold mb-1">Treasury Management & Budget Allocation System</h2>
                        <p class="text-white text-opacity-75 mb-0" style="font-size: 0.85rem;">
                            Provincial Treasury, Finance Department • Official Financial Balances & Distribution Oversight
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <div class="d-inline-flex flex-column align-items-lg-end bg-white bg-opacity-10 px-3 py-2 rounded-3 border border-white border-opacity-20">
                    <span class="text-warning fw-semibold" style="font-size: 0.72rem; letter-spacing: 1px;">ACTIVE FINANCIAL YEAR</span>
                    <span class="text-white fw-bold fs-5">{{ $selectedYear ? $selectedYear->year : '2026' }}</span>
                    <span class="text-white text-opacity-75" style="font-size: 0.72rem;">
                        <i class="bi bi-clock-history me-1"></i>Updated: {{ now()->format('d M Y, h:i A') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Interactive Dashboard Filter Toolbar -->
    <div class="filter-panel mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-funnel-fill text-primary"></i>
                <h6 class="fw-bold mb-0 text-dark">Official Treasury Control Filters</h6>
            </div>
            @if(count(array_filter($filters)) > 1)
                <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary py-1 px-3" style="font-size: 0.78rem;">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset All Filters
                </a>
            @endif
        </div>

        @if($isInstitutionUser)
            <div class="alert alert-info py-2 px-3 mb-3 d-flex align-items-center gap-2 border-0 shadow-sm" style="font-size: 0.82rem;">
                <i class="bi bi-shield-lock-fill text-primary fs-5"></i>
                <div>
                    <strong>Institution Scoped Access:</strong> You are logged in as <strong>{{ Auth::user()->name }}</strong> ({{ Auth::user()->institution->name ?? 'Your Institution' }}). In accordance with Provincial Treasury financial rules, access is strictly scoped to your institution's allocation distributions.
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-end">
            <!-- Financial Year Filter -->
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">FINANCIAL YEAR</label>
                <select name="financial_year_id" class="form-select form-select-sm shadow-none">
                    @foreach($financialYears as $fy)
                        <option value="{{ $fy->id }}" {{ $selectedYearId == $fy->id ? 'selected' : '' }}>
                            FY {{ $fy->year }} {{ $fy->is_active ? '(Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Vote Filter -->
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">PROVINCIAL VOTE</label>
                <select name="vote_id" class="form-select form-select-sm shadow-none">
                    <option value="">All Votes (301 - 305)</option>
                    @foreach($votes as $vote)
                        <option value="{{ $vote->id }}" {{ ($filters['vote_id'] ?? '') == $vote->id ? 'selected' : '' }}>
                            Vote {{ $vote->number }} - {{ Str::limit($vote->description, 32) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Financial Head Filter -->
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">FINANCIAL HEAD</label>
                <select name="financial_head_id" class="form-select form-select-sm shadow-none">
                    <option value="">All Financial Heads</option>
                    @foreach($financialHeads as $head)
                        <option value="{{ $head->id }}" {{ ($filters['financial_head_id'] ?? '') == $head->id ? 'selected' : '' }}>
                            Head {{ $head->code }} - {{ Str::limit($head->description, 30) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Institution Filter -->
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">INSTITUTION (32)</label>
                @if($isInstitutionUser)
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ Auth::user()->institution->name ?? 'Locked' }}" readonly disabled>
                @else
                    <select name="institution_id" class="form-select form-select-sm shadow-none">
                        <option value="">All 32 Institutions</option>
                        @foreach($institutions as $inst)
                            <option value="{{ $inst->id }}" {{ ($filters['institution_id'] ?? '') == $inst->id ? 'selected' : '' }}>
                                [{{ $inst->code }}] {{ Str::limit($inst->name, 24) }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <!-- Supplementary Source Filter -->
            <div class="col-md-1">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SOURCE</label>
                <select name="source" class="form-select form-select-sm shadow-none">
                    <option value="">All</option>
                    <option value="treasury" {{ ($filters['source'] ?? '') === 'treasury' ? 'selected' : '' }}>Treasury</option>
                    <option value="ministry" {{ ($filters['source'] ?? '') === 'ministry' ? 'selected' : '' }}>Ministry</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">
                    <i class="bi bi-funnel"></i> Apply
                </button>
            </div>
        </form>
    </div>

    <!-- Provincial Grant Allocation Envelope Banner (Start of FY) -->
    @if(isset($provincialGrantSummary) && $provincialGrantSummary['total_allocation'] > 0)
        <div class="gov-card p-3 mb-4 border-start border-4 border-primary" style="background: linear-gradient(135deg, #ffffff 0%, #f0f7ff 100%);">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary text-white p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-wallet2 fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary text-white text-uppercase px-2 py-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                Central Government Appropriation
                            </span>
                            <span class="badge bg-light text-dark border font-monospace small">FY {{ $provincialGrantSummary['financial_year']?->year }}</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-0 mt-1">
                            Approved Provincial Budget Allocation: <span class="text-primary font-monospace">LKR {{ number_format($provincialGrantSummary['total_allocation'], 2) }}</span>
                        </h5>
                        <div class="text-muted small mt-1" style="font-size: 0.78rem;">
                            Sanctioned by Finance Commission &amp; Northern Provincial Council Appropriation Statute
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="d-flex gap-2 text-center" style="font-size: 0.75rem;">
                        <div class="p-2 bg-white rounded border">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">BLOCK GRANT</span>
                            <strong class="text-primary font-monospace">LKR {{ number_format($provincialGrantSummary['block_grant'] / 1000000000, 1) }}B</strong>
                        </div>
                        <div class="p-2 bg-white rounded border">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">PSDG</span>
                            <strong class="text-success font-monospace">LKR {{ number_format($provincialGrantSummary['psdg'] / 1000000000, 1) }}B</strong>
                        </div>
                        <div class="p-2 bg-white rounded border">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">CBG</span>
                            <strong class="text-warning font-monospace">LKR {{ number_format($provincialGrantSummary['cbg'] / 1000000000, 1) }}B</strong>
                        </div>
                        <div class="p-2 bg-white rounded border">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">OTHER</span>
                            <strong class="text-secondary font-monospace">LKR {{ number_format($provincialGrantSummary['other_approved'] / 1000000000, 1) }}B</strong>
                        </div>
                    </div>
                    <a href="{{ route('grant-allocations.index', ['financial_year_id' => $provincialGrantSummary['financial_year']?->id]) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-sliders me-1"></i> Grant Details &rarr;
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- Section 1: Financial Overview KPI Cards (Approved Balances Only) -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Annual Budget Allocation -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="gov-card kpi-card kpi-budget p-3 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="kpi-label">Annual Budget</div>
                    <div class="kpi-icon bg-info-subtle text-info">
                        <i class="bi bi-calendar4-week"></i>
                    </div>
                </div>
                <div class="kpi-value">
                    <span class="kpi-currency">LKR</span>{{ number_format($totalAnnualBudget, 2) }}
                </div>
                <div class="mt-2 text-muted d-flex align-items-center" style="font-size: 0.72rem;">
                    <i class="bi bi-check-circle-fill text-success me-1"></i> Approved Appropriation
                </div>
            </div>
        </div>

        <!-- 2. Total Supplementary Allocations -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="gov-card kpi-card kpi-supplementary p-3 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="kpi-label">Supplementary</div>
                    <div class="kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-plus-slash-minus"></i>
                    </div>
                </div>
                <div class="kpi-value">
                    <span class="kpi-currency">LKR</span>{{ number_format($totalSupplementary, 2) }}
                </div>
                <div class="mt-2 text-muted d-flex align-items-center" style="font-size: 0.72rem;">
                    <i class="bi bi-building-add text-primary me-1"></i> Treasury & Line Ministries
                </div>
            </div>
        </div>

        <!-- 3. Total Revised Budget Allocation -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="gov-card kpi-card kpi-revised p-3 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="kpi-label">Revised Budget</div>
                    <div class="kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-calculator"></i>
                    </div>
                </div>
                <div class="kpi-value">
                    <span class="kpi-currency">LKR</span>{{ number_format($totalRevisedBudget, 2) }}
                </div>
                <div class="mt-2 text-muted d-flex align-items-center" style="font-size: 0.72rem;">
                    <i class="bi bi-arrow-repeat text-success me-1"></i> Budget + Net Revisions
                </div>
            </div>
        </div>

        <!-- 4. Total Available Allocation -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="gov-card kpi-card p-3 h-100" style="border-top-color: #0d2238;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="kpi-label">Total Available</div>
                    <div class="kpi-icon bg-dark-subtle text-dark">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
                <div class="kpi-value">
                    <span class="kpi-currency">LKR</span>{{ number_format($totalAvailable, 2) }}
                </div>
                <div class="mt-2 text-muted d-flex align-items-center" style="font-size: 0.72rem;">
                    <i class="bi bi-wallet2 text-dark me-1"></i> Revised + Supplementary
                </div>
            </div>
        </div>

        <!-- 5. Total Distributed to 32 Institutions -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="gov-card kpi-card kpi-distributed p-3 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="kpi-label">Distributed (32 Inst)</div>
                    <div class="kpi-icon bg-warning-subtle text-warning">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                </div>
                <div class="kpi-value">
                    <span class="kpi-currency">LKR</span>{{ number_format($totalDistributed, 2) }}
                </div>
                <div class="mt-2 text-muted d-flex align-items-center" style="font-size: 0.72rem;">
                    <i class="bi bi-send-check text-warning me-1"></i> Approved Distributions
                </div>
            </div>
        </div>

        <!-- 6. Remaining Undistributed Allocation -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="gov-card kpi-card kpi-remaining p-3 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="kpi-label">Remaining Balance</div>
                    <div class="kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-pie-chart-fill"></i>
                    </div>
                </div>
                <div class="kpi-value text-danger">
                    <span class="kpi-currency text-danger">LKR</span>{{ number_format($remainingUndistributed, 2) }}
                </div>
                <div class="mt-2 text-muted d-flex align-items-center" style="font-size: 0.72rem;">
                    <i class="bi bi-shield-exclamation text-danger me-1"></i> Undistributed Reserve
                </div>
            </div>
        </div>
    </div>

    <!-- Section 2: Visual Charts & Analytics Row -->
    <div class="row g-3 mb-4">
        <!-- Distribution vs Reserve Doughnut Chart -->
        <div class="col-lg-4">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-pie-chart text-primary me-1"></i> Allocation Distribution Ratio
                    </h6>
                    <span class="badge bg-light text-secondary border">Approved Only</span>
                </div>
                <div style="position: relative; height: 240px;">
                    <canvas id="distributionDoughnutChart"></canvas>
                </div>
                <div class="row text-center mt-3 pt-2 border-top g-2">
                    <div class="col-6 border-end">
                        <div class="text-muted" style="font-size: 0.72rem;">DISTRIBUTED SHARE</div>
                        <div class="fw-bold text-warning" style="font-size: 1.05rem;">
                            {{ $totalAvailable > 0 ? round(($totalDistributed / $totalAvailable) * 100, 1) : 0 }}%
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size: 0.72rem;">RESERVE SHARE</div>
                        <div class="fw-bold text-danger" style="font-size: 1.05rem;">
                            {{ $totalAvailable > 0 ? round(($remainingUndistributed / $totalAvailable) * 100, 1) : 0 }}%
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Institutions Fund Distribution Bar Chart -->
        <div class="col-lg-5">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-bar-chart-fill text-success me-1"></i> Top Institutional Allocations
                    </h6>
                    <span class="badge bg-light text-secondary border">Top 8 Entities</span>
                </div>
                <div style="position: relative; height: 260px;">
                    <canvas id="topInstitutionsBarChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Supplementary Allocation Sources -->
        <div class="col-lg-3">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-layers-half text-info me-1"></i> Supplementary Sources
                    </h6>
                    <span class="badge bg-light text-secondary border">Origin</span>
                </div>
                <div style="position: relative; height: 170px;">
                    <canvas id="supplementarySourceChart"></canvas>
                </div>
                <div class="mt-3 pt-2 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 0.8rem;">
                        <span class="text-muted"><i class="bi bi-circle-fill text-primary me-1" style="font-size: 0.6rem;"></i> State Treasury:</span>
                        <strong class="text-dark">LKR {{ number_format($supplementaryBreakdown['treasury'], 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                        <span class="text-muted"><i class="bi bi-circle-fill text-info me-1" style="font-size: 0.6rem;"></i> Line Ministries:</span>
                        <strong class="text-dark">LKR {{ number_format($supplementaryBreakdown['ministries'], 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: Approval Overview & Workflow Cards -->
    <div class="row g-3 mb-4" id="approvals-section">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="bi bi-shield-check text-warning me-1"></i> Treasury Approval Pipeline Overview
                </h5>
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle px-3 py-2 fw-semibold">
                    <i class="bi bi-hourglass-split me-1"></i> Total Pending Action: {{ $pendingSummary['total_pending'] }}
                </span>
            </div>
        </div>

        <!-- Pending Annual Allocations -->
        <div class="col-md-3">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">PENDING ANNUAL ALLOCATIONS</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $pendingSummary['pending_annual'] }}</h3>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    <a href="{{ route('budget-allocations.index', ['status' => 'submitted']) }}" class="text-primary text-decoration-none">
                        Review submissions <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Pending Supplementary Allocations -->
        <div class="col-md-3">
            <div class="gov-card p-3 border-start border-4 border-info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">PENDING SUPPLEMENTARY</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $pendingSummary['pending_supplementary'] }}</h3>
                    </div>
                    <div class="rounded-circle bg-info-subtle text-info p-3">
                        <i class="bi bi-file-earmark-plus fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    <a href="{{ route('supplementary-allocations.index', ['status' => 'submitted']) }}" class="text-info text-decoration-none">
                        Review submissions <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Pending Allocation Distributions -->
        <div class="col-md-3">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">PENDING DISTRIBUTIONS</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $pendingSummary['pending_distributions'] }}</h3>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning p-3">
                        <i class="bi bi-diagram-3 fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    <a href="{{ route('allocation-distributions.index', ['status' => 'submitted']) }}" class="text-warning text-decoration-none">
                        Review submissions <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Pending Revisions -->
        <div class="col-md-3">
            <div class="gov-card p-3 border-start border-4 border-secondary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">PENDING REVISIONS</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $pendingSummary['pending_revisions'] }}</h3>
                    </div>
                    <div class="rounded-circle bg-secondary-subtle text-secondary p-3">
                        <i class="bi bi-pencil-square fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    <a href="{{ route('allocation-revisions.index') }}" class="text-secondary text-decoration-none">
                        View revisions log <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 4: Supplementary Allocations Detail (Ministry-wise Summary) -->
    <div class="row g-3 mb-4">
        <div class="col-lg-12">
            <div class="gov-card p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-1">
                            <i class="bi bi-building-check text-primary me-1"></i> Ministry-wise Supplementary Allocation Summary
                        </h6>
                        <span class="text-muted" style="font-size: 0.78rem;">
                            Direct grants and capital transfers received from national line ministries
                        </span>
                    </div>
                    <a href="{{ route('supplementary-allocations.create') }}" class="btn btn-sm btn-outline-primary" style="font-size: 0.78rem;">
                        <i class="bi bi-plus-lg me-1"></i> Add Supplementary Allocation
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table gov-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Ministry Name</th>
                                <th>Grants Count</th>
                                <th class="text-end">Approved Total (LKR)</th>
                                <th>Provincial Share</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ministryWiseSummary as $index => $mSummary)
                                @php
                                    $mShare = $totalSupplementary > 0 ? ($mSummary['total_amount'] / $totalSupplementary) * 100 : 0;
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $mSummary['ministry_name'] }}</div>
                                        <small class="text-muted">{{ $mSummary['ministry_code'] }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-secondary px-2 py-1">
                                            {{ $mSummary['count'] }} allocations
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-dark">
                                        {{ number_format($mSummary['total_amount'], 2) }}
                                    </td>
                                    <td style="width: 250px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $mShare }}%"></div>
                                            </div>
                                            <small class="text-muted fw-semibold">{{ round($mShare, 1) }}%</small>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge badge-approved px-2 py-1">
                                            <i class="bi bi-check-circle me-1"></i>Approved
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">
                                        No ministry supplementary allocations found for the active filter set.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 5: Institution Overview (All 32 Northern Provincial Council Institutions) -->
    <div class="row g-3 mb-4" id="institutions-section">
        <div class="col-12">
            <div class="gov-card p-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-buildings text-warning me-1"></i> Northern Provincial Council Institutions (32)
                            </h6>
                            <span class="badge bg-primary px-2 py-1" style="font-size: 0.72rem;">
                                {{ $institutionOverview['total_institutions'] }} Total
                            </span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.72rem;">
                                {{ $institutionOverview['active_institutions_count'] }} Distributed
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">
                            Approved fund allocations distributed across Departments, Zonal Education Offices, RDHS, and Local Councils
                        </div>
                    </div>

                    <!-- Search Input for Institutions -->
                    <div class="d-flex align-items-center gap-2">
                        <div class="input-group input-group-sm" style="max-width: 280px;">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" id="institutionSearchInput" class="form-control" placeholder="Search 32 institutions...">
                        </div>
                        <a href="{{ route('institutions.create') }}" class="btn btn-sm btn-outline-primary text-nowrap" style="font-size: 0.78rem;">
                            <i class="bi bi-building-add me-1"></i> Register Institution
                        </a>
                        <a href="{{ route('institutions.index') }}" class="btn btn-sm btn-outline-secondary text-nowrap" style="font-size: 0.78rem;">
                            <i class="bi bi-list-ul me-1"></i> Manage Directory
                        </a>
                        <a href="{{ route('allocation-distributions.create') }}" class="btn btn-sm btn-primary text-nowrap" style="font-size: 0.78rem;">
                            <i class="bi bi-diagram-3-fill me-1"></i> Distribute Funds
                        </a>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                    <table class="table gov-table mb-0 align-middle" id="institutionsTable">
                        <thead class="sticky-top bg-light">
                            <tr>
                                <th>Code</th>
                                <th>Institution Name</th>
                                <th class="text-center">Distributions</th>
                                <th class="text-end">Approved Allocation (LKR)</th>
                                <th>Provincial Share</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($institutionOverview['institutions'] as $inst)
                                <tr>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark border fw-bold">
                                            {{ $inst['code'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $inst['name'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-secondary border px-2 py-1">
                                            {{ $inst['distribution_count'] }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold {{ $inst['approved_allocation'] > 0 ? 'text-primary' : 'text-muted' }}">
                                        {{ number_format($inst['approved_allocation'], 2) }}
                                    </td>
                                    <td style="width: 220px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, $inst['share_percentage'] * 4) }}%"></div>
                                            </div>
                                            <small class="text-muted fw-semibold">{{ $inst['share_percentage'] }}%</small>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        @if($inst['approved_allocation'] > 0)
                                            <span class="badge badge-approved px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i>Funded
                                            </span>
                                        @else
                                            <span class="badge badge-draft px-2 py-1">
                                                Pending Allocation
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 6: Recent Activities Feed (Multi-Card Government Ledger) -->
    <div class="row g-3 mb-4" id="recent-activities-section">
        <!-- Recent Annual Allocations -->
        <div class="col-lg-4">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-calendar-check text-primary me-1"></i> Recent Annual Allocations
                    </h6>
                    <a href="{{ route('budget-allocations.index') }}" class="text-primary text-decoration-none" style="font-size: 0.75rem;">
                        View all <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

                <div class="d-flex flex-column gap-2">
                    @forelse($recentAllocations as $item)
                        <div class="p-2 rounded border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $item->reference_no }}</span>
                                <span class="badge {{ $item->status === 'approved' ? 'badge-approved' : 'badge-pending' }} px-2 py-1">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">
                                Vote {{ $item->vote->number ?? '-' }} | Head {{ $item->financialHead->code ?? '-' }} • {{ $item->description }}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="font-size: 0.75rem;">
                                <span class="text-muted"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($item->recorded_at)->format('d M Y') }}</span>
                                <span class="fw-bold text-primary">LKR {{ number_format($item->amount, 2) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-3">No recent annual allocations recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Recent Supplementary Allocations -->
        <div class="col-lg-4">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-file-earmark-plus text-info me-1"></i> Recent Supplementary
                    </h6>
                    <a href="{{ route('supplementary-allocations.index') }}" class="text-info text-decoration-none" style="font-size: 0.75rem;">
                        View all <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

                <div class="d-flex flex-column gap-2">
                    @forelse($recentSupplementary as $item)
                        <div class="p-2 rounded border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $item->reference_no }}</span>
                                <span class="badge {{ $item->status === 'approved' ? 'badge-approved' : 'badge-pending' }} px-2 py-1">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">
                                Source: <strong class="text-dark">{{ ucfirst($item->source) }}</strong> • {{ $item->description }}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="font-size: 0.75rem;">
                                <span class="text-muted"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($item->received_at)->format('d M Y') }}</span>
                                <span class="fw-bold text-info">LKR {{ number_format($item->amount, 2) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-3">No recent supplementary allocations recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Recent Allocation Distributions & Approvals -->
        <div class="col-lg-4">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-diagram-3 text-warning me-1"></i> Recent Distributions
                    </h6>
                    <a href="{{ route('allocation-distributions.index') }}" class="text-warning text-decoration-none" style="font-size: 0.75rem;">
                        View all <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

                <div class="d-flex flex-column gap-2">
                    @forelse($recentDistributions as $item)
                        <div class="p-2 rounded border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $item->reference_no }}</span>
                                <span class="badge {{ $item->status === 'approved' ? 'badge-approved' : 'badge-pending' }} px-2 py-1">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">
                                <i class="bi bi-geo-alt me-1 text-warning"></i>{{ $item->institution->name ?? 'N/A' }}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="font-size: 0.75rem;">
                                <span class="text-muted"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($item->distributed_at)->format('d M Y') }}</span>
                                <span class="fw-bold text-warning text-dark">LKR {{ number_format($item->amount, 2) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-3">No recent distributions recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Live Filter for 32 Institutions Table
        const searchInput = document.getElementById('institutionSearchInput');
        const table = document.getElementById('institutionsTable');
        if (searchInput && table) {
            searchInput.addEventListener('keyup', function () {
                const term = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(function (row) {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(term) ? '' : 'none';
                });
            });
        }

        // 2. Chart.js: Distribution vs Undistributed Doughnut Chart
        const doughnutCtx = document.getElementById('distributionDoughnutChart');
        if (doughnutCtx) {
            new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels: {!! json_encode($distributionChart['labels']) !!},
                    datasets: [{
                        data: {!! json_encode($distributionChart['data']) !!},
                        backgroundColor: ['#d97706', '#dc2626'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                font: { size: 11, family: 'Inter' }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': LKR ' + Number(context.raw).toLocaleString();
                                }
                            }
                        }
                    },
                    cutout: '68%'
                }
            });
        }

        // 3. Chart.js: Supplementary Allocation Sources Chart
        const suppCtx = document.getElementById('supplementarySourceChart');
        if (suppCtx) {
            new Chart(suppCtx, {
                type: 'pie',
                data: {
                    labels: {!! json_encode($supplementaryChart['labels']) !!},
                    datasets: [{
                        data: {!! json_encode($supplementaryChart['data']) !!},
                        backgroundColor: ['#0284c7', '#7c3aed'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                font: { size: 11, family: 'Inter' }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': LKR ' + Number(context.raw).toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }

        // 4. Chart.js: Top Institutions Bar Chart
        const barCtx = document.getElementById('topInstitutionsBarChart');
        if (barCtx) {
            new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($topInstitutionsChart['labels']) !!},
                    datasets: [{
                        label: 'Approved Allocation (LKR)',
                        data: {!! json_encode($topInstitutionsChart['data']) !!},
                        backgroundColor: '#059669',
                        borderRadius: 6,
                        maxBarThickness: 32
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return (value / 1000000) + 'M';
                                },
                                font: { size: 10, family: 'Inter' }
                            },
                            grid: { color: '#f1f5f9' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 10, family: 'Inter' } }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: function(items) {
                                    const index = items[0].dataIndex;
                                    const names = {!! json_encode($topInstitutionsChart['names']) !!};
                                    return names[index] || items[0].label;
                                },
                                label: function(context) {
                                    return 'Approved: LKR ' + Number(context.raw).toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush

