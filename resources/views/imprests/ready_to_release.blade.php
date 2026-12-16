@extends('layouts.app')

@section('title', 'Ready to Release Imprests - Northern Provincial Treasury')

@section('content')
@php
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
    $canSubmitRelease = $user->canVerifyImprest();
    $canApproveRelease = $user->isTreasuryAdmin();
    $oldSelected = array_map('intval', (array) old('selected_ids', []));
    $todayDate = date('Y-m-d');
@endphp

<style>
    .release-inst-card {
        border: 1px solid #dbe4ee;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 1px 4px rgba(14, 41, 66, 0.05);
    }
    .release-inst-header {
        background: linear-gradient(90deg, #f1f5f9 0%, #f8fafc 100%);
        border-bottom: 1px solid #cbd5e1;
        border-left: 4px solid #0e2942;
        padding: 0.65rem 1rem;
    }
    .release-table th {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475569;
        background: #fafcff;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .release-table td {
        vertical-align: middle;
        font-size: 0.82rem;
    }
    .release-row.is-selected {
        background-color: #f0f9ff !important;
    }
    .cheque-input:disabled {
        background-color: #f1f5f9;
        color: #94a3b8;
        cursor: not-allowed;
    }
    .release-sticky-bar {
        position: sticky;
        bottom: 12px;
        z-index: 100;
        background: #0e2942;
        color: #ffffff;
        border-radius: 10px;
        border: 1px solid #1e3a5f;
        box-shadow: 0 10px 28px rgba(7, 23, 38, 0.28);
    }
</style>

<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('imprests.index') }}" class="text-decoration-none">Imprest Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Ready to Release</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-send-check text-primary me-2"></i>Ready to Release Imprest List &amp; Release Approvals
            </h4>
            <span class="text-muted" style="font-size: 0.84rem;">
                Organized by Institution order and Imprest Request Type &bull;
                @if($canSubmitRelease)
                    Select institutions, enter Cheque Number &amp; Date, and submit for Treasury Admin release approval.
                @elseif($canApproveRelease)
                    Review submitted cheque details and approve releases to credit each institution's Received Imprests.
                @else
                    Central Treasury release pipeline overview.
                @endif
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Institution Imprests
            </a>
        </div>
    </div>

    <!-- Validation Errors -->
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                <div>
                    <strong class="d-block mb-1">Please fix the following before submitting:</strong>
                    <ul class="mb-0 ps-3 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route('imprests.ready-to-release', array_merge(request()->except('tab'), ['tab' => 'ready'])) }}" class="text-decoration-none">
                <div class="gov-card p-3 border-start border-4 border-primary h-100 {{ $tab === 'ready' ? 'bg-primary-subtle bg-opacity-25' : '' }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted fw-semibold" style="font-size: 0.72rem;">READY TO RELEASE QUEUE</div>
                            <h3 class="fw-bold text-dark mb-0 mt-1">{{ $readyCount }}</h3>
                            <div class="font-monospace fw-semibold text-primary mt-1" style="font-size: 0.82rem;">
                                LKR {{ number_format($readyTotalAmount, 2) }}
                            </div>
                        </div>
                        <div class="rounded-circle bg-primary-subtle text-primary p-3">
                            <i class="bi bi-list-check fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.73rem;">
                        Approved by Treasury Admin &bull; Awaiting Cheque Entry
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-4">
            <a href="{{ route('imprests.ready-to-release', array_merge(request()->except('tab'), ['tab' => 'pending_approval'])) }}" class="text-decoration-none">
                <div class="gov-card p-3 border-start border-4 border-warning h-100 {{ $tab === 'pending_approval' ? 'bg-warning-subtle bg-opacity-25' : '' }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted fw-semibold" style="font-size: 0.72rem;">PENDING RELEASE APPROVAL</div>
                            <h3 class="fw-bold text-dark mb-0 mt-1">{{ $pendingApprovalCount }}</h3>
                            <div class="font-monospace fw-semibold text-warning-emphasis mt-1" style="font-size: 0.82rem;">
                                LKR {{ number_format($pendingApprovalTotalAmount, 2) }}
                            </div>
                        </div>
                        <div class="rounded-circle bg-warning-subtle text-warning p-3">
                            <i class="bi bi-patch-check fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.73rem;">
                        Cheque Entered by Treasury User &bull; Awaiting Admin Approval
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-4">
            <a href="{{ route('imprests.ready-to-release', array_merge(request()->except('tab'), ['tab' => 'released'])) }}" class="text-decoration-none">
                <div class="gov-card p-3 border-start border-4 border-success h-100 {{ $tab === 'released' ? 'bg-success-subtle bg-opacity-25' : '' }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted fw-semibold" style="font-size: 0.72rem;">RELEASED &amp; CREDITED TO INSTITUTES</div>
                            <h3 class="fw-bold text-success mb-0 mt-1">{{ $releasedList->count() }}</h3>
                            <div class="font-monospace fw-semibold text-success mt-1" style="font-size: 0.82rem;">
                                Recent Releases
                            </div>
                        </div>
                        <div class="rounded-circle bg-success-subtle text-success p-3">
                            <i class="bi bi-check2-all fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.73rem;">
                        Added to Institute User &amp; Admin Received Imprests
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('imprests.ready-to-release') }}" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">SEARCH</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Ref No, Cheque No, Institution..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">INSTITUTION (ORDER WISE)</label>
                <select name="institution_id" class="form-select form-select-sm">
                    <option value="">All Institutions</option>
                    @foreach($institutions as $inst)
                        <option value="{{ $inst->id }}" {{ request('institution_id') == $inst->id ? 'selected' : '' }}>
                            {{ ($inst->head_no ?? $inst->vote_code) ? 'Head ' . ($inst->head_no ?? $inst->vote_code) . ' - ' : '' }}{{ $inst->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">IMPREST TYPE</label>
                <select name="request_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="recurrent" {{ request('request_type') === 'recurrent' ? 'selected' : '' }}>1. Recurrent</option>
                    <option value="capital" {{ request('request_type') === 'capital' ? 'selected' : '' }}>2. Capital</option>
                    <option value="line_ministry" {{ request('request_type') === 'line_ministry' ? 'selected' : '' }}>3. Line Ministry</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">MONTH</label>
                <select name="month" class="form-select form-select-sm">
                    <option value="">All Months</option>
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ (string) request('month') === (string) $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-funnel-fill me-1"></i>Filter</button>
                <a href="{{ route('imprests.ready-to-release', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs mb-3 fw-semibold" style="font-size: 0.85rem;">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'ready' ? 'active text-primary' : 'text-secondary' }}"
               href="{{ route('imprests.ready-to-release', array_merge(request()->except('tab'), ['tab' => 'ready'])) }}">
                <i class="bi bi-list-check me-1"></i>Ready to Release List
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">{{ $readyList->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'pending_approval' ? 'active text-warning-emphasis' : 'text-secondary' }}"
               href="{{ route('imprests.ready-to-release', array_merge(request()->except('tab'), ['tab' => 'pending_approval'])) }}">
                <i class="bi bi-patch-check me-1"></i>Pending Release Approval
                <span class="badge {{ $pendingApprovalList->count() > 0 ? 'bg-warning text-dark' : 'bg-light text-muted border' }} ms-1">{{ $pendingApprovalList->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'released' ? 'active text-success' : 'text-secondary' }}"
               href="{{ route('imprests.ready-to-release', array_merge(request()->except('tab'), ['tab' => 'released'])) }}">
                <i class="bi bi-check2-circle me-1"></i>Released Imprests
                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">{{ $releasedList->count() }}</span>
            </a>
        </li>
    </ul>

    <!-- ==================== TAB 1: READY TO RELEASE LIST ==================== -->
    @if($tab === 'ready')
        @if($readyGrouped->isEmpty())
            <div class="gov-card p-5 text-center text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                <h6 class="fw-bold text-dark">No Imprests Currently in Ready to Release List</h6>
                <p class="small mb-0">Once Treasury Admin approves verified imprest requests, they appear here organized by Institution and Imprest Type.</p>
            </div>
        @else
            <form action="{{ route('imprests.release.submit') }}" method="POST" id="submitReleaseForm">
                @csrf

                @if($canSubmitRelease)
                    <!-- Treasury User Batch Controls -->
                    <div class="gov-card p-3 mb-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="selectAllReady">
                                <label class="form-check-label fw-semibold text-dark small" for="selectAllReady">
                                    Select All ({{ $readyList->count() }})
                                </label>
                            </div>
                            <span class="text-muted small">|</span>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <label for="bulkChequeNo" class="small fw-semibold text-muted mb-0 text-nowrap">Default Cheque No:</label>
                                <input type="text" id="bulkChequeNo" class="form-control form-control-sm font-monospace" placeholder="e.g. CHQ-2026-001" style="width: 155px;">
                                <label for="bulkChequeDate" class="small fw-semibold text-muted mb-0 text-nowrap ms-1">Default Cheque Date:</label>
                                <input type="date" id="bulkChequeDate" class="form-control form-control-sm" value="{{ $todayDate }}" style="width: 145px;">
                                <button type="button" id="applyBulkChequeBtn" class="btn btn-sm btn-outline-primary text-nowrap">
                                    Apply to Selected
                                </button>
                            </div>
                        </div>
                        <div class="text-muted small">
                            <i class="bi bi-info-circle me-1 text-primary"></i>Check rows to enter Cheque No &amp; Date, then forward to Treasury Admin.
                        </div>
                    </div>
                @endif

                <div class="d-flex flex-column gap-3 mb-4">
                    @foreach($readyGrouped as $instId => $instRequests)
                        @php
                            $inst = $instRequests->first()->institution;
                            $instHead = $inst->head_no ?? $inst->vote_code;
                            $instTotalApproved = (float) $instRequests->sum(fn($r) => $r->effective_approved_amount);
                        @endphp
                        <div class="release-inst-card">
                            <div class="release-inst-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    @if($canSubmitRelease)
                                        <input type="checkbox"
                                               class="form-check-input inst-select-all"
                                               data-inst-id="{{ $instId }}"
                                               title="Select all ready requests for {{ $inst->name }}">
                                    @endif
                                    @if($instHead)
                                        <span class="badge bg-dark font-monospace">Head {{ $instHead }}</span>
                                    @endif
                                    <span class="fw-bold text-dark">{{ $inst->name }}</span>
                                    <span class="badge bg-light text-secondary border">{{ $instRequests->count() }} {{ \Illuminate\Support\Str::plural('Request', $instRequests->count()) }}</span>
                                </div>
                                <div class="font-monospace fw-bold text-primary" style="font-size: 0.86rem;">
                                    Subtotal: LKR {{ number_format($instTotalApproved, 2) }}
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover release-table mb-0">
                                    <thead>
                                        <tr>
                                            @if($canSubmitRelease)
                                                <th class="text-center" style="width: 42px;">Sel</th>
                                            @endif
                                            <th style="width: 145px;">Imprest Type</th>
                                            <th style="width: 165px;">Reference &amp; Month</th>
                                            <th>Items / Purpose</th>
                                            <th class="text-end" style="width: 155px;">Approved Amount</th>
                                            @if($canSubmitRelease)
                                                <th style="width: 175px;">Cheque Number *</th>
                                                <th style="width: 155px;">Cheque Date *</th>
                                            @endif
                                            <th class="text-end" style="width: 85px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($instRequests as $req)
                                            @php
                                                $isChecked = in_array((int) $req->id, $oldSelected, true);
                                                $amt = $req->effective_approved_amount;
                                                $oldChequeNo = old("cheque_numbers.{$req->id}", '');
                                                $oldChequeDate = old("cheque_dates.{$req->id}", $todayDate);
                                            @endphp
                                            <tr class="release-row {{ $isChecked ? 'is-selected' : '' }}" data-row-id="{{ $req->id }}">
                                                @if($canSubmitRelease)
                                                    <td class="text-center">
                                                        <input type="checkbox"
                                                               name="selected_ids[]"
                                                               value="{{ $req->id }}"
                                                               class="form-check-input ready-row-checkbox"
                                                               data-inst-id="{{ $instId }}"
                                                               data-amount="{{ $amt }}"
                                                               {{ $isChecked ? 'checked' : '' }}>
                                                    </td>
                                                @endif
                                                <td>
                                                    <span class="badge {{ $req->request_type_badge_class }} px-2 py-1">
                                                        {{ $req->request_type_label }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('imprests.show', $req) }}" class="fw-bold font-monospace text-decoration-none text-primary">
                                                        {{ $req->reference_no }}
                                                    </a>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        {{ $req->month_name }} &bull; FY {{ $req->financialYear->year }}
                                                    </div>
                                                </td>
                                                <td>
                                                    @if($req->items->isNotEmpty())
                                                        <div class="small text-dark fw-medium">
                                                            {{ $req->items->pluck('item_name')->implode(', ') }}
                                                        </div>
                                                    @else
                                                        <div class="small text-dark">{{ \Illuminate\Support\Str::limit($req->description, 70) }}</div>
                                                    @endif
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        Approved by {{ $req->approvedBy->name ?? 'Treasury Admin' }} on {{ $req->approved_at ? $req->approved_at->format('d M Y') : '-' }}
                                                    </div>
                                                </td>
                                                <td class="text-end">
                                                    <div class="font-monospace fw-bold text-dark">
                                                        LKR {{ number_format($amt, 2) }}
                                                    </div>
                                                    @if(abs($amt - (float) $req->requested_amount) > 0.005)
                                                        <div class="text-muted font-monospace" style="font-size: 0.7rem;">
                                                            Req: {{ number_format($req->requested_amount, 2) }}
                                                        </div>
                                                    @endif
                                                </td>
                                                @if($canSubmitRelease)
                                                    <td>
                                                        <input type="text"
                                                               name="cheque_numbers[{{ $req->id }}]"
                                                               class="form-control form-control-sm font-monospace cheque-input cheque-no-input @error("cheque_numbers.{$req->id}") is-invalid @enderror"
                                                               data-row-id="{{ $req->id }}"
                                                               value="{{ $oldChequeNo }}"
                                                               placeholder="e.g. CHQ-2026-001"
                                                               {{ $isChecked ? 'required' : 'disabled' }}>
                                                    </td>
                                                    <td>
                                                        <input type="date"
                                                               name="cheque_dates[{{ $req->id }}]"
                                                               class="form-control form-control-sm cheque-input cheque-date-input @error("cheque_dates.{$req->id}") is-invalid @enderror"
                                                               data-row-id="{{ $req->id }}"
                                                               value="{{ $oldChequeDate }}"
                                                               {{ $isChecked ? 'required' : 'disabled' }}>
                                                    </td>
                                                @endif
                                                <td class="text-end">
                                                    <a href="{{ route('imprests.show', $req) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="View Full Details">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($canSubmitRelease)
                    <!-- Sticky Submission Bar for Treasury User -->
                    <div class="release-sticky-bar p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex flex-wrap align-items-center gap-4">
                            <div>
                                <div class="text-uppercase opacity-75" style="font-size: 0.68rem; letter-spacing: 0.6px;">Selected for Release</div>
                                <div class="fw-bold fs-6">
                                    <span id="selectedReadyCount">0</span> Request(s)
                                </div>
                            </div>
                            <div class="border-start border-light border-opacity-25 ps-3">
                                <div class="text-uppercase opacity-75" style="font-size: 0.68rem; letter-spacing: 0.6px;">Total Release Amount</div>
                                <div class="fw-bold font-monospace fs-5 text-warning" id="selectedReadyTotal">LKR 0.00</div>
                            </div>
                            <div class="d-none d-lg-block" style="min-width: 240px;">
                                <input type="text"
                                       name="release_remarks"
                                       class="form-control form-control-sm bg-white bg-opacity-10 text-white border-light border-opacity-25"
                                       placeholder="Optional forwarding remarks..."
                                       value="{{ old('release_remarks') }}"
                                       style="color: #fff;">
                            </div>
                        </div>
                        <button type="submit" id="submitReleaseBtn" class="btn btn-warning text-dark fw-bold px-4" disabled>
                            <i class="bi bi-send-check-fill me-1"></i> Submit for Release Approval
                        </button>
                    </div>
                @endif
            </form>
        @endif

    <!-- ==================== TAB 2: PENDING RELEASE APPROVAL ==================== -->
    @elseif($tab === 'pending_approval')
        @if($pendingGrouped->isEmpty())
            <div class="gov-card p-5 text-center text-muted">
                <i class="bi bi-patch-check fs-1 d-block mb-2 text-secondary"></i>
                <h6 class="fw-bold text-dark">No Releases Pending Approval</h6>
                <p class="small mb-0">When Treasury Users enter cheque details and submit from the Ready to Release list, they appear here for Treasury Admin approval.</p>
            </div>
        @else
            <form action="{{ route('imprests.release.approve-batch') }}" method="POST" id="approveBatchForm">
                @csrf

                @if($canApproveRelease)
                    <div class="gov-card p-3 mb-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="selectAllPending">
                            <label class="form-check-label fw-semibold text-dark small" for="selectAllPending">
                                Select All Pending Releases ({{ $pendingApprovalList->count() }})
                            </label>
                        </div>
                        <div class="text-muted small">
                            <i class="bi bi-shield-check me-1 text-success"></i>Approving release immediately credits the related Institute User &amp; Institute Admin Received Imprests.
                        </div>
                    </div>
                @endif

                <div class="d-flex flex-column gap-3 mb-4">
                    @foreach($pendingGrouped as $instId => $instRequests)
                        @php
                            $inst = $instRequests->first()->institution;
                            $instHead = $inst->head_no ?? $inst->vote_code;
                            $instTotal = (float) $instRequests->sum(fn($r) => $r->effective_approved_amount);
                        @endphp
                        <div class="release-inst-card">
                            <div class="release-inst-header d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-left-color: #d97706;">
                                <div class="d-flex align-items-center gap-2">
                                    @if($instHead)
                                        <span class="badge bg-dark font-monospace">Head {{ $instHead }}</span>
                                    @endif
                                    <span class="fw-bold text-dark">{{ $inst->name }}</span>
                                    <span class="badge bg-warning-subtle text-dark border border-warning">{{ $instRequests->count() }} Pending Approval</span>
                                </div>
                                <div class="font-monospace fw-bold text-dark" style="font-size: 0.86rem;">
                                    Subtotal: LKR {{ number_format($instTotal, 2) }}
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover release-table mb-0">
                                    <thead>
                                        <tr>
                                            @if($canApproveRelease)
                                                <th class="text-center" style="width: 42px;">Sel</th>
                                            @endif
                                            <th style="width: 140px;">Imprest Type</th>
                                            <th style="width: 165px;">Reference &amp; Month</th>
                                            <th>Items / Submitted By</th>
                                            <th style="width: 165px;">Cheque Details</th>
                                            <th class="text-end" style="width: 155px;">Release Amount</th>
                                            <th class="text-end" style="width: 210px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($instRequests as $req)
                                            @php $amt = $req->effective_approved_amount; @endphp
                                            <tr class="release-row">
                                                @if($canApproveRelease)
                                                    <td class="text-center">
                                                        <input type="checkbox"
                                                               name="selected_ids[]"
                                                               value="{{ $req->id }}"
                                                               class="form-check-input pending-row-checkbox"
                                                               data-amount="{{ $amt }}">
                                                    </td>
                                                @endif
                                                <td>
                                                    <span class="badge {{ $req->request_type_badge_class }} px-2 py-1">
                                                        {{ $req->request_type_label }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('imprests.show', $req) }}" class="fw-bold font-monospace text-decoration-none text-primary">
                                                        {{ $req->reference_no }}
                                                    </a>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        {{ $req->month_name }} &bull; FY {{ $req->financialYear->year }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="small text-dark fw-medium">
                                                        {{ $req->items->isNotEmpty() ? $req->items->pluck('item_name')->implode(', ') : \Illuminate\Support\Str::limit($req->description, 60) }}
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        Submitted by {{ $req->releaseSubmittedBy->name ?? 'Treasury User' }}
                                                        on {{ $req->release_submitted_at ? $req->release_submitted_at->format('d M Y, h:i A') : '-' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border font-monospace">
                                                        <i class="bi bi-credit-card-2-front me-1 text-primary"></i>{{ $req->release_cheque_number }}
                                                    </span>
                                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                        <i class="bi bi-calendar-event me-1"></i>{{ $req->release_cheque_date ? $req->release_cheque_date->format('d M Y') : '-' }}
                                                    </div>
                                                </td>
                                                <td class="text-end font-monospace fw-bold text-success">
                                                    LKR {{ number_format($amt, 2) }}
                                                </td>
                                                <td class="text-end">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="{{ route('imprests.show', $req) }}" class="btn btn-sm btn-outline-primary py-0 px-2" title="View Details">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        @if($canApproveRelease)
                                                            <button type="submit"
                                                                    form="singleApproveForm-{{ $req->id }}"
                                                                    class="btn btn-sm btn-success py-0 px-2 fw-semibold"
                                                                    title="Approve Release & Credit Institute">
                                                                <i class="bi bi-check2-circle me-1"></i>Approve
                                                            </button>
                                                            <button type="submit"
                                                                    form="singleReturnForm-{{ $req->id }}"
                                                                    class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                                    title="Return to Ready to Release Queue"
                                                                    onclick="return confirm('Return this request to Ready to Release queue so cheque details can be re-entered?');">
                                                                <i class="bi bi-arrow-counterclockwise"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($canApproveRelease)
                    <div class="release-sticky-bar p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex flex-wrap align-items-center gap-4">
                            <div>
                                <div class="text-uppercase opacity-75" style="font-size: 0.68rem; letter-spacing: 0.6px;">Selected to Approve</div>
                                <div class="fw-bold fs-6">
                                    <span id="selectedPendingCount">0</span> Release(s)
                                </div>
                            </div>
                            <div class="border-start border-light border-opacity-25 ps-3">
                                <div class="text-uppercase opacity-75" style="font-size: 0.68rem; letter-spacing: 0.6px;">Total Approved Release</div>
                                <div class="fw-bold font-monospace fs-5 text-warning" id="selectedPendingTotal">LKR 0.00</div>
                            </div>
                        </div>
                        <button type="submit" id="approveBatchBtn" class="btn btn-success fw-bold px-4" disabled>
                            <i class="bi bi-check2-all me-1"></i> Approve Selected Releases
                        </button>
                    </div>
                @endif
            </form>

            @if($canApproveRelease)
                @foreach($pendingApprovalList as $req)
                    <form id="singleApproveForm-{{ $req->id }}" action="{{ route('imprests.approve-release', $req) }}" method="POST" class="d-none">
                        @csrf
                    </form>
                    <form id="singleReturnForm-{{ $req->id }}" action="{{ route('imprests.return-release', $req) }}" method="POST" class="d-none">
                        @csrf
                    </form>
                @endforeach
            @endif
        @endif

    <!-- ==================== TAB 3: RELEASED IMPRESTS ==================== -->
    @else
        <div class="gov-card p-3">
            <div class="table-responsive">
                <table class="table table-hover release-table mb-0">
                    <thead>
                        <tr>
                            <th>Reference No</th>
                            <th>Institution</th>
                            <th>Imprest Type</th>
                            <th>Month / FY</th>
                            <th>Cheque No &amp; Date</th>
                            <th>Institute Receipt</th>
                            <th class="text-end">Released Amount</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($releasedList as $req)
                            @php
                                $dist = $req->distributions->last();
                                $payRef = $dist?->payment_reference ?: $req->reference_no;
                                $chequeRef = $req->release_cheque_number ?: '-';
                                $chequeDate = $req->release_cheque_date ?: $dist?->released_at;
                                $relAmt = $dist ? (float) $dist->released_amount : $req->effective_approved_amount;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('imprests.show', $req) }}" class="fw-bold font-monospace text-decoration-none text-primary">
                                        {{ $payRef }}
                                    </a>
                                    @if($payRef !== $req->reference_no)
                                        <div class="text-muted font-monospace" style="font-size: 0.7rem;">Req: {{ $req->reference_no }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border me-1">{{ $req->institution->head_no ?? $req->institution->vote_code }}</span>
                                    <span class="fw-semibold text-dark">{{ $req->institution->name }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $req->request_type_badge_class }} px-2 py-1">{{ $req->request_type_label }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $req->month_name }}</span>
                                    <small class="text-muted d-block">FY {{ $req->financialYear->year }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">{{ $chequeRef }}</span>
                                    <div class="text-muted small">{{ $chequeDate ? \Carbon\Carbon::parse($chequeDate)->format('d M Y') : '-' }}</div>
                                </td>
                                <td>
                                    @if($req->isIssued())
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-check-circle-fill me-1"></i>Received
                                        </span>
                                        @if($req->receipt_number)
                                            <div class="font-monospace text-dark mt-1" style="font-size: 0.72rem;">
                                                {{ $req->receipt_number }}
                                                @if($req->received_date)
                                                    &bull; {{ $req->received_date->format('d M Y') }}
                                                @endif
                                            </div>
                                        @endif
                                    @else
                                        <span class="badge bg-warning-subtle text-dark border border-warning">
                                            <i class="bi bi-hourglass-split me-1"></i>Pending Institute Receipt
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace fw-bold text-success">
                                    LKR {{ number_format($relAmt, 2) }}
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('imprests.show', $req) }}" class="btn btn-outline-primary"><i class="bi bi-eye"></i></a>
                                        <a href="{{ route('imprests.voucher', $req) }}" target="_blank" class="btn btn-outline-secondary" title="Print Voucher"><i class="bi bi-printer"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">No released imprests found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fmtLkr = (n) => 'LKR ' + Number(n || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    // Tab 1: Ready to Release multi-select & cheque input activation
    const readyCheckboxes = Array.from(document.querySelectorAll('.ready-row-checkbox'));
    const selectAllReady = document.getElementById('selectAllReady');
    const instSelectAlls = Array.from(document.querySelectorAll('.inst-select-all'));
    const selectedReadyCount = document.getElementById('selectedReadyCount');
    const selectedReadyTotal = document.getElementById('selectedReadyTotal');
    const submitReleaseBtn = document.getElementById('submitReleaseBtn');
    const bulkChequeNo = document.getElementById('bulkChequeNo');
    const bulkChequeDate = document.getElementById('bulkChequeDate');
    const applyBulkChequeBtn = document.getElementById('applyBulkChequeBtn');

    function syncReadySelection() {
        let count = 0;
        let total = 0;
        const defaultNo = bulkChequeNo ? bulkChequeNo.value.trim() : '';
        const defaultDate = bulkChequeDate ? bulkChequeDate.value : '';

        readyCheckboxes.forEach(cb => {
            const row = cb.closest('tr');
            const id = cb.value;
            const checked = cb.checked;
            if (row) row.classList.toggle('is-selected', checked);

            document.querySelectorAll(`.cheque-input[data-row-id="${id}"]`).forEach(inp => {
                inp.disabled = !checked;
                inp.required = checked;
            });

            if (checked) {
                const noInput = document.querySelector(`.cheque-no-input[data-row-id="${id}"]`);
                if (noInput && noInput.value.trim() === '' && defaultNo !== '') {
                    noInput.value = defaultNo;
                }
                const dateInput = document.querySelector(`.cheque-date-input[data-row-id="${id}"]`);
                if (dateInput && dateInput.value.trim() === '' && defaultDate !== '') {
                    dateInput.value = defaultDate;
                }
                count++;
                total += parseFloat(cb.dataset.amount || '0');
            }
        });

        instSelectAlls.forEach(instCb => {
            const instId = instCb.dataset.instId;
            const groupCbs = readyCheckboxes.filter(cb => cb.dataset.instId === instId);
            instCb.checked = groupCbs.length > 0 && groupCbs.every(cb => cb.checked);
        });

        if (selectAllReady) {
            selectAllReady.checked = readyCheckboxes.length > 0 && count === readyCheckboxes.length;
        }
        if (selectedReadyCount) selectedReadyCount.textContent = String(count);
        if (selectedReadyTotal) selectedReadyTotal.textContent = fmtLkr(total);
        if (submitReleaseBtn) submitReleaseBtn.disabled = count === 0;
    }

    readyCheckboxes.forEach(cb => cb.addEventListener('change', syncReadySelection));

    instSelectAlls.forEach(instCb => {
        instCb.addEventListener('change', function () {
            const instId = this.dataset.instId;
            readyCheckboxes
                .filter(cb => cb.dataset.instId === instId)
                .forEach(cb => { cb.checked = this.checked; });
            syncReadySelection();
        });
    });

    if (selectAllReady) {
        selectAllReady.addEventListener('change', function () {
            readyCheckboxes.forEach(cb => { cb.checked = this.checked; });
            syncReadySelection();
        });
    }

    if (applyBulkChequeBtn) {
        applyBulkChequeBtn.addEventListener('click', function () {
            const noVal = bulkChequeNo ? bulkChequeNo.value.trim() : '';
            const dateVal = bulkChequeDate ? bulkChequeDate.value : '';
            readyCheckboxes.filter(cb => cb.checked).forEach(cb => {
                if (noVal !== '') {
                    const noInput = document.querySelector(`.cheque-no-input[data-row-id="${cb.value}"]`);
                    if (noInput) noInput.value = noVal;
                }
                if (dateVal !== '') {
                    const dateInput = document.querySelector(`.cheque-date-input[data-row-id="${cb.value}"]`);
                    if (dateInput) dateInput.value = dateVal;
                }
            });
        });
    }

    if (readyCheckboxes.length > 0) {
        syncReadySelection();
    }

    // Tab 2: Pending Release Approval batch selection
    const pendingCheckboxes = Array.from(document.querySelectorAll('.pending-row-checkbox'));
    const selectAllPending = document.getElementById('selectAllPending');
    const selectedPendingCount = document.getElementById('selectedPendingCount');
    const selectedPendingTotal = document.getElementById('selectedPendingTotal');
    const approveBatchBtn = document.getElementById('approveBatchBtn');

    function syncPendingSelection() {
        let count = 0;
        let total = 0;
        pendingCheckboxes.forEach(cb => {
            const row = cb.closest('tr');
            if (row) row.classList.toggle('is-selected', cb.checked);
            if (cb.checked) {
                count++;
                total += parseFloat(cb.dataset.amount || '0');
            }
        });
        if (selectAllPending) {
            selectAllPending.checked = pendingCheckboxes.length > 0 && count === pendingCheckboxes.length;
        }
        if (selectedPendingCount) selectedPendingCount.textContent = String(count);
        if (selectedPendingTotal) selectedPendingTotal.textContent = fmtLkr(total);
        if (approveBatchBtn) approveBatchBtn.disabled = count === 0;
    }

    pendingCheckboxes.forEach(cb => cb.addEventListener('change', syncPendingSelection));
    if (selectAllPending) {
        selectAllPending.addEventListener('change', function () {
            pendingCheckboxes.forEach(cb => { cb.checked = this.checked; });
            syncPendingSelection();
        });
    }
    if (pendingCheckboxes.length > 0) {
        syncPendingSelection();
    }
});
</script>
@endsection
