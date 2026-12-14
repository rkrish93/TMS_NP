@extends('layouts.app')

@section('title', 'Imprest Request - ' . $imprest->reference_no)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('imprests.index') }}" class="text-decoration-none">Imprest Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $imprest->reference_no }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-cash-stack text-warning me-2"></i>{{ $imprest->reference_no }}
                </h4>
                <span class="badge {{ $imprest->status_badge_class }} px-3 py-1 font-monospace" style="font-size: 0.8rem;">
                    {{ $imprest->status_label }}
                </span>
            </div>
            <div class="text-muted mt-1" style="font-size: 0.85rem;">
                <strong>{{ $imprest->institution->name }}</strong> (Head {{ $imprest->institution->head_no ?? $imprest->institution->vote_code }}) |
                Period: <strong>{{ $imprest->month_name }} (FY {{ $imprest->financialYear->year }})</strong>
            </div>
        </div>
        <div class="d-flex gap-2">
            @if($imprest->isIssued())
                <a href="{{ route('imprests.voucher', $imprest) }}" target="_blank" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-printer me-1"></i> Print Treasury Voucher
                </a>
            @endif
            <a href="{{ route('imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Imprest Directory
            </a>
        </div>
    </div>

    <!-- 4-Stage Visual Progress Stepper -->
    <div class="gov-card p-4 mb-4">
        <div class="text-muted text-uppercase fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 1px;">
            <i class="bi bi-diagram-3 me-1"></i> 4-Stage Imprest Lifecycle Tracker
        </div>

        @php
            $isStep1Done = true;
            $isStep2Done = in_array($imprest->status, ['certified', 'verified', 'issued']);
            $isStep3Done = in_array($imprest->status, ['verified', 'issued']);
            $isStep4Done = $imprest->status === 'issued';
            $isRejected  = $imprest->status === 'rejected';
        @endphp

        <div class="row g-3 position-relative text-center">
            <!-- Step 1 -->
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100 {{ $isStep1Done ? 'bg-success-subtle border border-success' : 'bg-light border' }}">
                    <div class="rounded-circle {{ $isStep1Done ? 'bg-success text-white' : 'bg-secondary text-white' }} d-inline-flex align-items-center justify-content-center mb-2" style="width: 36px; height: 36px;">
                        <i class="bi {{ $isStep1Done ? 'bi-check-lg' : 'bi-1-circle' }} fs-5"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.82rem;">1. Requested by User</h6>
                    <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $imprest->createdBy->name ?? 'Institute User' }}</small>
                    <small class="text-success fw-semibold font-monospace" style="font-size: 0.7rem;">{{ $imprest->submitted_at ? \Carbon\Carbon::parse($imprest->submitted_at)->format('d M Y') : '' }}</small>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100 {{ $isStep2Done ? 'bg-success-subtle border border-success' : ($imprest->isSubmitted() ? 'bg-warning-subtle border border-warning' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep2Done ? 'bg-success text-white' : ($imprest->isSubmitted() ? 'bg-warning text-dark' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-2" style="width: 36px; height: 36px;">
                        <i class="bi {{ $isStep2Done ? 'bi-check-lg' : ($imprest->isSubmitted() ? 'bi-hourglass-split' : 'bi-2-circle') }} fs-5"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.82rem;">2. Institute Certified</h6>
                    @if($imprest->certifiedBy)
                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $imprest->certifiedBy->name }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.7rem;">{{ $imprest->certified_at ? $imprest->certified_at->format('d M Y, h:i A') : '' }}</small>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Pending Institute Admin</small>
                        <span class="badge bg-warning text-dark mt-1" style="font-size: 0.65rem;">Action Needed</span>
                    @endif
                </div>
            </div>

            <!-- Step 3 -->
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100 {{ $isStep3Done ? 'bg-success-subtle border border-success' : ($imprest->isCertified() ? 'bg-info-subtle border border-info' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep3Done ? 'bg-success text-white' : ($imprest->isCertified() ? 'bg-info text-white' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-2" style="width: 36px; height: 36px;">
                        <i class="bi {{ $isStep3Done ? 'bi-check-lg' : ($imprest->isCertified() ? 'bi-calculator' : 'bi-3-circle') }} fs-5"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.82rem;">3. Treasury Verified</h6>
                    @if($imprest->verifiedBy)
                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $imprest->verifiedBy->name }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.7rem;">{{ $imprest->verified_at ? $imprest->verified_at->format('d M Y, h:i A') : '' }}</small>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Treasury Availability Check</small>
                        @if($imprest->isCertified())
                            <span class="badge bg-info text-white mt-1" style="font-size: 0.65rem;">At Treasury</span>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Step 4 -->
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 h-100 {{ $isStep4Done ? 'bg-success-subtle border border-success' : ($imprest->isVerified() ? 'bg-primary-subtle border border-primary' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep4Done ? 'bg-success text-white' : ($imprest->isVerified() ? 'bg-primary text-white' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-2" style="width: 36px; height: 36px;">
                        <i class="bi {{ $isStep4Done ? 'bi-cash-coin' : ($imprest->isVerified() ? 'bi-check2-circle' : 'bi-4-circle') }} fs-5"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.82rem;">4. Treasury Issued</h6>
                    @if($imprest->approvedBy)
                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $imprest->approvedBy->name }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.7rem;">{{ $imprest->approved_at ? $imprest->approved_at->format('d M Y, h:i A') : '' }}</small>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Pending Treasury Admin</small>
                        @if($imprest->isVerified())
                            <span class="badge bg-primary text-white mt-1" style="font-size: 0.65rem;">Ready to Issue</span>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        @if($isRejected)
            <div class="alert alert-danger mt-3 mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-x-octagon-fill fs-5"></i>
                <div>
                    <strong>Request Rejected:</strong> {{ $imprest->rejection_reason }}
                    <small class="d-block text-muted">Rejected by {{ $imprest->rejectedBy->name ?? 'Authority' }} on {{ $imprest->rejected_at ? $imprest->rejected_at->format('d M Y, h:i A') : '' }}</small>
                </div>
            </div>
        @endif
    </div>

    <!-- Main Grid: Left Details & Right Actions -->
    <div class="row g-4">
        <!-- Left Column: Financial & Requisition Details -->
        <div class="col-lg-7">
            <!-- Card 1: Requisition Overview -->
            <div class="gov-card p-4 mb-4">
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-file-earmark-ruled fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Imprest Requisition Details</h6>
                        <small class="text-muted">Approved administrative and vote parameters</small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-borderless mb-0" style="font-size: 0.85rem;">
                        <tbody>
                            <tr>
                                <td class="text-muted fw-semibold" style="width: 200px;">Institution:</td>
                                <td class="fw-bold text-dark">
                                    {{ $imprest->institution->name }}
                                    <span class="badge bg-light text-dark border ms-1 font-monospace">{{ $imprest->institution->head_no ?? $imprest->institution->vote_code }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Settlement Bank Account:</td>
                                <td class="text-dark">
                                    <i class="bi bi-bank text-warning me-1"></i>{{ $imprest->institution->bank_name ?: 'Bank of Ceylon' }}
                                    <span class="font-monospace text-primary ms-1">({{ $imprest->institution->account_number ?: 'Pending Bank Details' }})</span>
                                </td>
                            </tr>
                            @if($imprest->request_type)
                                <tr>
                                    <td class="text-muted fw-semibold">Imprest Request Type:</td>
                                    <td>
                                        <span class="badge {{ $imprest->request_type_badge_class }} px-2 py-1">
                                            {{ $imprest->request_type_label }}
                                        </span>
                                    </td>
                                </tr>
                            @endif
                            @if($imprest->vote)
                                <tr>
                                    <td class="text-muted fw-semibold">Budget Vote:</td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-1">
                                            Vote {{ $imprest->vote->number }}
                                        </span>
                                        <span class="text-muted ms-1" style="font-size: 0.8rem;">{{ $imprest->vote->description }}</span>
                                    </td>
                                </tr>
                            @endif
                            @if($imprest->financialHead)
                                <tr>
                                    <td class="text-muted fw-semibold">Financial Head:</td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            Head {{ $imprest->financialHead->code }}
                                        </span>
                                        <span class="text-muted ms-1" style="font-size: 0.8rem;">{{ $imprest->financialHead->description }}</span>
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-muted fw-semibold">Period / Month:</td>
                                <td class="fw-semibold text-dark">
                                    {{ $imprest->month_name }} &bull; Financial Year {{ $imprest->financialYear->year }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Requested Amount:</td>
                                <td class="fw-bold text-primary font-monospace fs-5">
                                    LKR {{ number_format($imprest->requested_amount, 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Purpose &amp; Justification:</td>
                                <td class="text-dark bg-light p-2 rounded">
                                    {{ $imprest->description ?: 'Operational & maintenance recurrent imprest expenditure.' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Initiated By:</td>
                                <td class="text-muted">
                                    <i class="bi bi-person me-1"></i>{{ $imprest->createdBy->name ?? 'User' }}
                                    on {{ $imprest->created_at ? $imprest->created_at->format('d M Y, h:i A') : '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if($imprest->items->isNotEmpty())
                <!-- Card 1B: Itemized Requested Imprest Breakdown -->
                <div class="gov-card p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="bi bi-list-check fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Requested Imprest Items ({{ $imprest->request_type_label }})</h6>
                                <small class="text-muted">Itemized breakdown submitted for certification</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-dark border font-monospace">{{ $imprest->items->count() }} {{ \Illuminate\Support\Str::plural('Item', $imprest->items->count()) }}</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm gov-table mb-0 align-middle" style="font-size: 0.84rem;">
                            <thead>
                                <tr>
                                    <th style="width: 35px;">#</th>
                                    <th>Imprest Item</th>
                                    <th class="text-end">Available Balance</th>
                                    <th class="text-end">Requested Amount</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($imprest->items as $idx => $item)
                                    <tr>
                                        <td class="text-muted fw-semibold">{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $item->item_name }}</div>
                                            @if($item->object_code)
                                                <span class="badge bg-primary-subtle text-primary border font-monospace" style="font-size: 0.68rem;">Object {{ $item->object_code }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end font-monospace text-primary">
                                            LKR {{ number_format($item->available_balance, 2) }}
                                        </td>
                                        <td class="text-end font-monospace fw-bold text-success">
                                            LKR {{ number_format($item->requested_amount, 2) }}
                                        </td>
                                        <td class="text-muted small">{{ $item->remarks ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light border-top">
                                <tr>
                                    <td colspan="3" class="text-end fw-bold text-dark">Total Requested:</td>
                                    <td class="text-end font-monospace fw-bold text-success fs-6">
                                        LKR {{ number_format($imprest->requested_amount, 2) }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Card 2: Treasury Fund Availability Audit -->
            <div class="gov-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-speedometer fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Treasury Fund Availability Audit</h6>
                            <small class="text-muted">
                                @if($imprest->vote && $imprest->financialHead)
                                    Ledger balance computation for Vote {{ $imprest->vote->number }} / Head {{ $imprest->financialHead->code }}
                                @else
                                    Ledger balance computation for {{ $imprest->request_type_label }} Imprest Request
                                @endif
                            </small>
                        </div>
                    </div>
                    @if($evaluation['is_sufficient'])
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="bi bi-check-circle-fill me-1"></i>Sufficient Balance
                        </span>
                    @else
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Insufficient Balance
                        </span>
                    @endif
                </div>

                <!-- Financial Passbook Box -->
                <div class="p-3 rounded-3 mb-3" style="background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%); color: white;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-light opacity-75 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Net Available Allocation</small>
                        <span class="badge bg-warning text-dark font-monospace" style="font-size: 0.7rem;">FY {{ $imprest->financialYear->year }}</span>
                    </div>
                    <h3 class="fw-bold text-warning mb-1">
                        LKR {{ number_format($evaluation['available_balance'], 2) }}
                    </h3>
                    <small class="text-light opacity-75 d-block" style="font-size: 0.75rem;">
                        Balance available before this imprest release
                    </small>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm gov-table mb-0" style="font-size: 0.82rem;">
                        <tbody>
                            <tr>
                                <td class="text-muted">Total Approved Allocation Distributed to Institution:</td>
                                <td class="text-end fw-bold font-monospace">LKR {{ number_format($evaluation['total_distributed'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Total Imprests Previously Issued:</td>
                                <td class="text-end fw-semibold text-danger font-monospace">- LKR {{ number_format($evaluation['total_issued'], 2) }}</td>
                            </tr>
                            <tr class="table-light">
                                <td class="fw-bold">Available Balance for Disbursement:</td>
                                <td class="text-end fw-bold text-success font-monospace">LKR {{ number_format($evaluation['available_balance'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Current Requested Imprest Amount:</td>
                                <td class="text-end fw-bold text-primary font-monospace">LKR {{ number_format($imprest->requested_amount, 2) }}</td>
                            </tr>
                            <tr class="{{ $evaluation['variance'] >= 0 ? 'bg-success-subtle' : 'bg-danger-subtle' }}">
                                <td class="fw-bold">
                                    {{ $evaluation['variance'] >= 0 ? 'Surplus Balance Remaining After Release:' : 'Deficit / Shortfall:' }}
                                </td>
                                <td class="text-end fw-bold font-monospace {{ $evaluation['variance'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    LKR {{ number_format(abs($evaluation['variance']), 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card 3: Prior Issued Imprests History -->
            @if($evaluation['prior_issued']->count() > 0)
                <div class="gov-card p-4">
                    <h6 class="fw-bold text-dark mb-3" style="font-size: 0.88rem;">
                        <i class="bi bi-clock-history me-1 text-primary"></i>Prior Imprests Disbursed in FY {{ $imprest->financialYear->year }}
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-sm gov-table mb-0" style="font-size: 0.78rem;">
                            <thead>
                                <tr>
                                    <th>Payment Ref</th>
                                    <th>Month</th>
                                    <th>Released Date</th>
                                    <th class="text-end">Amount (LKR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($evaluation['prior_issued'] as $pi)
                                    <tr>
                                        <td class="font-monospace fw-bold">{{ $pi->payment_reference }}</td>
                                        <td>{{ $pi->imprestRequest->month_name ?? '-' }}</td>
                                        <td>{{ $pi->released_at ? $pi->released_at->format('d M Y') : '-' }}</td>
                                        <td class="text-end font-monospace fw-semibold">{{ number_format($pi->released_amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Column: Interactive Workflow Actions & Form -->
        <div class="col-lg-5">
            <!-- Stage 1 Status Note -->
            @if($imprest->isSubmitted())
                <div class="gov-card p-4 mb-4 border-start border-4 border-warning" id="certify-section">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-pencil-check fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Stage 2: Institute Admin Certification</h6>
                            <small class="text-muted">Official endorsement and forwarding to Treasury</small>
                        </div>
                    </div>

                    @if($user->isInstituteAdmin() || $user->isTreasuryAdmin())
                        <p class="text-muted mb-3" style="font-size: 0.82rem;">
                            As Institute Administrative Head, verify that this requisition aligns with the departmental procurement and operational plan before forwarding to Northern Provincial Treasury.
                        </p>

                        <form action="{{ route('imprests.certify', $imprest) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="certifier_remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Administrative Certification Remarks <span class="text-muted">(Optional)</span>
                                </label>
                                <textarea name="certifier_remarks" 
                                          id="certifier_remarks" 
                                          rows="3" 
                                          class="form-control" 
                                          placeholder="e.g. Certified and verified against approved monthly expenditure plan. Recommended for release."></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-warning text-dark fw-bold w-100">
                                    <i class="bi bi-patch-check-fill me-1"></i> Certify &amp; Forward to Treasury
                                </button>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                    <i class="bi bi-x-circle"></i> Reject
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-warning py-3 mb-0" style="font-size: 0.82rem;">
                            <i class="bi bi-hourglass-split me-1"></i>
                            <strong>Awaiting Certification:</strong> This request has been submitted by the institute user and is currently waiting for certification by the <strong>Institute Administrator</strong>.
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stage 2 Status Note: Treasury User Check -->
            @if($imprest->isCertified())
                <div class="gov-card p-4 mb-4 border-start border-4 border-info" id="verify-section">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-calculator fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Stage 3: Treasury Availability Verification</h6>
                            <small class="text-muted">Treasury User audit and recommendation to Admin</small>
                        </div>
                    </div>

                    <div class="alert alert-light border p-2 mb-3" style="font-size: 0.8rem;">
                        <strong>Institute Certification:</strong>
                        <div class="text-muted fst-italic">"{{ $imprest->certifier_remarks ?: 'Certified by Institute Admin.' }}"</div>
                        <small class="text-muted mt-1 d-block">By: {{ $imprest->certifiedBy->name ?? 'Admin' }} on {{ $imprest->certified_at ? $imprest->certified_at->format('d M Y, h:i A') : '' }}</small>
                    </div>

                    @if($user->isTreasuryUser() || $user->isTreasuryAdmin())
                        <form action="{{ route('imprests.verify', $imprest) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="recommended_amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Recommended Imprest Amount (LKR) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold">LKR</span>
                                    <input type="number" 
                                           step="0.01" 
                                           min="0" 
                                           name="recommended_amount" 
                                           id="recommended_amount" 
                                           class="form-control font-monospace fw-bold" 
                                           value="{{ old('recommended_amount', $evaluation['recommended_amount']) }}" 
                                           required>
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">Available Balance: LKR {{ number_format($evaluation['available_balance'], 2) }}</small>
                            </div>

                            <div class="mb-3">
                                <label for="verifier_remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Treasury Verification Remarks &amp; Finding <span class="text-danger">*</span>
                                </label>
                                <textarea name="verifier_remarks" 
                                          id="verifier_remarks" 
                                          rows="3" 
                                          class="form-control" 
                                          placeholder="State findings on allocation availability, past imprest settlement status, and justification..." 
                                          required>{{ old('verifier_remarks', $evaluation['is_sufficient'] ? 'Allocation verified against Treasury ledger' . ($imprest->vote ? ' under Vote ' . $imprest->vote->number : '') . '. Adequate uncommitted balance available. Recommended in full for Treasury Admin issue.' : 'Warning: Requested amount exceeds available balance. Recommend partial disbursement.') }}</textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-info text-white fw-bold w-100">
                                    <i class="bi bi-check2-circle me-1"></i> Verify &amp; Forward to Treasury Admin
                                </button>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                    <i class="bi bi-x-circle"></i> Reject
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-info py-3 mb-0" style="font-size: 0.82rem;">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>At Treasury:</strong> Certified by Institute Admin. Currently undergoing fund availability audit by <strong>Northern Provincial Treasury Officers</strong>.
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stage 3 Status Note: Treasury Admin Issue -->
            @if($imprest->isVerified())
                <div class="gov-card p-4 mb-4 border-start border-4 border-primary" id="issue-section">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-shield-check fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Stage 4: Treasury Admin Issuance</h6>
                            <small class="text-muted">Executive authorization &amp; bank settlement</small>
                        </div>
                    </div>

                    <div class="alert alert-light border p-2 mb-3" style="font-size: 0.8rem;">
                        <strong>Treasury Verification Finding:</strong>
                        <div class="text-muted fst-italic">"{{ $imprest->verifier_remarks }}"</div>
                        <div class="mt-1 d-flex justify-content-between text-muted" style="font-size: 0.72rem;">
                            <span>By: {{ $imprest->verifiedBy->name ?? 'Treasury User' }}</span>
                            <strong class="text-primary font-monospace">Recommended: LKR {{ number_format($imprest->recommended_amount, 2) }}</strong>
                        </div>
                    </div>

                    @if($user->isTreasuryAdmin())
                        <form action="{{ route('imprests.issue', $imprest) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="released_amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Final Released Amount (LKR) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold">LKR</span>
                                    <input type="number" 
                                           step="0.01" 
                                           min="1" 
                                           name="released_amount" 
                                           id="released_amount" 
                                           class="form-control font-monospace fs-5 text-success fw-bold" 
                                           value="{{ old('released_amount', $imprest->recommended_amount ?? $imprest->requested_amount) }}" 
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="payment_method" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Payment / Transfer Method <span class="text-danger">*</span>
                                </label>
                                <select name="payment_method" id="payment_method" class="form-select form-select-sm" required>
                                    <option value="Electronic Fund Transfer (EFT)" selected>Electronic Fund Transfer (EFT / SLIPS)</option>
                                    <option value="Treasury Cheque">Treasury Government Cheque</option>
                                    <option value="Direct Bank Transfer">Direct Bank Settlement</option>
                                </select>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label for="bank_name" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Destination Bank <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="bank_name" id="bank_name" class="form-control form-control-sm" value="{{ old('bank_name', $imprest->institution->bank_name ?: 'Bank of Ceylon') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="account_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Account Number <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="account_number" id="account_number" class="form-control form-control-sm font-monospace" value="{{ old('account_number', $imprest->institution->account_number ?: '7040001234') }}" required>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label for="payment_reference" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Payment Reference / Voucher
                                    </label>
                                    <input type="text" name="payment_reference" id="payment_reference" class="form-control form-control-sm font-monospace" value="{{ old('payment_reference', 'IMP-PAY/' . $imprest->financialYear->year . '/' . str_pad($imprest->id, 4, '0', STR_PAD_LEFT)) }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="released_at" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Disbursement Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" name="released_at" id="released_at" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="admin_remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Treasury Admin Remarks
                                </label>
                                <textarea name="admin_remarks" id="admin_remarks" rows="2" class="form-control form-control-sm" placeholder="e.g. Sanctioned and disbursed from Provincial Treasury Main Account."></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success fw-bold w-100 py-2">
                                    <i class="bi bi-cash-stack me-1"></i> Issue Imprest &amp; Authorize Payment
                                </button>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-primary py-3 mb-0" style="font-size: 0.82rem;">
                            <i class="bi bi-clock-history me-1"></i>
                            <strong>Verified &amp; Ready for Issuance:</strong> Fund availability has been confirmed. Awaiting final executive authorization by the <strong>Provincial Treasury Administrator</strong>.
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stage 4 Completed: Disbursed Voucher Summary Card -->
            @if($imprest->isIssued())
                <div class="gov-card p-4 mb-4 border-start border-4 border-success">
                    <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="bi bi-check2-all fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Imprest Disbursed</h6>
                                <small class="text-muted">Settled by Treasury Administration</small>
                            </div>
                        </div>
                        <a href="{{ route('imprests.voucher', $imprest) }}" target="_blank" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-printer me-1"></i> Voucher
                        </a>
                    </div>

                    @php $dist = $imprest->distributions->last(); @endphp
                    @if($dist)
                        <div class="p-3 rounded-3 text-white mb-3" style="background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-light opacity-75">SETTLEMENT VOUCHER</small>
                                <span class="badge bg-success font-monospace">{{ $dist->payment_reference }}</span>
                            </div>
                            <h3 class="fw-bold text-warning mb-2">
                                LKR {{ number_format($dist->released_amount, 2) }}
                            </h3>
                            <div class="d-flex justify-content-between align-items-end pt-2 border-top border-secondary border-opacity-25" style="font-size: 0.75rem;">
                                <div>
                                    <div class="text-light opacity-75">Bank &amp; Account:</div>
                                    <div class="fw-semibold">{{ $dist->bank_name }} - {{ $dist->account_number }}</div>
                                </div>
                                <div class="text-end">
                                    <div class="text-light opacity-75">Disbursed Date:</div>
                                    <div class="fw-semibold">{{ $dist->released_at ? $dist->released_at->format('d M Y') : '-' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="text-muted" style="font-size: 0.8rem;">
                            <div><i class="bi bi-credit-card me-1 text-primary"></i>Method: <strong>{{ $dist->payment_method }}</strong></div>
                            <div><i class="bi bi-person-check me-1 text-success"></i>Issued By: <strong>{{ $imprest->approvedBy->name ?? 'Treasury Admin' }}</strong> on {{ $imprest->approved_at ? $imprest->approved_at->format('d M Y, h:i A') : '' }}</div>
                            @if($imprest->admin_remarks)
                                <div class="mt-1 bg-light p-2 rounded fst-italic">"{{ $imprest->admin_remarks }}"</div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <!-- Complete Approval History & Audit Trail Timeline -->
            <div class="gov-card p-4">
                <h6 class="fw-bold text-dark mb-3" style="font-size: 0.88rem;">
                    <i class="bi bi-clock-history me-1 text-primary"></i>Audit &amp; Workflow History
                </h6>

                @if($approvalHistory->count() > 0)
                    <div class="timeline" style="border-left: 2px solid #e2e8f0; margin-left: 10px; padding-left: 15px;">
                        @foreach($approvalHistory as $item)
                            <div class="mb-3 position-relative">
                                <span class="position-absolute" style="left: -21px; top: 2px; width: 10px; height: 10px; border-radius: 50%; background: #0e2942;"></span>
                                <div class="fw-semibold text-dark" style="font-size: 0.82rem;">
                                    {{ strtoupper($item->action) }} &bull; {{ $item->approver->name ?? 'System' }}
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    {{ $item->acted_at ? \Carbon\Carbon::parse($item->acted_at)->format('d M Y, h:i A') : '' }}
                                </div>
                                @if($item->comment)
                                    <div class="text-dark bg-light p-2 rounded mt-1" style="font-size: 0.78rem;">
                                        {{ $item->comment }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted text-center py-3" style="font-size: 0.8rem;">
                        No audit history recorded yet.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('imprests.reject', $imprest) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-danger" id="rejectModalLabel">
                        <i class="bi bi-x-octagon-fill me-1"></i> Reject Imprest Request
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-2" style="font-size: 0.85rem;">
                        Please provide the official reason for rejecting imprest request <strong>{{ $imprest->reference_no }}</strong>. This will be recorded in the Treasury audit log.
                    </p>
                    <div class="mb-2">
                        <label for="rejection_reason" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                            Reason for Rejection <span class="text-danger">*</span>
                        </label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="3" class="form-control" placeholder="Specify why this requisition cannot be approved (e.g. insufficient justification, allocation ceiling reached)..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
