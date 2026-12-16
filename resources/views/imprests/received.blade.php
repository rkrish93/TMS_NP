@extends('layouts.app')

@section('title', 'Received Imprests - Northern Provincial Treasury')

@section('content')
@php
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
@endphp

<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('imprests.index') }}" class="text-decoration-none">Imprest Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Received Imprests</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-wallet2 text-success me-2"></i>Received Imprests
            </h4>
            <span class="text-muted" style="font-size: 0.84rem;">
                @if(!$isTreasury && $user->institution)
                    Approved and released imprest funds credited to <strong>{{ $user->institution->name }}</strong>
                    (Head {{ $user->institution->head_no ?? $user->institution->vote_code }})
                @else
                    Approved and released imprest funds credited across provincial institutions
                @endif
            </span>
        </div>
        <div class="d-flex gap-2">
            @if($user->canRequestImprest())
                <a href="{{ route('imprests.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> New Imprest Request
                </a>
            @endif
            <a href="{{ route('imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-cash-stack me-1"></i> All Imprest Requests
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-success h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">TOTAL RECEIVED (FY {{ $activeYear?->year ?? 2026 }})</div>
                <h4 class="fw-bold text-success font-monospace mb-0 mt-1">LKR {{ number_format($totalReceivedAmount, 2) }}</h4>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.74rem;">
                    {{ $totalReceivedCount }} {{ \Illuminate\Support\Str::plural('Release', $totalReceivedCount) }} Approved
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-info h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">RECEIVED FOR {{ strtoupper($months[$currentMonth] ?? 'THIS MONTH') }}</div>
                <h4 class="fw-bold text-info font-monospace mb-0 mt-1">LKR {{ number_format($monthReceivedAmount, 2) }}</h4>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.74rem;">
                    Monthly Released Imprest
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-primary h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">RECURRENT RECEIVED</div>
                <h4 class="fw-bold text-primary font-monospace mb-0 mt-1">LKR {{ number_format($recurrentReceived, 2) }}</h4>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.74rem;">
                    PE, ORE &amp; Maintenance
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-warning h-100">
                <div class="text-muted fw-semibold" style="font-size: 0.72rem;">CAPITAL RECEIVED</div>
                <h4 class="fw-bold text-warning-emphasis font-monospace mb-0 mt-1">LKR {{ number_format($capitalReceived, 2) }}</h4>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.74rem;">
                    PSDG, CBG &amp; Capital Projects
                </div>
            </div>
        </div>
    </div>

    <!-- Validation Errors -->
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                <div>
                    <strong class="d-block mb-1">Please correct the following:</strong>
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

    <!-- Pending Receipt Acknowledgement (Released by Treasury, Awaiting Institute User Receipt No & Date) -->
    @if(isset($pendingReceipts) && $pendingReceipts->isNotEmpty())
        @php
            $ackEligibleIds = $user->canRequestImprest()
                ? $pendingReceipts->filter(fn($r) => (int) $user->institution_id === (int) $r->institution_id)->pluck('id')->all()
                : [];
            $canAckAny = count($ackEligibleIds) > 0;
            $todayDate = date('Y-m-d');
            $oldSelected = array_map('intval', (array) old('selected_ids', []));
        @endphp
        <style>
            .pending-receipt-row.is-selected {
                background-color: #ecfdf5 !important;
            }
        </style>
        <div class="gov-card p-3 mb-4 border-start border-4 border-warning" style="background: #fffdf5;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                        <i class="bi bi-receipt-cutoff fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">
                            Pending Receipt Acknowledgement
                            <span class="badge bg-warning text-dark ms-1">{{ $pendingReceipts->count() }}</span>
                        </h6>
                        <small class="text-muted">
                            @if($canAckAny)
                                Enter the official <strong>Receipt Number</strong> and <strong>Received Date</strong> to accept released imprests. You can select multiple imprests sharing the same Receipt Number &amp; Date, or receive individually.
                            @else
                                Released by Treasury Admin &mdash; awaiting <strong>Institute User</strong> to enter Receipt Number &amp; Received Date before crediting to the institution.
                            @endif
                        </small>
                    </div>
                </div>
            </div>

            @if($canAckAny)
                <!-- Hidden single-row submit form -->
                <form id="singleAckForm" method="POST" action="" class="d-none">
                    @csrf
                    <input type="hidden" name="receipt_number" id="singleAckReceiptNo">
                    <input type="hidden" name="received_date" id="singleAckReceivedDate">
                </form>

                <form id="batchAckForm" action="{{ route('imprests.acknowledge-receipt-batch') }}" method="POST">
                    @csrf

                    <!-- Batch Selection & Default Receipt Toolbar -->
                    <div class="p-2 px-3 mb-3 rounded border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="form-check mb-0 me-1">
                                <input class="form-check-input" type="checkbox" id="selectAllPendingReceipts">
                                <label class="form-check-label fw-semibold text-dark small" for="selectAllPendingReceipts">
                                    Select All ({{ count($ackEligibleIds) }})
                                </label>
                            </div>
                            <span class="text-muted small">|</span>
                            <label for="bulkReceiptNo" class="small fw-semibold text-muted mb-0 text-nowrap">Default Receipt No:</label>
                            <input type="text"
                                   id="bulkReceiptNo"
                                   name="bulk_receipt_number"
                                   value="{{ old('bulk_receipt_number') }}"
                                   class="form-control form-control-sm font-monospace"
                                   placeholder="e.g. RCPT-2026-001"
                                   style="width: 160px;">
                            <label for="bulkReceivedDate" class="small fw-semibold text-muted mb-0 text-nowrap ms-1">Default Received Date:</label>
                            <input type="date"
                                   id="bulkReceivedDate"
                                   name="bulk_received_date"
                                   value="{{ old('bulk_received_date', $todayDate) }}"
                                   class="form-control form-control-sm"
                                   style="width: 145px;">
                            <button type="button" id="applyBulkReceiptBtn" class="btn btn-sm btn-outline-success fw-semibold text-nowrap">
                                <i class="bi bi-check2-square me-1"></i>Apply to Selected
                            </button>
                        </div>
                        <small class="text-muted">
                            <i class="bi bi-info-circle text-success me-1"></i>Same Receipt No &amp; Date can be applied to multiple imprests.
                        </small>
                    </div>
            @endif

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;">
                    <thead class="table-light text-muted text-uppercase" style="font-size: 0.7rem;">
                        <tr>
                            @if($canAckAny)
                                <th style="width: 34px;" class="text-center">Sel</th>
                            @endif
                            <th>Reference &amp; Type</th>
                            @if($isTreasury)
                                <th>Institution</th>
                            @endif
                            <th>Treasury Cheque</th>
                            <th class="text-end">Released Amount</th>
                            @if($user->canRequestImprest())
                                <th style="min-width: 165px;">Receipt Number *</th>
                                <th style="min-width: 145px;">Received Date *</th>
                                <th class="text-end" style="width: 120px;">Action</th>
                            @else
                                <th class="text-center">Status</th>
                                <th class="text-end">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingReceipts as $pReq)
                            @php
                                $pDist = $pReq->distributions->last();
                                $pPayRef = $pDist?->payment_reference ?: $pReq->reference_no;
                                $pChequeNo = $pReq->release_cheque_number ?: '-';
                                $pChequeDate = $pReq->release_cheque_date ?: $pDist?->released_at;
                                $pAmt = $pDist ? (float) $pDist->released_amount : $pReq->effective_approved_amount;
                                $canAckRow = $user->canRequestImprest() && (int) $user->institution_id === (int) $pReq->institution_id;
                                $isPreChecked = in_array((int) $pReq->id, $oldSelected, true);
                            @endphp
                            <tr class="pending-receipt-row {{ $isPreChecked ? 'is-selected' : '' }}" data-row-id="{{ $pReq->id }}">
                                @if($canAckAny)
                                    <td class="text-center">
                                        @if($canAckRow)
                                            <input type="checkbox"
                                                   class="form-check-input pending-receipt-checkbox"
                                                   name="selected_ids[]"
                                                   value="{{ $pReq->id }}"
                                                   data-amount="{{ number_format($pAmt, 2, '.', '') }}"
                                                   {{ $isPreChecked ? 'checked' : '' }}>
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    <a href="{{ route('imprests.show', $pReq) }}" class="fw-bold font-monospace text-decoration-none text-primary">
                                        {{ $pPayRef }}
                                    </a>
                                    @if($pPayRef !== $pReq->reference_no)
                                        <div class="text-muted font-monospace" style="font-size: 0.7rem;">Req: {{ $pReq->reference_no }}</div>
                                    @endif
                                    <div class="mt-1">
                                        <span class="badge {{ $pReq->request_type_badge_class }} px-2 py-0" style="font-size: 0.7rem;">{{ $pReq->request_type_label }}</span>
                                        <small class="text-muted ms-1">{{ $pReq->month_name }} FY {{ $pReq->financialYear->year }}</small>
                                    </div>
                                </td>
                                @if($isTreasury)
                                    <td class="small fw-semibold text-dark">
                                        {{ $pReq->institution->head_no ? 'Head ' . $pReq->institution->head_no . ' - ' : '' }}{{ $pReq->institution->name }}
                                    </td>
                                @endif
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">
                                        <i class="bi bi-credit-card-2-front me-1 text-primary"></i>{{ $pChequeNo }}
                                    </span>
                                    <div class="text-muted" style="font-size: 0.71rem;">
                                        {{ $pChequeDate ? \Carbon\Carbon::parse($pChequeDate)->format('d M Y') : '-' }}
                                    </div>
                                </td>
                                <td class="text-end font-monospace fw-bold text-primary">
                                    LKR {{ number_format($pAmt, 2) }}
                                </td>
                                @if($user->canRequestImprest())
                                    @if($canAckRow)
                                        <td>
                                            <input type="text"
                                                   name="entries[{{ $pReq->id }}][receipt_number]"
                                                   value="{{ old("entries.{$pReq->id}.receipt_number") }}"
                                                   data-row-id="{{ $pReq->id }}"
                                                   class="form-control form-control-sm font-monospace row-receipt-no"
                                                   placeholder="e.g. RCPT-2026-001">
                                        </td>
                                        <td>
                                            <input type="date"
                                                   name="entries[{{ $pReq->id }}][received_date]"
                                                   value="{{ old("entries.{$pReq->id}.received_date", $todayDate) }}"
                                                   data-row-id="{{ $pReq->id }}"
                                                   class="form-control form-control-sm row-received-date">
                                        </td>
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn btn-sm btn-success fw-semibold text-nowrap single-ack-btn"
                                                    data-row-id="{{ $pReq->id }}"
                                                    data-ack-url="{{ route('imprests.acknowledge-receipt', $pReq) }}">
                                                <i class="bi bi-check2-circle me-1"></i>Receive
                                            </button>
                                        </td>
                                    @else
                                        <td colspan="3" class="text-center text-muted small">&mdash;</td>
                                    @endif
                                @else
                                    <td class="text-center">
                                        <span class="badge bg-warning-subtle text-dark border border-warning">
                                            <i class="bi bi-hourglass-split me-1"></i>Pending Institute User Receipt
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('imprests.show', $pReq) }}" class="btn btn-sm btn-outline-primary py-0 px-2">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($canAckAny)
                    <!-- Batch Receive Footer Bar -->
                    <div class="mt-3 p-2 px-3 rounded text-white d-flex flex-wrap justify-content-between align-items-center gap-3" style="background: #0f172a;">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div>
                                <div class="text-uppercase" style="font-size: 0.65rem; color: #94a3b8; letter-spacing: 0.04em;">Selected to Receive</div>
                                <div class="fw-bold small"><span id="selectedReceiptCount">0</span> Imprest(s)</div>
                            </div>
                            <div class="vr bg-secondary opacity-50"></div>
                            <div>
                                <div class="text-uppercase" style="font-size: 0.65rem; color: #94a3b8; letter-spacing: 0.04em;">Total Receive Amount</div>
                                <div class="fw-bold font-monospace text-warning" id="selectedReceiptTotal">LKR 0.00</div>
                            </div>
                            <input type="text"
                                   name="receipt_remarks"
                                   value="{{ old('receipt_remarks') }}"
                                   class="form-control form-control-sm bg-dark text-white border-secondary"
                                   placeholder="Optional receipt remarks..."
                                   style="width: 230px;">
                        </div>
                        <button type="submit" id="batchAckSubmitBtn" class="btn btn-sm btn-success fw-semibold px-3" disabled>
                            <i class="bi bi-check2-all me-1"></i>Receive Selected
                        </button>
                    </div>
                </form>
            @endif
        </div>
    @endif

    <!-- Filter Bar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('imprests.received') }}" class="row g-2 align-items-end">
            <div class="col-md-6 col-xl-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">SEARCH</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Ref, Cheque, Receipt..." value="{{ request('search') }}">
                </div>
            </div>

            @if($isTreasury)
                <div class="col-md-6 col-xl-2">
                    <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">INSTITUTION</label>
                    <select name="institution_id" class="form-select form-select-sm">
                        <option value="">All Institutions</option>
                        @foreach($institutions as $inst)
                            <option value="{{ $inst->id }}" {{ request('institution_id') == $inst->id ? 'selected' : '' }}>
                                {{ ($inst->head_no ?? $inst->vote_code) ? ($inst->head_no ?? $inst->vote_code) . ' - ' : '' }}{{ $inst->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="col-6 col-md-4 col-xl-{{ $isTreasury ? '1' : '2' }}" @if($isTreasury) style="min-width: 112px;" @endif>
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">FINANCIAL YEAR</label>
                <select name="financial_year_id" class="form-select form-select-sm">
                    <option value="">All Years</option>
                    @foreach($financialYears as $fy)
                        <option value="{{ $fy->id }}" {{ request('financial_year_id') == $fy->id ? 'selected' : '' }}>FY {{ $fy->year }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">IMPREST TYPE</label>
                <select name="request_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="recurrent" {{ request('request_type') === 'recurrent' ? 'selected' : '' }}>Recurrent</option>
                    <option value="capital" {{ request('request_type') === 'capital' ? 'selected' : '' }}>Capital</option>
                    <option value="line_ministry" {{ request('request_type') === 'line_ministry' ? 'selected' : '' }}>Line Ministry</option>
                </select>
            </div>

            <div class="col-6 col-md-4 col-xl-{{ $isTreasury ? '1' : '2' }}" @if($isTreasury) style="min-width: 118px;" @endif>
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">MONTH</label>
                <select name="month" class="form-select form-select-sm">
                    <option value="">All Months</option>
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ (string) request('month') === (string) $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-xl-1" style="min-width: 132px;">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">FROM DATE</label>
                <input type="date"
                       name="from_date"
                       class="form-control form-control-sm"
                       value="{{ request('from_date') }}"
                       title="Received From Date">
            </div>

            <div class="col-6 col-md-4 col-xl-1" style="min-width: 132px;">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">TO DATE</label>
                <input type="date"
                       name="to_date"
                       class="form-control form-control-sm"
                       value="{{ request('to_date') }}"
                       title="Received To Date">
            </div>

            <div class="col-12 col-md-4 col-xl d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-funnel-fill me-1"></i>Filter</button>
                <a href="{{ route('imprests.received') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Received Imprests Table -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 150px;">Reference No</th>
                        @if($isTreasury)
                            <th>Institution</th>
                        @endif
                        <th>Imprest Type &amp; Items</th>
                        <th style="width: 120px;">Month / FY</th>
                        <th style="width: 150px;">Cheque No &amp; Date</th>
                        <th style="width: 155px;">Receipt No &amp; Date</th>
                        <th class="text-end" style="width: 140px;">Requested Amount</th>
                        <th class="text-end" style="width: 155px;">Received Amount</th>
                        <th class="text-end" style="width: 110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receivedRequests as $req)
                        @php
                            $dist = $req->distributions->last();
                            $payRef = $dist?->payment_reference ?: $req->reference_no;
                            $chequeNo = $req->release_cheque_number ?: '-';
                            $chequeDate = $req->release_cheque_date ?: $dist?->released_at;
                            $receivedAmt = $dist ? (float) $dist->released_amount : $req->effective_approved_amount;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('imprests.show', $req) }}" class="fw-bold font-monospace text-decoration-none text-primary" style="font-size: 0.82rem;">
                                    {{ $payRef }}
                                </a>
                                @if($payRef !== $req->reference_no)
                                    <div class="text-muted font-monospace" style="font-size: 0.69rem;">Req: {{ $req->reference_no }}</div>
                                @endif
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    Approved {{ $req->release_approved_at ? $req->release_approved_at->format('d M Y') : ($req->approved_at ? $req->approved_at->format('d M Y') : '') }}
                                </div>
                            </td>
                            @if($isTreasury)
                                <td>
                                    <span class="badge bg-light text-dark border me-1">{{ $req->institution->head_no ?? $req->institution->vote_code }}</span>
                                    <span class="fw-semibold text-dark small">{{ $req->institution->name }}</span>
                                </td>
                            @endif
                            <td>
                                <span class="badge {{ $req->request_type_badge_class }} px-2 py-1" style="font-size: 0.73rem;">
                                    {{ $req->request_type_label }}
                                </span>
                                @if($req->items->isNotEmpty())
                                    <div class="mt-1 small text-dark">
                                        @foreach($req->items as $it)
                                            @php
                                                $itReceived = $it->approved_amount ?? $it->recommended_amount ?? $it->requested_amount;
                                            @endphp
                                            <div class="d-flex justify-content-between gap-2 text-muted" style="font-size: 0.74rem;">
                                                <span>&bull; {{ $it->item_name }}</span>
                                                <span class="font-monospace text-dark">LKR {{ number_format((float) $itReceived, 2) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-muted small mt-1">{{ \Illuminate\Support\Str::limit($req->description, 60) }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border fw-medium">{{ $req->month_name }}</span>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">FY {{ $req->financialYear->year }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.74rem;">
                                    <i class="bi bi-credit-card-2-front me-1 text-primary"></i>{{ $chequeNo }}
                                </span>
                                <div class="text-muted mt-1" style="font-size: 0.71rem;">
                                    <i class="bi bi-calendar-event me-1"></i>{{ $chequeDate ? \Carbon\Carbon::parse($chequeDate)->format('d M Y') : '-' }}
                                </div>
                            </td>
                            <td>
                                @if($req->receipt_number)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace" style="font-size: 0.74rem;">
                                        <i class="bi bi-receipt me-1"></i>{{ $req->receipt_number }}
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.71rem;">
                                        <i class="bi bi-calendar-check me-1"></i>{{ $req->received_date ? $req->received_date->format('d M Y') : '-' }}
                                    </div>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace text-muted" style="font-size: 0.82rem;">
                                LKR {{ number_format($req->requested_amount, 2) }}
                            </td>
                            <td class="text-end">
                                <div class="fw-bold font-monospace text-success" style="font-size: 0.9rem;">
                                    LKR {{ number_format($receivedAmt, 2) }}
                                </div>
                                <small class="text-success" style="font-size: 0.7rem;">
                                    <i class="bi bi-check-circle-fill me-1"></i>Received
                                </small>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('imprests.show', $req) }}" class="btn btn-outline-primary" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('imprests.voucher', $req) }}" target="_blank" class="btn btn-outline-success" title="Print Official Voucher">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isTreasury ? 9 : 8 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-wallet2 fs-1 d-block mb-2 text-secondary"></i>
                                <div>No confirmed received imprests recorded yet.</div>
                                <small class="d-block mt-1">Once Institute User enters the Receipt Number &amp; Received Date for a released imprest, it will be credited here.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3 pt-3 border-top">
            @if($receivedRequests->hasPages())
                {{ $receivedRequests->links() }}
            @else
                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.82rem;">
                    <span>Showing <strong class="text-dark">{{ $receivedRequests->total() }}</strong> received imprest {{ \Illuminate\Support\Str::plural('record', $receivedRequests->total()) }}</span>
                    <span class="badge bg-light text-muted border">Page 1 of 1</span>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const batchForm = document.getElementById('batchAckForm');
    if (!batchForm) return;

    const fmtLkr = (n) => 'LKR ' + Number(n || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const checkboxes = Array.from(document.querySelectorAll('.pending-receipt-checkbox'));
    const selectAll = document.getElementById('selectAllPendingReceipts');
    const bulkReceiptNo = document.getElementById('bulkReceiptNo');
    const bulkReceivedDate = document.getElementById('bulkReceivedDate');
    const applyBulkBtn = document.getElementById('applyBulkReceiptBtn');
    const countEl = document.getElementById('selectedReceiptCount');
    const totalEl = document.getElementById('selectedReceiptTotal');
    const batchSubmitBtn = document.getElementById('batchAckSubmitBtn');

    const singleForm = document.getElementById('singleAckForm');
    const singleReceiptInput = document.getElementById('singleAckReceiptNo');
    const singleDateInput = document.getElementById('singleAckReceivedDate');

    function syncReceiptSelection() {
        let count = 0;
        let total = 0;
        const defaultNo = bulkReceiptNo ? bulkReceiptNo.value.trim() : '';
        const defaultDate = bulkReceivedDate ? bulkReceivedDate.value : '';

        checkboxes.forEach(cb => {
            const id = cb.value;
            const row = cb.closest('tr');
            const checked = cb.checked;
            if (row) row.classList.toggle('is-selected', checked);

            if (checked) {
                const noInput = document.querySelector(`.row-receipt-no[data-row-id="${id}"]`);
                if (noInput && noInput.value.trim() === '' && defaultNo !== '') {
                    noInput.value = defaultNo;
                    noInput.classList.remove('is-invalid');
                }
                const dateInput = document.querySelector(`.row-received-date[data-row-id="${id}"]`);
                if (dateInput && dateInput.value.trim() === '' && defaultDate !== '') {
                    dateInput.value = defaultDate;
                    dateInput.classList.remove('is-invalid');
                }
                count++;
                total += parseFloat(cb.dataset.amount || '0');
            }
        });

        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && count === checkboxes.length;
        }
        if (countEl) countEl.textContent = String(count);
        if (totalEl) totalEl.textContent = fmtLkr(total);
        if (batchSubmitBtn) batchSubmitBtn.disabled = count === 0;
    }

    checkboxes.forEach(cb => cb.addEventListener('change', syncReceiptSelection));

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(cb => { cb.checked = this.checked; });
            syncReceiptSelection();
        });
    }

    if (applyBulkBtn) {
        applyBulkBtn.addEventListener('click', function () {
            const noVal = bulkReceiptNo ? bulkReceiptNo.value.trim() : '';
            const dateVal = bulkReceivedDate ? bulkReceivedDate.value : '';

            let targets = checkboxes.filter(cb => cb.checked);
            if (targets.length === 0) {
                checkboxes.forEach(cb => { cb.checked = true; });
                targets = checkboxes;
            }

            targets.forEach(cb => {
                const id = cb.value;
                if (noVal !== '') {
                    const noInput = document.querySelector(`.row-receipt-no[data-row-id="${id}"]`);
                    if (noInput) {
                        noInput.value = noVal;
                        noInput.classList.remove('is-invalid');
                    }
                }
                if (dateVal !== '') {
                    const dateInput = document.querySelector(`.row-received-date[data-row-id="${id}"]`);
                    if (dateInput) {
                        dateInput.value = dateVal;
                        dateInput.classList.remove('is-invalid');
                    }
                }
            });

            syncReceiptSelection();
        });
    }

    batchForm.addEventListener('submit', function (e) {
        const selected = checkboxes.filter(cb => cb.checked);
        if (selected.length === 0) {
            e.preventDefault();
            return;
        }

        const defaultNo = bulkReceiptNo ? bulkReceiptNo.value.trim() : '';
        const defaultDate = bulkReceivedDate ? bulkReceivedDate.value : '';
        let firstInvalid = null;

        selected.forEach(cb => {
            const id = cb.value;
            const noInput = document.querySelector(`.row-receipt-no[data-row-id="${id}"]`);
            const dateInput = document.querySelector(`.row-received-date[data-row-id="${id}"]`);

            if (noInput) {
                if (noInput.value.trim() === '' && defaultNo !== '') {
                    noInput.value = defaultNo;
                }
                const missingNo = noInput.value.trim() === '';
                noInput.classList.toggle('is-invalid', missingNo);
                if (missingNo && !firstInvalid) firstInvalid = noInput;
            }

            if (dateInput) {
                if (dateInput.value.trim() === '' && defaultDate !== '') {
                    dateInput.value = defaultDate;
                }
                const missingDate = dateInput.value.trim() === '';
                dateInput.classList.toggle('is-invalid', missingDate);
                if (missingDate && !firstInvalid) firstInvalid = dateInput;
            }
        });

        if (firstInvalid) {
            e.preventDefault();
            firstInvalid.focus();
        }
    });

    document.querySelectorAll('.single-ack-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.rowId;
            const url = this.dataset.ackUrl;
            const noInput = document.querySelector(`.row-receipt-no[data-row-id="${id}"]`);
            const dateInput = document.querySelector(`.row-received-date[data-row-id="${id}"]`);

            const receiptNo = noInput ? noInput.value.trim() : '';
            const receivedDate = dateInput ? dateInput.value.trim() : '';

            if (receiptNo === '') {
                if (noInput) {
                    noInput.classList.add('is-invalid');
                    noInput.focus();
                }
                return;
            }
            if (noInput) noInput.classList.remove('is-invalid');

            if (receivedDate === '') {
                if (dateInput) {
                    dateInput.classList.add('is-invalid');
                    dateInput.focus();
                }
                return;
            }
            if (dateInput) dateInput.classList.remove('is-invalid');

            if (singleForm && singleReceiptInput && singleDateInput) {
                singleForm.action = url;
                singleReceiptInput.value = receiptNo;
                singleDateInput.value = receivedDate;
                singleForm.submit();
            }
        });
    });

    syncReceiptSelection();
});
</script>
@endsection
