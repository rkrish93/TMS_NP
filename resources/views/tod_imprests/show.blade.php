@extends('layouts.app')

@section('title', 'TOD Imprest - ' . $todImprest->reference_no)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tod-imprests.index') }}" class="text-decoration-none">Imprest from TOD</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $todImprest->reference_no }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-bank2 text-primary me-2"></i>{{ $todImprest->reference_no }}
                </h4>
                <span class="badge {{ $todImprest->status_badge_class }} px-3 py-1 font-monospace" style="font-size: 0.8rem;">
                    {{ $todImprest->status_label }}
                </span>
            </div>
            <div class="text-muted mt-1" style="font-size: 0.85rem;">
                Requisition to General Treasury (TOD) &bull; Period: <strong>{{ $todImprest->month_name }} (FY {{ $todImprest->financialYear->year }})</strong> &bull; Vote: <strong>Vote {{ $todImprest->vote->number }}</strong>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> TOD Directory
            </a>
        </div>
    </div>

    <!-- Financial Fulfillment Progress Header Card -->
    <div class="gov-card p-4 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-3 border-end">
                <span class="text-muted fw-semibold d-block" style="font-size: 0.72rem;">REQUESTED FROM TOD</span>
                <h3 class="fw-bold text-dark mb-0 font-monospace">LKR {{ number_format($todImprest->requested_amount, 2) }}</h3>
                <small class="text-muted" style="font-size: 0.72rem;">Submitted on {{ $todImprest->submitted_at ? $todImprest->submitted_at->format('d M Y') : '-' }}</small>
            </div>

            <div class="col-md-3 border-end">
                <span class="text-muted fw-semibold d-block" style="font-size: 0.72rem;">TOTAL RECEIVED TO DATE</span>
                <h3 class="fw-bold text-success mb-0 font-monospace">LKR {{ number_format($todImprest->total_received_amount, 2) }}</h3>
                <small class="text-muted" style="font-size: 0.72rem;">{{ $todImprest->receipts->count() }} remittance installments</small>
            </div>

            <div class="col-md-3 border-end">
                <span class="text-muted fw-semibold d-block" style="font-size: 0.72rem;">BALANCE DUE / RECEIVABLE</span>
                <h3 class="fw-bold {{ $todImprest->balance_due > 0 ? 'text-warning' : 'text-muted' }} mb-0 font-monospace">
                    LKR {{ number_format($todImprest->balance_due, 2) }}
                </h3>
                <small class="text-muted" style="font-size: 0.72rem;">
                    {{ $todImprest->balance_due > 0 ? 'Awaiting further TOD release' : 'Fully satisfied' }}
                </small>
            </div>

            <div class="col-md-3 text-center">
                <span class="text-muted fw-semibold d-block mb-1" style="font-size: 0.72rem;">FULFILLMENT STATUS</span>
                <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                    <div class="progress flex-grow-1" style="height: 10px;">
                        <div class="progress-bar {{ $todImprest->fulfillment_percentage >= 100 ? 'bg-success' : 'bg-info' }}" 
                             role="progressbar" 
                             style="width: {{ $todImprest->fulfillment_percentage }}%" 
                             aria-valuenow="{{ $todImprest->fulfillment_percentage }}" 
                             aria-valuemin="0" 
                             aria-valuemax="100"></div>
                    </div>
                    <strong class="font-monospace fs-5 text-dark">{{ $todImprest->fulfillment_percentage }}%</strong>
                </div>
                <small class="text-muted" style="font-size: 0.7rem;">Central Treasury Liquidity Index</small>
            </div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="row g-4">
        <!-- Left: Requisition Details & Receipts Ledger -->
        <div class="col-lg-7">
            <!-- Requisition Profile Card -->
            <div class="gov-card p-4 mb-4">
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-file-earmark-ruled fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Requisition Parameters to National Treasury</h6>
                        <small class="text-muted">General Treasury requisition record</small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                        <tbody>
                            <tr>
                                <td class="text-muted fw-semibold" style="width: 190px;">Requisition No:</td>
                                <td class="font-monospace fw-bold text-primary">{{ $todImprest->reference_no }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Target Authority:</td>
                                <td class="fw-bold text-dark">
                                    Department of Treasury Operations (TOD) &bull; General Treasury, Colombo
                                </td>
                            </tr>
                            @if($todImprest->imprestType || $todImprest->imprestSubType)
                                <tr>
                                    <td class="text-muted fw-semibold">Classification / Type:</td>
                                    <td>
                                        @if($todImprest->imprestType)
                                            <span class="badge {{ $todImprest->imprestType->category_badge_class }} px-2 py-1">
                                                {{ $todImprest->imprestType->name }} ({{ $todImprest->imprestType->code }})
                                            </span>
                                        @endif
                                        @if($todImprest->imprestSubType)
                                            <span class="badge bg-light text-dark border px-2 py-1 ms-1 font-monospace">
                                                <i class="bi bi-tag me-1"></i>{{ $todImprest->imprestSubType->name }} ({{ $todImprest->imprestSubType->code }})
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-muted fw-semibold">Budget Vote:</td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-1">
                                        Vote {{ $todImprest->vote->number }}
                                    </span>
                                    <span class="text-muted ms-1" style="font-size: 0.8rem;">{{ $todImprest->vote->description }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Financial Head:</td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                        Head {{ $todImprest->financialHead->code }}
                                    </span>
                                    <span class="text-muted ms-1" style="font-size: 0.8rem;">{{ $todImprest->financialHead->description }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Period / Month:</td>
                                <td class="fw-semibold text-dark">
                                    {{ $todImprest->month_name }} &bull; Financial Year {{ $todImprest->financialYear->year }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Purpose &amp; Justification:</td>
                                <td class="text-dark bg-light p-2 rounded">
                                    {{ $todImprest->description ?: 'Provincial cash requirement submitted to General Treasury.' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Submitted Date:</td>
                                <td class="text-muted">
                                    {{ $todImprest->submitted_at ? $todImprest->submitted_at->format('d F Y') : '-' }}
                                    by {{ $todImprest->createdBy->name ?? 'Treasury Officer' }}
                                </td>
                            </tr>
                            @if($todImprest->remarks)
                                <tr>
                                    <td class="text-muted fw-semibold">Treasury Notes:</td>
                                    <td class="text-muted fst-italic">{{ $todImprest->remarks }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Imprest Receipts from TOD Table -->
            <div class="gov-card p-4">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-receipt fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Imprest Receipts from TOD</h6>
                            <small class="text-muted">Incoming remittances recorded from National Treasury</small>
                        </div>
                    </div>
                    <span class="badge bg-light text-dark border font-monospace">
                        {{ $todImprest->receipts->count() }} Remittance Records
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table gov-table mb-0 align-middle" style="font-size: 0.82rem;">
                        <thead>
                            <tr>
                                <th>Receipt / RTGS Ref</th>
                                <th>Received Date</th>
                                <th>Method &amp; Bank Account</th>
                                <th class="text-end">Received (LKR)</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($todImprest->receipts as $receipt)
                                <tr>
                                    <td>
                                        <span class="fw-bold font-monospace text-primary">{{ $receipt->reference_no }}</span>
                                        @if($receipt->remarks)
                                            <div class="text-muted text-truncate" style="max-width: 180px; font-size: 0.72rem;" title="{{ $receipt->remarks }}">
                                                {{ $receipt->remarks }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $receipt->received_at ? $receipt->received_at->format('d M Y') : '-' }}
                                        <div class="text-muted" style="font-size: 0.7rem;">
                                            By {{ $receipt->receivedBy->name ?? 'Treasury User' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark" style="font-size: 0.78rem;">
                                            {{ $receipt->receipt_method ?: 'CBSL RTGS Transfer' }}
                                        </div>
                                        <div class="text-muted font-monospace" style="font-size: 0.72rem;">
                                            {{ $receipt->bank_name ?: 'Bank of Ceylon' }} ({{ $receipt->account_number ?: '7040001234' }})
                                        </div>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-success" style="font-size: 0.88rem;">
                                        LKR {{ number_format($receipt->received_amount, 2) }}
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('tod-imprests.receipts.voucher', $receipt) }}" 
                                           target="_blank" 
                                           class="btn btn-sm btn-outline-secondary" 
                                           title="Print Official TOD Remittance Acknowledgment">
                                            <i class="bi bi-printer"></i> Voucher
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-clock-history fs-2 d-block mb-1 text-secondary"></i>
                                        <div>No remittances recorded from TOD for this requisition yet.</div>
                                        <small class="text-muted">Use the form on the right to record incoming funds when released by TOD.</small>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Record New TOD Imprest Receipt Form -->
        <div class="col-lg-5" id="record-receipt-section">
            <div class="gov-card p-4 h-100 d-flex flex-column border-start border-4 border-success">
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-cash-coin fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Record TOD Imprest Receipt</h6>
                        <small class="text-muted">Enter remittance released by General Treasury</small>
                    </div>
                </div>

                <div class="p-3 rounded-3 mb-3" style="background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%); color: white;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-light opacity-75 text-uppercase" style="font-size: 0.72rem;">Pending Balance from TOD</small>
                        <span class="badge bg-warning text-dark font-monospace" style="font-size: 0.7rem;">{{ $todImprest->status_label }}</span>
                    </div>
                    <h3 class="fw-bold text-warning mb-0 font-monospace">
                        LKR {{ number_format($todImprest->balance_due, 2) }}
                    </h3>
                    <small class="text-light opacity-75 mt-1 d-block" style="font-size: 0.72rem;">
                        Remaining to fulfill requisition of LKR {{ number_format($todImprest->requested_amount, 2) }}
                    </small>
                </div>

                <form action="{{ route('tod-imprests.receipts.store', $todImprest) }}" method="POST" class="flex-grow-1 d-flex flex-column justify-content-between">
                    @csrf

                    <div class="row g-3">
                        <!-- Received Amount -->
                        <div class="col-12">
                            <label for="received_amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Received Imprest Amount (LKR) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">LKR</span>
                                <input type="number" 
                                       step="0.01" 
                                       min="1" 
                                       name="received_amount" 
                                       id="received_amount" 
                                       class="form-control font-monospace fs-5 text-success fw-bold @error('received_amount') is-invalid @enderror" 
                                       value="{{ old('received_amount', $todImprest->balance_due > 0 ? $todImprest->balance_due : '') }}" 
                                       placeholder="0.00" 
                                       required>
                                @error('received_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Enter the exact amount credited by National Treasury (TOD).</small>
                        </div>

                        <!-- Date Received -->
                        <div class="col-md-6">
                            <label for="received_at" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Received Date <span class="text-danger">*</span>
                            </label>
                            <input type="date" 
                                   name="received_at" 
                                   id="received_at" 
                                   class="form-control form-control-sm @error('received_at') is-invalid @enderror" 
                                   value="{{ old('received_at', date('Y-m-d')) }}" 
                                   required>
                            @error('received_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Receipt / RTGS Ref -->
                        <div class="col-md-6">
                            <label for="reference_no" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Receipt / RTGS Ref
                            </label>
                            <input type="text" 
                                   name="reference_no" 
                                   id="reference_no" 
                                   class="form-control form-control-sm font-monospace @error('reference_no') is-invalid @enderror" 
                                   value="{{ old('reference_no') }}" 
                                   placeholder="e.g. TOD-REC/2026/0001">
                            @error('reference_no')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Receipt Method -->
                        <div class="col-12">
                            <label for="receipt_method" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Transfer / Remittance Method <span class="text-danger">*</span>
                            </label>
                            <select name="receipt_method" id="receipt_method" class="form-select form-select-sm" required>
                                <option value="CBSL RTGS Transfer" selected>Central Bank of Sri Lanka (CBSL) RTGS Transfer</option>
                                <option value="BOC Direct Treasury Credit">Bank of Ceylon Direct Treasury Settlement Credit</option>
                                <option value="Central Government Cheque">Central Government Treasury Cheque</option>
                                <option value="Direct Treasury Inflow">Direct General Treasury Inflow</option>
                            </select>
                        </div>

                        <!-- Receiving Bank & Account -->
                        <div class="col-md-6">
                            <label for="bank_name" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Receiving Bank <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="bank_name" 
                                   id="bank_name" 
                                   class="form-control form-control-sm" 
                                   value="{{ old('bank_name', 'Bank of Ceylon - Provincial Treasury Account') }}" 
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="account_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Treasury Account Number <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="account_number" 
                                   id="account_number" 
                                   class="form-control form-control-sm font-monospace" 
                                   value="{{ old('account_number', '7040001234') }}" 
                                   required>
                        </div>

                        <!-- Remarks -->
                        <div class="col-12">
                            <label for="remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Remittance Advice Notes / Remarks
                            </label>
                            <textarea name="remarks" 
                                      id="remarks" 
                                      rows="2" 
                                      class="form-control form-control-sm" 
                                      placeholder="e.g. Received per General Treasury RTGS advice reference no. 492023..."></textarea>
                        </div>
                    </div>

                    <div class="pt-4 mt-3 border-top">
                        <button type="submit" class="btn btn-success fw-bold w-100 py-2">
                            <i class="bi bi-check2-circle me-1"></i> Record Imprest Receipt from TOD
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
