@extends('layouts.app')

@section('title', 'Treasury Executive Dashboard')

@section('content')
@php
    $fmtM = function ($amount, bool $withCurrency = true): string {
        $val = number_format(((float) $amount) / 1000000, 2);
        return $withCurrency ? "LKR {$val} M" : "{$val} M";
    };
    $recurrentShare = $totalAllocation > 0 ? round(($recurrentAllocation / $totalAllocation) * 100, 1) : 0;
    $capitalShare   = $totalAllocation > 0 ? round(($capitalAllocation / $totalAllocation) * 100, 1) : 0;
    $availableShare = $totalAllocation > 0 ? round(($availableAllocation / $totalAllocation) * 100, 1) : 0;
@endphp
<style>
    .exec-kpi-card {
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        position: relative;
        overflow: hidden;
    }
    .exec-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(14, 41, 66, 0.08);
    }
    .exec-kpi-card .exec-kpi-top {
        height: 4px;
        width: 100%;
        position: absolute;
        top: 0;
        left: 0;
    }
    .exec-kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .exec-kpi-amount {
        font-size: 1.45rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.2;
    }
    .exec-kpi-unit {
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
</style>
<div class="container-fluid px-0">

    @if($isInstitutionUser)
    <!-- ==================== INSTITUTIONAL PROFESSIONAL DASHBOARD ==================== -->
    @php
        $myInstitution = Auth::user()->institution;
        $utilizedPct = $totalAllocation > 0 ? min(100, round(($utilizedAmount / $totalAllocation) * 100, 1)) : 0;
    @endphp

    <!-- Institutional Header Banner -->
    <div class="gov-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2 bg-white bg-opacity-10 rounded-3 border border-white border-opacity-20">
                        <i class="bi bi-building-check text-warning fs-2"></i>
                    </div>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge bg-warning text-dark fw-bold px-2 py-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                HEAD {{ $myInstitution->financial_head_no ?? '-' }}
                            </span>
                            <span class="text-warning text-uppercase fw-semibold" style="font-size: 0.78rem; letter-spacing: 1px;">
                                Northern Provincial Council
                            </span>
                        </div>
                        <h2 class="h4 text-white fw-bold mb-1">
                            {{ $myInstitution->name ?? 'Provincial Institution Dashboard' }}
                        </h2>
                        <p class="text-white text-opacity-75 mb-0" style="font-size: 0.84rem;">
                            Welcome, <strong class="text-white">{{ Auth::user()->name }}</strong>
                            <span class="badge bg-white bg-opacity-20 text-primary ms-1" style="font-size: 0.7rem;">{{ Auth::user()->role_name }}</span>

                        </p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end">
                <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                    @if(Auth::user()->canRequestImprest())
                        <a href="{{ route('imprests.create') }}" class="btn btn-warning text-dark fw-semibold btn-sm px-3 py-2 shadow-sm">
                            <i class="bi bi-plus-circle-fill me-1"></i> Request Imprest
                        </a>
                    @elseif(Auth::user()->canCertifyImprest() && Auth::user()->canAccessMenu('view-imprest'))
                        <a href="{{ route('imprests.index', ['status' => 'submitted']) }}" class="btn btn-warning text-dark fw-semibold btn-sm px-3 py-2 shadow-sm">
                            <i class="bi bi-patch-check-fill me-1"></i> Certify Imprests
                            @if(($instImprestStats['pending_certification'] ?? 0) > 0)
                                <span class="badge bg-dark text-warning ms-1">{{ $instImprestStats['pending_certification'] }}</span>
                            @endif
                        </a>
                    @endif
                    @if(Auth::user()->canAccessMenu('view-budget-votes'))
                        <a href="{{ route('budget-votes.index') }}" class="btn btn-outline-light fw-semibold btn-sm px-3 py-2">
                            <i class="bi bi-journal-bookmark me-1"></i> Votes &amp; Allocations
                        </a>
                    @endif
                </div>
                <div class="text-white text-opacity-75 mt-2" style="font-size: 0.72rem;">
                    <i class="bi bi-calendar3 me-1 text-warning"></i>Active Financial Year: <strong>FY {{ $selectedYear ? $selectedYear->year : '2026' }}</strong>

                </div>
            </div>
        </div>
    </div>
    @elseif(!empty($isTreasuryUserOnly))
    <!-- ==================== TREASURY USER FOCUSED DASHBOARD ==================== -->
    <div class="gov-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2 bg-white bg-opacity-10 rounded-3 border border-white border-opacity-20">
                        <i class="bi bi-bank2 text-warning fs-2"></i>
                    </div>
                    <div>
                        <div class="text-warning text-uppercase fw-semibold" style="font-size: 0.78rem; letter-spacing: 1px;">
                            Northern Provincial Council &bull; Provincial Treasury &bull; FY {{ $selectedYear ? $selectedYear->year : '2026' }}
                        </div>
                        <h2 class="h4 text-white fw-bold mb-1">Provincial Treasury Operations Dashboard</h2>
                        <p class="text-white text-opacity-75 mb-0" style="font-size: 0.84rem;">
                            Welcome, <strong class="text-white">{{ Auth::user()->name }}</strong>
                            <span class="badge bg-white bg-opacity-20 text-white ms-1" style="font-size: 0.7rem;">{{ Auth::user()->role_name }}</span>

                        </p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end">
                <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                    @if(Auth::user()->canAccessMenu('view-imprest'))
                        <a href="{{ route('imprests.index', ['status' => 'certified']) }}" class="btn btn-warning text-dark fw-semibold btn-sm px-3 py-2 shadow-sm">
                            <i class="bi bi-shield-check me-1"></i> Verify Imprests
                            @if(($treasuryOpsStats['awaiting_check'] ?? 0) > 0)
                                <span class="badge bg-dark text-warning ms-1">{{ $treasuryOpsStats['awaiting_check'] }}</span>
                            @endif
                        </a>
                    @endif
                    @if(Auth::user()->canAccessMenu('view-tod-imprests'))
                        <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-light fw-semibold btn-sm px-3 py-2">
                            <i class="bi bi-bank me-1"></i> Received from TOD
                        </a>
                    @endif
                </div>
                <div class="text-white text-opacity-75 mt-2" style="font-size: 0.72rem;">
                    <i class="bi bi-calendar3 me-1 text-warning"></i>Active Financial Year: <strong>FY {{ $selectedYear ? $selectedYear->year : '2026' }}</strong>
                </div>
            </div>
        </div>
    </div>
    @else
    <!-- Government Official Header Banner (Central Treasury) -->
    <div class="gov-banner mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2 bg-white bg-opacity-10 rounded-3 border border-white border-opacity-20">
                        <i class="bi bi-bank2 text-warning fs-2"></i>
                    </div>
                    <div>
                        <div class="text-warning text-uppercase fw-semibold" style="font-size: 0.90rem; letter-spacing: 1.5px;">
                            வடக்கு மாகாண சபை • Northern Provincial Council
                        </div>
                        <h2 class="h4 text-white fw-bold mb-1">Treasury Management Information System</h2>
                        <p class="text-white text-opacity-75 mb-0" style="font-size: 0.85rem;">
                            Provincial Treasury,  • Official Financial Balances & Distribution Oversight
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

    <!-- Interactive Dashboard Filter Toolbar (Central Treasury Only) -->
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
                <select name="institution_id" class="form-select form-select-sm shadow-none">
                    <option value="">All 32 Institutions</option>
                    @foreach($institutions as $inst)
                        <option value="{{ $inst->id }}" {{ ($filters['institution_id'] ?? '') == $inst->id ? 'selected' : '' }}>
                            [{{ $inst->code }}] {{ Str::limit($inst->name, 24) }}
                        </option>
                    @endforeach
                </select>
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

    <!-- Provincial Grant Allocation Envelope Banner (Start of FY - Central Treasury Only) -->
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
                            Approved Provincial Budget Allocation:
                            <span class="text-primary font-monospace" title="LKR {{ number_format($provincialGrantSummary['total_allocation'], 2) }}">
                                {{ $fmtM($provincialGrantSummary['total_allocation']) }}
                            </span>
                        </h5>
                        <div class="text-muted small mt-1" style="font-size: 0.78rem;">
                            Sanctioned by Finance Commission &amp; Northern Provincial Council Appropriation Statute
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="d-flex gap-2 text-center" style="font-size: 0.75rem;">
                        <div class="p-2 bg-white rounded border" title="LKR {{ number_format($provincialGrantSummary['block_grant'], 2) }}">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">BLOCK GRANT</span>
                            <strong class="text-primary font-monospace">{{ $fmtM($provincialGrantSummary['block_grant']) }}</strong>
                        </div>
                        <div class="p-2 bg-white rounded border" title="LKR {{ number_format($provincialGrantSummary['psdg'], 2) }}">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">PSDG</span>
                            <strong class="text-success font-monospace">{{ $fmtM($provincialGrantSummary['psdg']) }}</strong>
                        </div>
                        <div class="p-2 bg-white rounded border" title="LKR {{ number_format($provincialGrantSummary['cbg'], 2) }}">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">CBG</span>
                            <strong class="text-warning font-monospace">{{ $fmtM($provincialGrantSummary['cbg']) }}</strong>
                        </div>
                        <div class="p-2 bg-white rounded border" title="LKR {{ number_format($provincialGrantSummary['other_approved'], 2) }}">
                            <span class="text-muted d-block" style="font-size: 0.7rem;">OTHER</span>
                            <strong class="text-secondary font-monospace">{{ $fmtM($provincialGrantSummary['other_approved']) }}</strong>
                        </div>
                    </div>
                    <a href="{{ route('grant-allocations.index', ['financial_year_id' => $provincialGrantSummary['financial_year']?->id]) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-sliders me-1"></i> Grant Details &rarr;
                    </a>
                </div>
            </div>
        </div>
    @endif
    @endif

    <!-- Section 1: Financial Overview KPI Cards (4 Executive Cards in LKR Millions) -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h6 class="fw-bold text-dark mb-0">
            <i class="bi bi-speedometer2 text-primary me-1"></i> Allocation Overview (FY {{ $selectedYear ? $selectedYear->year : '2026' }})
        </h6>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size: 0.72rem;">
            <i class="bi bi-currency-exchange me-1"></i> All amounts shown in LKR Millions (M)
        </span>
    </div>

    <div class="row g-3 mb-4">
        <!-- 1. Total Allocation -->
        <div class="col-xl-3 col-md-6">
            <div class="exec-kpi-card p-3 h-100 shadow-sm">
                <div class="exec-kpi-top bg-primary"></div>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pt-1">
                    <div>
                        <span class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.72rem; letter-spacing: 0.6px;">Total Allocation</span>
                        <div class="exec-kpi-amount text-dark font-monospace mt-1 text-nowrap" title="Exact: LKR {{ number_format($totalAllocation, 2) }}">
                            <span class="exec-kpi-unit text-primary me-1">LKR</span>{{ number_format($totalAllocation / 1000000, 2) }} <span class="exec-kpi-unit text-primary">M</span>
                        </div>
                    </div>
                    <div class="exec-kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center text-muted" style="font-size: 0.74rem;">
                    <span><i class="bi bi-check-circle-fill text-primary me-1"></i>Budget {{ $fmtM($totalRevisedBudget, false) }}</span>
                    <span class="fw-semibold text-dark">+ Supp {{ $fmtM($totalSupplementary, false) }}</span>
                </div>
            </div>
        </div>

        <!-- 2. Recurrent Allocation -->
        <div class="col-xl-3 col-md-6">
            <div class="exec-kpi-card p-3 h-100 shadow-sm">
                <div class="exec-kpi-top bg-info"></div>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pt-1">
                    <div>
                        <span class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.72rem; letter-spacing: 0.6px;">Recurrent Allocation</span>
                        <div class="exec-kpi-amount text-info font-monospace mt-1 text-nowrap" title="Exact: LKR {{ number_format($recurrentAllocation, 2) }}">
                            <span class="exec-kpi-unit text-muted me-1">LKR</span>{{ number_format($recurrentAllocation / 1000000, 2) }} <span class="exec-kpi-unit">M</span>
                        </div>
                    </div>
                    <div class="exec-kpi-icon bg-info-subtle text-info">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                </div>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center text-muted" style="font-size: 0.74rem;">
                    <span><i class="bi bi-people-fill text-info me-1"></i>Salaries &amp; Operational</span>
                    <span class="badge bg-info-subtle text-info border border-info-subtle">{{ $recurrentShare }}%</span>
                </div>
            </div>
        </div>

        <!-- 3. Capital Allocation -->
        <div class="col-xl-3 col-md-6">
            <div class="exec-kpi-card p-3 h-100 shadow-sm">
                <div class="exec-kpi-top bg-warning"></div>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pt-1">
                    <div>
                        <span class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.72rem; letter-spacing: 0.6px;">Capital Allocation</span>
                        <div class="exec-kpi-amount text-warning-emphasis font-monospace mt-1 text-nowrap" title="Exact: LKR {{ number_format($capitalAllocation, 2) }}">
                            <span class="exec-kpi-unit text-muted me-1">LKR</span>{{ number_format($capitalAllocation / 1000000, 2) }} <span class="exec-kpi-unit">M</span>
                        </div>
                    </div>
                    <div class="exec-kpi-icon bg-warning-subtle text-warning">
                        <i class="bi bi-buildings"></i>
                    </div>
                </div>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center text-muted" style="font-size: 0.74rem;">
                    <span><i class="bi bi-bricks text-warning me-1"></i>PSDG, CBG &amp; Projects</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">{{ $capitalShare }}%</span>
                </div>
            </div>
        </div>

        <!-- 4. Available Allocation -->
        <div class="col-xl-3 col-md-6">
            <div class="exec-kpi-card p-3 h-100 shadow-sm">
                <div class="exec-kpi-top bg-success"></div>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pt-1">
                    <div>
                        <span class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.72rem; letter-spacing: 0.6px;">Available Allocation</span>
                        <div class="exec-kpi-amount text-success font-monospace mt-1 text-nowrap" title="Exact: LKR {{ number_format($availableAllocation, 2) }}">
                            <span class="exec-kpi-unit text-muted me-1">LKR</span>{{ number_format($availableAllocation / 1000000, 2) }} <span class="exec-kpi-unit">M</span>
                        </div>
                    </div>
                    <div class="exec-kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
                <div class="pt-2 border-top d-flex justify-content-between align-items-center text-muted" style="font-size: 0.74rem;">
                    <span>
                        <i class="bi bi-send-check text-success me-1"></i>
                        @if(!empty($filters['institution_id']))
                            Issued: {{ $fmtM($utilizedAmount, false) }}
                        @else
                            Distributed: {{ $fmtM($totalDistributed, false) }}
                        @endif
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $availableShare }}% Left</span>
                </div>
            </div>
        </div>
    </div>

    @if($isInstitutionUser)
    <!-- Institutional Section 2: Budget Mix & Imprest Pipeline -->
    <div class="row g-3 mb-4">
        <!-- Budget Composition & Utilization -->
        <div class="col-lg-5">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-pie-chart-fill text-primary me-1"></i> Budget Composition &amp; Utilization
                    </h6>
                    <span class="badge bg-light text-secondary border">FY {{ $selectedYear ? $selectedYear->year : '2026' }}</span>
                </div>
                <div style="position: relative; height: 210px;">
                    <canvas id="institutionMixChart"></canvas>
                </div>
                <div class="mt-3 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.78rem;">
                        <span class="text-muted fw-semibold">Imprest Utilization Progress</span>
                        <span class="fw-bold text-dark font-monospace">{{ $utilizedPct }}% ({{ $fmtM($utilizedAmount) }} / {{ $fmtM($totalAllocation) }})</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 99px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $utilizedPct }}%;" aria-valuenow="{{ $utilizedPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Institutional Imprest Request Pipeline -->
        <div class="col-lg-7">
            <div class="gov-card p-3 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-cash-coin text-warning me-1"></i> Imprest Request Status Summary
                        </h6>
                        <small class="text-muted">Live 4-step workflow status for your institution</small>
                    </div>
                    @if(Auth::user()->canAccessMenu('view-imprest'))
                        <a href="{{ route('imprests.index') }}" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.76rem;">
                            View All Imprests <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    @endif
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-3 border bg-light h-100 text-center">
                            <div class="text-warning fs-4 mb-1"><i class="bi bi-hourglass-split"></i></div>
                            <div class="fs-4 fw-bold text-dark">{{ $instImprestStats['pending_certification'] }}</div>
                            <div class="text-muted fw-semibold" style="font-size: 0.7rem;">PENDING CERTIFY</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-3 border bg-light h-100 text-center">
                            <div class="text-info fs-4 mb-1"><i class="bi bi-bank2"></i></div>
                            <div class="fs-4 fw-bold text-dark">{{ $instImprestStats['at_treasury'] }}</div>
                            <div class="text-muted fw-semibold" style="font-size: 0.7rem;">AT TREASURY</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-3 border bg-light h-100 text-center">
                            <div class="text-success fs-4 mb-1"><i class="bi bi-check-circle-fill"></i></div>
                            <div class="fs-4 fw-bold text-success">{{ $instImprestStats['issued_count'] }}</div>
                            <div class="text-muted fw-semibold" style="font-size: 0.7rem;">ISSUED</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 rounded-3 border bg-light h-100 text-center">
                            <div class="text-danger fs-4 mb-1"><i class="bi bi-x-circle-fill"></i></div>
                            <div class="fs-4 fw-bold text-danger">{{ $instImprestStats['rejected_count'] }}</div>
                            <div class="text-muted fw-semibold" style="font-size: 0.7rem;">REJECTED</div>
                        </div>
                    </div>
                </div>

                <div class="mt-auto p-3 rounded-3 border bg-primary-subtle bg-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div style="font-size: 0.8rem;">
                        <span class="text-muted d-block">Total Requested (FY {{ $selectedYear ? $selectedYear->year : '2026' }})</span>
                        <strong class="text-dark font-monospace fs-6">{{ $fmtM($instImprestStats['total_requested']) }}</strong>
                        <span class="text-muted small ms-1">({{ $instImprestStats['total_requests'] }} requests)</span>
                    </div>
                    <div class="text-md-end" style="font-size: 0.8rem;">
                        <span class="text-muted d-block">Total Issued by Treasury</span>
                        <strong class="text-success font-monospace fs-6">{{ $fmtM($instImprestStats['total_issued']) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Institutional Section 3: Recent Imprest Requests & Distributions -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-receipt-cutoff text-primary me-1"></i> Recent Imprest Requests
                    </h6>
                    @if(Auth::user()->canRequestImprest())
                        <a href="{{ route('imprests.create') }}" class="btn btn-sm btn-primary py-1 px-2" style="font-size: 0.75rem;">
                            <i class="bi bi-plus-lg me-1"></i> New Request
                        </a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                        <thead class="table-light text-muted text-uppercase" style="font-size: 0.7rem;">
                            <tr>
                                <th>Reference</th>
                                <th>Type / Vote</th>
                                <th class="text-end">Amount (M)</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentInstitutionImprests as $imp)
                                <tr>
                                    <td>
                                        <div class="fw-bold font-monospace text-dark">{{ $imp->reference_no }}</div>
                                        <small class="text-muted">{{ $imp->created_at?->format('d M Y') }}</small>
                                    </td>
                                    <td>
                                        @if($imp->request_type)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ ucfirst(str_replace('_', ' ', $imp->request_type)) }}</span>
                                            <div class="text-muted small">{{ $imp->items->count() }} item(s)</div>
                                        @else
                                            <span class="font-monospace text-dark">{{ $imp->vote?->formatted_code ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold font-monospace text-dark" title="LKR {{ number_format($imp->requested_amount, 2) }}">
                                        {{ $fmtM($imp->requested_amount) }}
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $stBadge = match($imp->status) {
                                                'issued'    => 'bg-success-subtle text-success border-success-subtle',
                                                'verified'  => 'bg-info-subtle text-info border-info-subtle',
                                                'certified' => 'bg-primary-subtle text-primary border-primary-subtle',
                                                'rejected'  => 'bg-danger-subtle text-danger border-danger-subtle',
                                                default     => 'bg-warning-subtle text-dark border-warning-subtle',
                                            };
                                        @endphp
                                        <span class="badge {{ $stBadge }} border">{{ ucfirst($imp->status) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('imprests.show', $imp) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.74rem;">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                        No imprest requests submitted yet for FY {{ $selectedYear ? $selectedYear->year : '2026' }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-diagram-3 text-warning me-1"></i> Recent Allocation Distributions
                    </h6>
                    @if(Auth::user()->canAccessMenu('view-allocation-distributions'))
                        <a href="{{ route('allocation-distributions.index') }}" class="text-primary text-decoration-none" style="font-size: 0.75rem;">
                            View all <i class="bi bi-chevron-right"></i>
                        </a>
                    @endif
                </div>
                <div class="d-flex flex-column gap-2">
                    @forelse($recentDistributions as $item)
                        <div class="p-2 rounded border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="fw-bold text-dark font-monospace" style="font-size: 0.78rem;">{{ $item->reference_no }}</span>
                                <span class="badge {{ $item->status === 'approved' ? 'badge-approved' : 'badge-pending' }} px-2 py-1">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">
                                {{ $item->vote ? $item->vote->formatted_code . ' — ' . $item->vote->description : ($item->description ?: 'Provincial Allocation Distribution') }}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="font-size: 0.75rem;">
                                <span class="text-muted"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($item->distributed_at)->format('d M Y') }}</span>
                                <span class="fw-bold text-success font-monospace" title="LKR {{ number_format($item->amount, 2) }}">{{ $fmtM($item->amount) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-diagram-3 fs-3 d-block mb-1"></i>
                            No recent allocation distributions recorded.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @elseif(!empty($isTreasuryUserOnly))
    <!-- Treasury User Section 2: Actionable Verification Queue & TOD Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="gov-card p-3 border-start border-4 border-warning h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">AWAITING TREASURY CHECK</div>
                <h3 class="fw-bold text-dark mb-1 mt-1">{{ $treasuryOpsStats['awaiting_check'] ?? 0 }}</h3>
                <a href="{{ route('imprests.index', ['status' => 'certified']) }}" class="text-warning-emphasis text-decoration-none small fw-semibold">
                    Verify availability <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="gov-card p-3 border-start border-4 border-primary h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">READY FOR ADMIN ISSUE</div>
                <h3 class="fw-bold text-primary mb-1 mt-1">{{ $treasuryOpsStats['ready_for_issue'] ?? 0 }}</h3>
                <a href="{{ route('imprests.index', ['status' => 'verified']) }}" class="text-primary text-decoration-none small fw-semibold">
                    View verified <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="gov-card p-3 border-start border-4 border-success h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">ISSUED IMPRESTS</div>
                <h3 class="fw-bold text-success mb-1 mt-1">{{ $treasuryOpsStats['issued_count'] ?? 0 }}</h3>
                <a href="{{ route('imprests.index', ['status' => 'issued']) }}" class="text-success text-decoration-none small fw-semibold">
                    View issued <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="gov-card p-3 border-start border-4 border-info h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">RECEIVED FROM TOD</div>
                <h4 class="fw-bold text-info font-monospace mb-1 mt-1">{{ $fmtM($treasuryOpsStats['total_tod_in'] ?? 0) }}</h4>
                <a href="{{ route('tod-imprests.index') }}" class="text-info text-decoration-none small fw-semibold">
                    TOD Receipts <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Treasury User Section 3: Pending Imprest Verification Queue & Recent TOD Receipts -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-clipboard2-check text-primary me-1"></i> Imprest Verification Queue
                        </h6>
                        <small class="text-muted">Certified requests awaiting availability check &amp; verified requests</small>
                    </div>
                    <a href="{{ route('imprests.index') }}" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.75rem;">
                        All Imprests <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                        <thead class="table-light text-muted text-uppercase" style="font-size: 0.7rem;">
                            <tr>
                                <th>Reference</th>
                                <th>Institution</th>
                                <th class="text-end">Amount (M)</th>
                                <th class="text-center">Stage</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($treasuryImprestQueue as $qImp)
                                <tr>
                                    <td>
                                        <div class="fw-bold font-monospace text-dark">{{ $qImp->reference_no }}</div>
                                        <small class="text-muted">{{ $qImp->month_name }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 190px;">
                                            {{ $qImp->institution->name ?? '-' }}
                                        </div>
                                        <small class="text-muted font-monospace">Head {{ $qImp->institution->head_no ?? '-' }}</small>
                                    </td>
                                    <td class="text-end fw-bold font-monospace text-dark" title="LKR {{ number_format($qImp->requested_amount, 2) }}">
                                        {{ $fmtM($qImp->requested_amount) }}
                                    </td>
                                    <td class="text-center">
                                        @if($qImp->status === 'certified')
                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle">Awaiting Check</span>
                                        @else
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Verified</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('imprests.show', $qImp) }}" class="btn btn-sm {{ $qImp->status === 'certified' ? 'btn-primary' : 'btn-outline-secondary' }} py-0 px-2" style="font-size: 0.74rem;">
                                            {{ $qImp->status === 'certified' ? 'Verify' : 'View' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-check2-circle fs-3 d-block mb-1 text-success"></i>
                                        No imprest requests currently pending Treasury verification.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="gov-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-bank2 text-info me-1"></i> Recent TOD Imprest Receipts
                        </h6>
                        <small class="text-muted">Latest funds received from General Treasury (TOD)</small>
                    </div>
                    <a href="{{ route('tod-imprests.index') }}" class="text-primary text-decoration-none" style="font-size: 0.75rem;">
                        View all <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
                <div class="d-flex flex-column gap-2">
                    @forelse($recentTodReceipts as $rec)
                        <div class="p-2 rounded border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <span class="fw-bold text-dark font-monospace" style="font-size: 0.78rem;">
                                    {{ $rec->receipt_number ?: ($rec->imprestRequest->reference_no ?? 'TOD Receipt') }}
                                </span>
                                <span class="fw-bold text-success font-monospace" style="font-size: 0.8rem;" title="LKR {{ number_format($rec->received_amount, 2) }}">
                                    {{ $fmtM($rec->received_amount) }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.74rem;">
                                <span><i class="bi bi-calendar-event me-1"></i>{{ $rec->received_at ? \Carbon\Carbon::parse($rec->received_at)->format('d M Y') : '-' }}</span>
                                <span>{{ $rec->items->count() > 0 ? $rec->items->count() . ' type(s)' : 'TOD Remittance' }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-bank fs-3 d-block mb-1 opacity-50"></i>
                            No TOD imprest receipts recorded yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @else
    <!-- Section 2: Visual Charts & Analytics Row (Central Treasury Only) -->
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
                        <strong class="text-dark font-monospace" title="LKR {{ number_format($supplementaryBreakdown['treasury'], 2) }}">{{ $fmtM($supplementaryBreakdown['treasury']) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center" style="font-size: 0.8rem;">
                        <span class="text-muted"><i class="bi bi-circle-fill text-info me-1" style="font-size: 0.6rem;"></i> Line Ministries:</span>
                        <strong class="text-dark font-monospace" title="LKR {{ number_format($supplementaryBreakdown['ministries'], 2) }}">{{ $fmtM($supplementaryBreakdown['ministries']) }}</strong>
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
                                <th class="text-end">Approved Total (LKR M)</th>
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
                                    <td class="text-end fw-bold text-dark font-monospace" title="LKR {{ number_format($mSummary['total_amount'], 2) }}">
                                        {{ $fmtM($mSummary['total_amount']) }}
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
                                <th class="text-end">Approved Allocation (LKR M)</th>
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
                                    <td class="text-end fw-bold font-monospace {{ $inst['approved_allocation'] > 0 ? 'text-primary' : 'text-muted' }}" title="LKR {{ number_format($inst['approved_allocation'], 2) }}">
                                        {{ $fmtM($inst['approved_allocation']) }}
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
                                <span class="fw-bold text-primary font-monospace" title="LKR {{ number_format($item->amount, 2) }}">{{ $fmtM($item->amount) }}</span>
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
                                <span class="fw-bold text-info font-monospace" title="LKR {{ number_format($item->amount, 2) }}">{{ $fmtM($item->amount) }}</span>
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
                                <span class="fw-bold text-warning text-dark font-monospace" title="LKR {{ number_format($item->amount, 2) }}">{{ $fmtM($item->amount) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-3">No recent distributions recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 0. Institutional Budget Composition Doughnut Chart (Recurrent vs Capital)
        const instMixCtx = document.getElementById('institutionMixChart');
        if (instMixCtx) {
            new Chart(instMixCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Recurrent Allocation', 'Capital Allocation'],
                    datasets: [{
                        data: [{{ round($recurrentAllocation, 2) }}, {{ round($capitalAllocation, 2) }}],
                        backgroundColor: ['#0284c7', '#f59e0b'],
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
                                    const millions = (Number(context.raw) / 1000000).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                    return context.label + ': LKR ' + millions + ' M';
                                }
                            }
                        }
                    },
                    cutout: '66%'
                }
            });
        }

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
                                    const millions = (Number(context.raw) / 1000000).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                    return context.label + ': LKR ' + millions + ' M';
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
                                    const millions = (Number(context.raw) / 1000000).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                    return context.label + ': LKR ' + millions + ' M';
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
                                    const millions = (Number(context.raw) / 1000000).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                    return 'Approved: LKR ' + millions + ' M';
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

