@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 text-muted small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Budget Votes (FY {{ $selectedYear }})</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="bi bi-journal-bookmark me-2 text-primary"></i>{{ $selectedYear }} Provincial Budget &amp; Vote Allocations
            </h3>
            <p class="text-muted small mb-0">Official 7-Segment Accounting Structure: <span class="font-monospace fw-bold text-dark">HEAD - PROGRAMME - PROJECT - SUB_PROJECT - OBJECT - SUB_OBJECT / FUNDING</span></p>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0 align-items-center">
            @if((Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser()) && $selectedYear != $activeYear)
                <form action="{{ route('financial-years.activate', $selectedYear) }}" method="POST" class="d-inline" onsubmit="return confirm('Do you want to set Financial Year {{ $selectedYear }} as the ACTIVE financial year across the system?');">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning" title="Set this year as Active">
                        <i class="bi bi-star-fill me-1"></i>Make FY {{ $selectedYear }} Active
                    </button>
                </form>
            @endif
            @if(Auth::user()->isSuperAdmin())
                <a href="{{ route('budget-classifications.index') }}" class="btn btn-outline-primary">
                    <i class="bi bi-diagram-3 me-1"></i>Budget Classifications
                </a>
            @endif
            @if(Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser())
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createVoteModal">
                    <i class="bi bi-plus-circle me-1"></i>New Budget Vote
                </button>
                <a href="{{ route('budget-votes.import', ['year' => $selectedYear]) }}" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>Import Excel Budget
                </a>
            @endif
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif


    <!-- Institution Scope Notice for Institutional Users -->
    @if($isInstitutionUser && Auth::user()->institution)
        <div class="alert alert-info border-info-subtle d-flex align-items-center mb-4 py-2">
            <i class="bi bi-shield-lock-fill text-primary fs-4 me-3"></i>
            <div>
                <strong>Institution Access Scoped:</strong> You are viewing budget votes strictly assigned to 
                <span class="badge bg-primary text-white ms-1">Head {{ Auth::user()->institution->head_no }} - {{ Auth::user()->institution->name }}</span>.
            </div>
        </div>
    @endif


    @if($totalBudget == 0)
        <div class="alert alert-warning border-warning-subtle d-flex flex-wrap align-items-center mb-4 py-3">
            <i class="bi bi-info-circle-fill text-warning fs-3 me-3"></i>
            <div class="flex-grow-1">
                <div class="fw-bold">No Budget Allocations Found for Financial Year {{ $selectedYear }}</div>
                <div class="small text-muted">The budget for FY {{ $selectedYear }} has not been imported yet. You can import it anytime using the Excel Import tool.</div>
            </div>
            @if(Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser())
                <a href="{{ route('budget-votes.import', ['year' => $selectedYear]) }}" class="btn btn-warning btn-sm ms-auto mt-2 mt-md-0 fw-semibold">
                    <i class="bi bi-cloud-arrow-up-fill me-1"></i>Import FY {{ $selectedYear }} Budget
                </a>
            @endif
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary me-3 flex-shrink-0">
                            <i class="bi bi-list-check fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block">Filtered Votes</span>
                            <h5 class="mb-0 fw-bold text-dark">{{ number_format($totalVotes) }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-success-subtle text-success me-3 flex-shrink-0">
                            <i class="bi bi-cash-stack fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block">Total Allocation</span>
                            <h5 class="mb-0 fw-bold text-success text-nowrap">Rs. {{ number_format($totalBudget, 2) }}</h5>
                            @if(isset($totalSupplementary) && ($totalSupplementary > 0 || $totalVirement > 0))
                                <div class="small mt-1 text-nowrap" style="font-size: 0.72rem;">
                                    @if($totalSupplementary > 0)
                                        <span class="text-success fw-bold">+{{ number_format($totalSupplementary, 0) }} Supp</span>
                                    @endif
                                    @if($totalSupplementary > 0 && $totalVirement > 0) | @endif
                                    @if($totalVirement > 0)
                                        <span class="text-danger fw-bold">-{{ number_format($totalVirement, 0) }} Surr</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-info-subtle text-info me-3 flex-shrink-0">
                            <i class="bi bi-arrow-repeat fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block">Recurrent Budget</span>
                            <h5 class="mb-0 fw-bold text-info text-nowrap">Rs. {{ number_format($recurrentBudget, 2) }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning me-3 flex-shrink-0">
                            <i class="bi bi-buildings fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-muted small text-uppercase fw-semibold d-block">Capital Budget</span>
                            <h5 class="mb-0 fw-bold text-warning-emphasis text-nowrap">Rs. {{ number_format($capitalBudget, 2) }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3">
            <form id="filterForm" method="GET" action="{{ route('budget-votes.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="per_page" id="filter_per_page" value="{{ $perPage }}">
                
                <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label small text-muted mb-1 fw-bold">
                        <i class="bi bi-calendar3 me-1 text-primary"></i>Financial Year
                    </label>
                    <select name="year" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>
                                FY {{ $yr }} {{ $yr == $activeYear ? '(Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if(!$isInstitutionUser)
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small text-muted mb-1 fw-bold">
                            <i class="bi bi-building me-1 text-secondary"></i>Institution / Head
                        </label>
                        <select name="institution_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All 32 Institutions</option>
                            @foreach($institutions as $inst)
                                <option value="{{ $inst->id }}" {{ request('institution_id') == $inst->id ? 'selected' : '' }}>
                                    Head {{ $inst->head_no }} - {{ Str::limit($inst->name, 28) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label small text-muted mb-1 fw-bold">
                        <i class="bi bi-diagram-3 me-1 text-secondary"></i>Sub-Project
                    </label>
                    <select name="sub_project" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Sub-Projects</option>
                        @foreach($subProjects as $sp)
                            <option value="{{ $sp->code }}" {{ request('sub_project') == $sp->code ? 'selected' : '' }}>
                                {{ sprintf('%03d', (int)$sp->code) }} - {{ Str::limit($sp->name, 20) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label small text-muted mb-1 fw-bold">
                        <i class="bi bi-tags me-1 text-secondary"></i>Object Code
                    </label>
                    <select name="object_code" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Objects ({{ count($distinctObjects) }})</option>
                        @foreach($distinctObjects as $obj)
                            <option value="{{ $obj->object_code }}" {{ request('object_code') == $obj->object_code ? 'selected' : '' }}>
                                {{ $obj->object_code }} - {{ Str::limit($obj->description, 18) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small text-muted mb-1 fw-bold">
                        <i class="bi bi-search me-1 text-secondary"></i>Search Vote / Name
                    </label>
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Vote code, object, keyword..." value="{{ request('search') }}">
                        <button class="btn btn-primary" type="submit" title="Search"><i class="bi bi-search"></i></button>
                        <a href="{{ route('budget-votes.index', ['year' => $selectedYear]) }}" class="btn btn-outline-secondary" title="Reset Filters">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($totalBudget > 0)
    <!-- Votes Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4" style="width: 250px;">7-Segment Vote Code</th>
                        <th style="min-width: 220px;">Institution / Head</th>
                        <th style="min-width: 180px;">Sub-Project</th>
                        <th style="min-width: 200px;">Object &amp; Description</th>
                        <th class="text-end" style="width: 180px;">Budget (FY {{ $selectedYear }})</th>
                        <th class="text-center" style="width: 80px;">Type</th>
                        <th class="text-center" style="width: 100px;">Quarters</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($votes as $vote)
                        @php
                            $alloc = $vote->budgetAllocations->first();
                            $initialAmount = $alloc ? (float)$alloc->amount : ($selectedYear == 2026 ? (float)$vote->initial_budget_2026 : 0.0);
                            $suppAmount = (float)$vote->supplementaryAllocations->sum('amount');
                            $virAmount = (float)$vote->virements->sum('amount');
                            $netAmount = $initialAmount + $suppAmount - $virAmount;
                            $isCapital = (int)$vote->object_code >= 2000;
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="font-monospace fw-bold fs-6 text-dark bg-light px-2 py-1 rounded border d-inline-block">
                                    {{ $vote->formatted_code }}
                                </div>
                            </td>
                            <td>
                                @if($vote->institution)
                                    <span class="badge bg-secondary-subtle text-secondary border me-1">
                                        Head {{ $vote->head_no }}
                                    </span>
                                    <span class="fw-semibold text-dark">{{ $vote->institution->name }}</span>
                                @else
                                    <span class="badge bg-warning-subtle text-dark border">
                                        Head {{ $vote->head_no }} (Unassigned)
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($vote->subProject)
                                    <span class="badge bg-info-subtle text-info border border-info-subtle me-1">
                                        {{ sprintf('%03d', (int)$vote->sub_project) }}
                                    </span>
                                    <span class="text-secondary small">{{ $vote->subProject->name }}</span>
                                @else
                                    <span class="text-muted small">Sub-Proj {{ $vote->sub_project }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="badge {{ $isCapital ? 'bg-warning-subtle text-warning-emphasis' : 'bg-primary-subtle text-primary' }} border me-2 font-monospace">
                                        {{ $vote->object_code }}
                                    </span>
                                    <span class="fw-bold text-dark small">{{ $vote->description }}</span>
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="fw-bold fs-6 {{ $isCapital ? 'text-warning-emphasis' : 'text-success' }}">
                                    Rs. {{ number_format($netAmount, 2) }}
                                </div>
                                @if($suppAmount > 0 || $virAmount > 0)
                                    <div class="small mt-1">
                                        @if($suppAmount > 0)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle py-0" title="Supplementary Allocation from Treasury">+{{ number_format($suppAmount, 0) }}</span>
                                        @endif
                                        @if($virAmount > 0)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-0" title="Returned / Surrendered to Treasury">-{{ number_format($virAmount, 0) }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border">
                                    {{ $vote->vote_type ?: 'V' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#quarterModal{{ $vote->id }}"
                                            title="View Quarterly Breakdown & Budget Details">
                                        <i class="bi bi-clock-history me-1"></i>Q1-Q4
                                    </button>
                                    @if(Auth::user()->isSuperAdmin())
                                        <form action="{{ route('budget-votes.destroy', $vote) }}"
                                              method="POST"
                                              class="d-inline"
                                              onsubmit="return confirm('Delete Vote {{ $vote->formatted_code }} ({{ addslashes($vote->description) }})?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete Vote (Super Admin Only)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        <!-- Quarterly Breakdown & Budget Overview Modal -->
                        <div class="modal fade" id="quarterModal{{ $vote->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <div class="modal-header bg-light">
                                        <h6 class="modal-title fw-bold">
                                            <i class="bi bi-pie-chart-fill me-2 text-primary"></i>Quarterly Allocation Breakdown
                                        </h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="mb-3">
                                            <div class="small text-muted">Vote Code:</div>
                                            <div class="font-monospace fw-bold fs-6">{{ $vote->formatted_code }}</div>
                                            <div class="small text-secondary">{{ $vote->description }}</div>
                                        </div>

                                        @if(Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser())
                                            <!-- Top Action Buttons in Modal -->
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <button type="button" class="btn btn-sm btn-outline-success w-100 fw-semibold py-2" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#supplementaryModal{{ $vote->id }}">
                                                        <i class="bi bi-plus-circle me-1"></i>+ Supplementary (Treasury)
                                                    </button>
                                                </div>
                                                <div class="col-6">
                                                    <button type="button" class="btn btn-sm btn-outline-danger w-100 fw-semibold py-2" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#virementModal{{ $vote->id }}">
                                                        <i class="bi bi-dash-circle me-1"></i>- Virement / Surrender
                                                    </button>
                                                </div>
                                            </div>
                                        @endif

                                        <div class="list-group mb-3">
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Quarter 1 (Jan - Mar)</span>
                                                <span class="fw-bold">Rs. {{ number_format($vote->budget_q1, 2) }}</span>
                                            </div>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Quarter 2 (Apr - Jun)</span>
                                                <span class="fw-bold">Rs. {{ number_format($vote->budget_q2, 2) }}</span>
                                            </div>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Quarter 3 (Jul - Sep)</span>
                                                <span class="fw-bold">Rs. {{ number_format($vote->budget_q3, 2) }}</span>
                                            </div>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <span>Quarter 4 (Oct - Dec)</span>
                                                <span class="fw-bold">Rs. {{ number_format($vote->budget_q4, 2) }}</span>
                                            </div>
                                        </div>

                                        <!-- Budget Ledger Overview -->
                                        <div class="border rounded p-3 bg-light">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="text-muted small">Initial Annual Estimate:</span>
                                                <span class="fw-semibold">Rs. {{ number_format($initialAmount, 2) }}</span>
                                            </div>
                                            @if($suppAmount > 0)
                                                <div class="d-flex justify-content-between align-items-center mb-1 text-success">
                                                    <span class="small fw-semibold"><i class="bi bi-plus-circle me-1"></i>Supplementary (Treasury):</span>
                                                    <span class="fw-bold">+ Rs. {{ number_format($suppAmount, 2) }}</span>
                                                </div>
                                            @endif
                                            @if($virAmount > 0)
                                                <div class="d-flex justify-content-between align-items-center mb-1 text-danger">
                                                    <span class="small fw-semibold"><i class="bi bi-dash-circle me-1"></i>Virement / Surrender:</span>
                                                    <span class="fw-bold">- Rs. {{ number_format($virAmount, 2) }}</span>
                                                </div>
                                            @endif
                                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                                <strong class="text-dark">Revised Total Budget (FY {{ $selectedYear }}):</strong>
                                                <strong class="text-primary fs-6">Rs. {{ number_format($netAmount, 2) }}</strong>
                                            </div>
                                        </div>

                                        @if($vote->supplementaryAllocations->isNotEmpty() || $vote->virements->isNotEmpty())
                                            <div class="mt-3">
                                                <div class="small fw-bold text-muted mb-1 text-uppercase">Recorded Adjustments / History:</div>
                                                <div class="list-group list-group-flush border rounded small" style="max-height: 150px; overflow-y: auto;">
                                                    @foreach($vote->supplementaryAllocations as $sa)
                                                        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                                            <div>
                                                                <span class="badge bg-success-subtle text-success me-1">+ Supp</span>
                                                                <span class="font-monospace fw-semibold text-dark">{{ $sa->reference_no }}</span>
                                                                <span class="text-muted small ms-1">({{ $sa->received_at }})</span>
                                                            </div>
                                                            <span class="fw-bold text-success">+ Rs. {{ number_format($sa->amount, 2) }}</span>
                                                        </div>
                                                    @endforeach
                                                    @foreach($vote->virements as $vm)
                                                        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                                            <div>
                                                                <span class="badge bg-danger-subtle text-danger me-1">- Virement</span>
                                                                <span class="font-monospace fw-semibold text-dark">{{ $vm->reference_no }}</span>
                                                                <span class="text-muted small ms-1">({{ $vm->transacted_at ? \Carbon\Carbon::parse($vm->transacted_at)->format('Y-m-d') : '' }})</span>
                                                            </div>
                                                            <span class="fw-bold text-danger">- Rs. {{ number_format($vm->amount, 2) }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="modal-footer bg-light">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if(Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser())
                        <!-- Supplementary Allocation Modal -->
                        <div class="modal fade" id="supplementaryModal{{ $vote->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <form action="{{ route('budget-votes.supplementary.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="vote_id" value="{{ $vote->id }}">
                                        <input type="hidden" name="financial_year" value="{{ $selectedYear }}">
                                        <div class="modal-header bg-success text-white py-2">
                                            <h6 class="modal-title fw-bold">
                                                <i class="bi bi-plus-circle-fill me-2"></i>Add Supplementary Allocation (Treasury Fund)
                                            </h6>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="alert alert-light border small py-2 mb-3">
                                                <div><strong>Vote:</strong> <span class="font-monospace text-primary">{{ $vote->formatted_code }}</span></div>
                                                <div><strong>Description:</strong> {{ $vote->description }}</div>
                                                <div class="mt-1"><strong>Current Net Budget:</strong> <span class="fw-bold text-success">Rs. {{ number_format($netAmount, 2) }}</span></div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-dark">Supplementary Amount (Rs.) <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text fw-bold">Rs.</span>
                                                    <input type="number" step="0.01" min="1" name="amount" class="form-control fw-bold text-success" required placeholder="e.g. 500000.00">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-dark">Treasury Approval / Ref No. <span class="text-danger">*</span></label>
                                                <input type="text" name="reference_no" class="form-control" required placeholder="e.g. NP/TRS/SUPP/{{ $selectedYear }}/01">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-dark">Received / Sanction Date</label>
                                                <input type="date" name="received_at" class="form-control" value="{{ date('Y-m-d') }}">
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold text-dark">Purpose / Justification</label>
                                                <textarea name="remarks" class="form-control" rows="2" placeholder="e.g. Additional allocation received from Treasury for urgent requirements..."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-plus-circle me-1"></i>Credit Supplementary Fund (+)
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Virement / Surrender to Treasury Modal -->
                        <div class="modal fade" id="virementModal{{ $vote->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <form action="{{ route('budget-votes.virement.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="vote_id" value="{{ $vote->id }}">
                                        <input type="hidden" name="financial_year" value="{{ $selectedYear }}">
                                        <div class="modal-header bg-danger text-white py-2">
                                            <h6 class="modal-title fw-bold">
                                                <i class="bi bi-dash-circle-fill me-2"></i>Surrender to Treasury / Virement (-)
                                            </h6>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="alert alert-light border small py-2 mb-3">
                                                <div><strong>Vote:</strong> <span class="font-monospace text-primary">{{ $vote->formatted_code }}</span></div>
                                                <div><strong>Description:</strong> {{ $vote->description }}</div>
                                                <div class="mt-1"><strong>Current Net Budget:</strong> <span class="fw-bold text-dark">Rs. {{ number_format($netAmount, 2) }}</span></div>
                                                <div class="text-danger small mt-1"><i class="bi bi-arrow-down-circle me-1"></i>Returns excess / unutilized savings back to Provincial Treasury.</div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-dark">Surrender / Deduct Amount (Rs.) <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text fw-bold">Rs.</span>
                                                    <input type="number" step="0.01" min="1" max="{{ $netAmount }}" name="amount" class="form-control fw-bold text-danger" required placeholder="e.g. 200000.00">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-dark">Surrender Authority / Minute Ref No. <span class="text-danger">*</span></label>
                                                <input type="text" name="reference_no" class="form-control" required placeholder="e.g. NP/TRS/SURR/{{ $selectedYear }}/01">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold text-dark">Surrender Date</label>
                                                <input type="date" name="transacted_at" class="form-control" value="{{ date('Y-m-d') }}">
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-bold text-dark">Reason for Surrender / Excess</label>
                                                <textarea name="reason" class="form-control" rows="2" placeholder="e.g. Anticipated savings surrendered to Treasury as per circular..."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="bi bi-dash-circle me-1"></i>Debit &amp; Return to Treasury (-)
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No matching budget votes found for the selected criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white border-top py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">
                Showing {{ $votes->firstItem() ?? 0 }} to {{ $votes->lastItem() ?? 0 }} of {{ $votes->total() }} votes
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small fw-semibold text-nowrap">Per Page:</span>
                    <select class="form-select form-select-sm w-auto" onchange="document.getElementById('filter_per_page').value = this.value; document.getElementById('filterForm').submit();">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                    </select>
                </div>
                @if($votes->hasPages())
                    <div>
                        {{ $votes->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    @if(Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser())
    <!-- Create New Budget Vote Modal -->
    <div class="modal fade" id="createVoteModal" tabindex="-1" aria-labelledby="createVoteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="{{ route('budget-votes.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="financial_year" value="{{ $selectedYear }}">
                    
                    <div class="modal-header bg-primary text-white py-3">
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="createVoteModalLabel">
                                <i class="bi bi-plus-circle-fill me-2"></i>Create New 7-Segment Budget Vote
                            </h5>
                            <div class="small opacity-75">Define vote structure and assign it directly to an Institution / Head.</div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4">
                        <!-- Institution / Head Assignment -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">
                                <i class="bi bi-building me-1 text-primary"></i>Assign to Institution / Head <span class="text-danger">*</span>
                            </label>
                            <select name="institution_id" id="new_vote_institution_id" class="form-select" required onchange="updateVoteCodePreview()">
                                <option value="">-- Select Institution / Head --</option>
                                @foreach($institutions as $inst)
                                    <option value="{{ $inst->id }}" data-head="{{ $inst->head_no }}" {{ request('institution_id') == $inst->id ? 'selected' : '' }}>
                                        Head {{ $inst->head_no }} - {{ $inst->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 7-Segment Code Live Preview -->
                        <div class="card bg-light border-primary-subtle mb-4">
                            <div class="card-body py-2 px-3 text-center">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small text-muted text-uppercase fw-semibold">Live 7-Segment Code Preview:</span>
                                    <span id="new_vote_type_badge" class="badge bg-secondary">Recurrent / Capital</span>
                                </div>
                                <div class="font-monospace fw-bold fs-4 text-primary" id="new_vote_code_preview">
                                    ___-__-__-___-____-___/11
                                </div>
                                <div class="small text-muted font-monospace" style="font-size: 0.72rem;">
                                    HEAD - PROGRAMME - PROJECT - SUB_PROJECT - OBJECT - SUB_OBJECT / FUNDING
                                </div>
                            </div>
                        </div>

                        <!-- 7-Segment Classification Grid -->
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-bold text-dark">Programme (2 Digits) <span class="text-danger">*</span></label>
                                <select name="programme" id="new_vote_programme" class="form-select form-select-sm" required onchange="updateVoteCodePreview()">
                                    <option value="">-- Select Programme --</option>
                                    @foreach($programmes as $prog)
                                        <option value="{{ $prog->code }}">{{ sprintf('%02d', (int)$prog->code) }} - {{ Str::limit($prog->name, 22) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-bold text-dark">Project (2 Digits) <span class="text-danger">*</span></label>
                                <select name="project" id="new_vote_project" class="form-select form-select-sm" required onchange="updateVoteCodePreview()">
                                    <option value="">-- Select Project --</option>
                                    @foreach($projects as $proj)
                                        <option value="{{ $proj->code }}">{{ sprintf('%02d', (int)$proj->code) }} - {{ Str::limit($proj->name, 22) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-bold text-dark">Sub-Project (3 Digits) <span class="text-danger">*</span></label>
                                <select name="sub_project" id="new_vote_sub_project" class="form-select form-select-sm" required onchange="updateVoteCodePreview()">
                                    <option value="">-- Select Sub-Project --</option>
                                    @foreach($subProjects as $sp)
                                        <option value="{{ $sp->code }}">{{ sprintf('%03d', (int)$sp->code) }} - {{ Str::limit($sp->name, 20) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-bold text-dark">Object Code (4 Digits) <span class="text-danger">*</span></label>
                                <input type="text" name="object_code" id="new_vote_object_code" class="form-control form-control-sm font-monospace" placeholder="e.g. 1001" maxlength="6" required oninput="updateVoteCodePreview()">
                                <div class="form-text small" style="font-size: 0.72rem;">&lt;2000: Recurrent, &ge;2000: Capital</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-bold text-dark">Sub-Object (3 Digits)</label>
                                <input type="text" name="sub_object" id="new_vote_sub_object" class="form-control form-control-sm font-monospace" value="000" maxlength="4" oninput="updateVoteCodePreview()">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-bold text-dark">Funding Source (2 Digits)</label>
                                <input type="text" name="funding" id="new_vote_funding" class="form-control form-control-sm font-monospace" value="11" maxlength="4" oninput="updateVoteCodePreview()">
                            </div>
                        </div>

                        <!-- Vote Description -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Vote Title / Object Description <span class="text-danger">*</span></label>
                            <input type="text" name="description" class="form-control" placeholder="e.g. Salaries And Wages, Travelling Expenses..." required>
                        </div>

                        <!-- Budget Allocation for Financial Year -->
                        <div class="border rounded p-3 bg-light mt-3">
                            <label class="form-label small fw-bold text-dark mb-1">
                                <i class="bi bi-cash-stack me-1 text-success"></i>Initial Budget Allocation for FY {{ $selectedYear }} (Optional)
                            </label>
                            <div class="input-group mb-3">
                                <span class="input-group-text fw-bold">Rs.</span>
                                <input type="number" step="0.01" min="0" name="initial_amount" id="new_vote_initial_amount" class="form-control fw-bold text-success" placeholder="0.00">
                            </div>

                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <label class="form-label small text-muted mb-0" style="font-size: 0.72rem;">Q1 (Jan - Mar)</label>
                                    <input type="number" step="0.01" min="0" name="budget_q1" id="new_vote_q1" class="form-control form-control-sm" placeholder="0.00" value="0.00">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small text-muted mb-0" style="font-size: 0.72rem;">Q2 (Apr - Jun)</label>
                                    <input type="number" step="0.01" min="0" name="budget_q2" id="new_vote_q2" class="form-control form-control-sm" placeholder="0.00" value="0.00">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small text-muted mb-0" style="font-size: 0.72rem;">Q3 (Jul - Sep)</label>
                                    <input type="number" step="0.01" min="0" name="budget_q3" id="new_vote_q3" class="form-control form-control-sm" placeholder="0.00" value="0.00">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small text-muted mb-0" style="font-size: 0.72rem;">Q4 (Oct - Dec)</label>
                                    <input type="number" step="0.01" min="0" name="budget_q4" id="new_vote_q4" class="form-control form-control-sm" placeholder="0.00" value="0.00">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-check-circle me-1"></i>Create &amp; Assign to Head
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function updateVoteCodePreview() {
            const instSelect = document.getElementById('new_vote_institution_id');
            const selectedOption = (instSelect && instSelect.selectedIndex >= 0) ? instSelect.options[instSelect.selectedIndex] : null;
            const headNo = (selectedOption && selectedOption.getAttribute('data-head')) ? selectedOption.getAttribute('data-head') : '___';
            
            const progVal = document.getElementById('new_vote_programme').value || '__';
            const projVal = document.getElementById('new_vote_project').value || '__';
            const subProjVal = document.getElementById('new_vote_sub_project').value || '___';
            const objCodeVal = document.getElementById('new_vote_object_code').value || '____';
            const subObjVal = document.getElementById('new_vote_sub_object').value || '000';
            const fundingVal = document.getElementById('new_vote_funding').value || '11';

            const paddedHead = (headNo !== '___') ? headNo.toString().padStart(3, '0') : '___';
            const paddedProg = (progVal !== '__') ? progVal.toString().padStart(2, '0') : '__';
            const paddedProj = (projVal !== '__') ? projVal.toString().padStart(2, '0') : '__';
            const paddedSubProj = (subProjVal !== '___') ? subProjVal.toString().padStart(3, '0') : '___';
            const paddedSubObj = subObjVal.toString().padStart(3, '0');

            const preview = `${paddedHead}-${paddedProg}-${paddedProj}-${paddedSubProj}-${objCodeVal}-${paddedSubObj}/${fundingVal}`;
            document.getElementById('new_vote_code_preview').innerText = preview;
            
            const objNum = parseInt(objCodeVal, 10);
            const typeBadge = document.getElementById('new_vote_type_badge');
            if (typeBadge) {
                if (!isNaN(objNum)) {
                    if (objNum < 2000) {
                        typeBadge.className = 'badge bg-primary';
                        typeBadge.innerText = 'Recurrent (V)';
                    } else {
                        typeBadge.className = 'badge bg-warning text-dark';
                        typeBadge.innerText = 'Capital (V)';
                    }
                } else {
                    typeBadge.className = 'badge bg-secondary';
                    typeBadge.innerText = 'Recurrent / Capital';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('new_vote_institution_id')) {
                updateVoteCodePreview();
            }
        });
    </script>
    @endif
</div>
@endsection
