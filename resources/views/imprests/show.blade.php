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
        <div class="d-flex gap-2 flex-wrap">
            @if($imprest->isCertifiedOrBeyond() && !$user->isTreasuryAdmin())
                <a href="{{ route('imprests.print', $imprest) }}" target="_blank" class="btn btn-outline-primary btn-sm fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Print / PDF Request
                </a>
            @endif
            @if($imprest->isIssued() || $imprest->isReleasedPendingReceipt())
                <a href="{{ route('imprests.voucher', $imprest) }}" target="_blank" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-printer me-1"></i> Print Treasury Voucher
                </a>
            @endif
            <a href="{{ route('imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Imprest Directory
            </a>
        </div>
    </div>

    <!-- 6-Stage Visual Progress Stepper -->
    <div class="gov-card p-4 mb-4">
        <div class="text-muted text-uppercase fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 1px;">
            <i class="bi bi-diagram-3 me-1"></i> Imprest Approval &amp; Release Lifecycle Tracker
        </div>

        @php
            $isStep1Done = true;
            $isStep2Done = in_array($imprest->status, ['certified', 'verified', 'ready_to_release', 'pending_release_approval', 'released', 'issued', 'approved']);
            $isStep3Done = in_array($imprest->status, ['verified', 'ready_to_release', 'pending_release_approval', 'released', 'issued', 'approved']);
            $isStep4Done = in_array($imprest->status, ['ready_to_release', 'pending_release_approval', 'released', 'issued', 'approved']);
            $isStep5Done = in_array($imprest->status, ['pending_release_approval', 'released', 'issued', 'approved']);
            $isStep6Done = in_array($imprest->status, ['issued', 'approved']);
            $isRejected  = $imprest->status === 'rejected';
        @endphp

        <div class="row g-2 position-relative text-center">
            <!-- Step 1 -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 rounded-3 h-100 {{ $isStep1Done ? 'bg-success-subtle border border-success' : 'bg-light border' }}">
                    <div class="rounded-circle {{ $isStep1Done ? 'bg-success text-white' : 'bg-secondary text-white' }} d-inline-flex align-items-center justify-content-center mb-1" style="width: 32px; height: 32px;">
                        <i class="bi {{ $isStep1Done ? 'bi-check-lg' : 'bi-1-circle' }}"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.76rem;">1. Requested</h6>
                    <small class="text-muted d-block text-truncate" style="font-size: 0.69rem;">{{ $imprest->createdBy->name ?? 'Institute User' }}</small>
                    <small class="text-success fw-semibold font-monospace" style="font-size: 0.66rem;">{{ $imprest->submitted_at ? \Carbon\Carbon::parse($imprest->submitted_at)->format('d M Y') : '' }}</small>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 rounded-3 h-100 {{ $isStep2Done ? 'bg-success-subtle border border-success' : ($imprest->isSubmitted() ? 'bg-warning-subtle border border-warning' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep2Done ? 'bg-success text-white' : ($imprest->isSubmitted() ? 'bg-warning text-dark' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-1" style="width: 32px; height: 32px;">
                        <i class="bi {{ $isStep2Done ? 'bi-check-lg' : ($imprest->isSubmitted() ? 'bi-hourglass-split' : 'bi-2-circle') }}"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.76rem;">2. Certified</h6>
                    @if($imprest->certifiedBy)
                        <small class="text-muted d-block text-truncate" style="font-size: 0.69rem;">{{ $imprest->certifiedBy->name }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.66rem;">{{ $imprest->certified_at ? $imprest->certified_at->format('d M Y') : '' }}</small>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.69rem;">Institute Admin</small>
                        @if($imprest->isSubmitted())
                            <span class="badge bg-warning text-dark mt-1" style="font-size: 0.62rem;">Pending</span>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Step 3 -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 rounded-3 h-100 {{ $isStep3Done ? 'bg-success-subtle border border-success' : ($imprest->isCertified() ? 'bg-info-subtle border border-info' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep3Done ? 'bg-success text-white' : ($imprest->isCertified() ? 'bg-info text-white' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-1" style="width: 32px; height: 32px;">
                        <i class="bi {{ $isStep3Done ? 'bi-check-lg' : ($imprest->isCertified() ? 'bi-calculator' : 'bi-3-circle') }}"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.76rem;">3. Verified</h6>
                    @if($imprest->verifiedBy)
                        <small class="text-muted d-block text-truncate" style="font-size: 0.69rem;">{{ $imprest->verifiedBy->name }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.66rem;">{{ $imprest->verified_at ? $imprest->verified_at->format('d M Y') : '' }}</small>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.69rem;">Treasury User</small>
                        @if($imprest->isCertified())
                            <span class="badge bg-info text-white mt-1" style="font-size: 0.62rem;">At Treasury</span>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Step 4 -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 rounded-3 h-100 {{ $isStep4Done ? 'bg-success-subtle border border-success' : ($imprest->isVerified() ? 'bg-primary-subtle border border-primary' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep4Done ? 'bg-success text-white' : ($imprest->isVerified() ? 'bg-primary text-white' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-1" style="width: 32px; height: 32px;">
                        <i class="bi {{ $isStep4Done ? 'bi-check-lg' : ($imprest->isVerified() ? 'bi-list-check' : 'bi-4-circle') }}"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.76rem;">4. Ready to Release</h6>
                    @if($isStep4Done && $imprest->approvedBy)
                        <small class="text-muted d-block text-truncate" style="font-size: 0.69rem;">{{ $imprest->approvedBy->name }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.66rem;">{{ $imprest->approved_at ? $imprest->approved_at->format('d M Y') : '' }}</small>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.69rem;">Treasury Admin</small>
                        @if($imprest->isVerified())
                            <span class="badge bg-primary text-white mt-1" style="font-size: 0.62rem;">Approval Needed</span>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Step 5 -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 rounded-3 h-100 {{ $isStep5Done ? 'bg-success-subtle border border-success' : ($imprest->isReadyToRelease() ? 'bg-info-subtle border border-info' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep5Done ? 'bg-success text-white' : ($imprest->isReadyToRelease() ? 'bg-info text-white' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-1" style="width: 32px; height: 32px;">
                        <i class="bi {{ $isStep5Done ? 'bi-check-lg' : ($imprest->isReadyToRelease() ? 'bi-credit-card-2-front' : 'bi-5-circle') }}"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.76rem;">5. Cheque Submitted</h6>
                    @if($imprest->releaseSubmittedBy)
                        <small class="text-muted d-block text-truncate" style="font-size: 0.69rem;">{{ $imprest->release_cheque_number }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.66rem;">{{ $imprest->release_cheque_date ? $imprest->release_cheque_date->format('d M Y') : '' }}</small>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.69rem;">Treasury User</small>
                        @if($imprest->isReadyToRelease())
                            <span class="badge bg-info text-white mt-1" style="font-size: 0.62rem;">Enter Cheque</span>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Step 6 -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="p-2 rounded-3 h-100 {{ $isStep6Done ? 'bg-success-subtle border border-success' : (($imprest->isPendingReleaseApproval() || $imprest->isReleasedPendingReceipt()) ? 'bg-warning-subtle border border-warning' : 'bg-light border') }}">
                    <div class="rounded-circle {{ $isStep6Done ? 'bg-success text-white' : (($imprest->isPendingReleaseApproval() || $imprest->isReleasedPendingReceipt()) ? 'bg-warning text-dark' : 'bg-secondary text-white') }} d-inline-flex align-items-center justify-content-center mb-1" style="width: 32px; height: 32px;">
                        <i class="bi {{ $isStep6Done ? 'bi-cash-coin' : ($imprest->isReleasedPendingReceipt() ? 'bi-receipt-cutoff' : ($imprest->isPendingReleaseApproval() ? 'bi-patch-check' : 'bi-6-circle')) }}"></i>
                    </div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.76rem;">6. Released &amp; Received</h6>
                    @if($isStep6Done)
                        <small class="text-muted d-block text-truncate" style="font-size: 0.69rem;">{{ $imprest->receipt_number ?: ($imprest->releaseApprovedBy->name ?? $imprest->approvedBy->name ?? 'Received') }}</small>
                        <small class="text-success fw-semibold font-monospace" style="font-size: 0.66rem;">{{ ($imprest->received_date ?? $imprest->release_approved_at ?? $imprest->approved_at)?->format('d M Y') }}</small>
                    @elseif($imprest->isReleasedPendingReceipt())
                        <small class="text-muted d-block" style="font-size: 0.69rem;">Institute User</small>
                        <span class="badge bg-warning text-dark mt-1" style="font-size: 0.62rem;">Enter Receipt</span>
                    @else
                        <small class="text-muted d-block" style="font-size: 0.69rem;">Treasury Admin</small>
                        @if($imprest->isPendingReleaseApproval())
                            <span class="badge bg-warning text-dark mt-1" style="font-size: 0.62rem;">Approve Release</span>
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
                                </td>
                            </tr>
                            @if($imprest->institution->head_no ?? $imprest->institution->vote_code)
                                <tr>
                                    <td class="text-muted fw-semibold">Financial Head:</td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                            Head {{ $imprest->institution->head_no ?? $imprest->institution->vote_code }}
                                        </span>
                                        <span class="text-muted ms-1" style="font-size: 0.8rem;">{{ $imprest->institution->name }}</span>
                                    </td>
                                </tr>
                            @endif
                            {{-- <tr>
                                <td class="text-muted fw-semibold">Settlement Bank Account:</td>
                                <td class="text-dark">
                                    <i class="bi bi-bank text-warning me-1"></i>{{ $imprest->institution->bank_name ?: 'Bank of Ceylon' }}
                                    <span class="font-monospace text-primary ms-1">({{ $imprest->institution->account_number ?: 'Pending Bank Details' }})</span>
                                </td>
                            </tr> --}}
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
                            @if($imprest->items->isEmpty() && $imprest->vote)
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
                            <tr>
                                <td class="text-muted fw-semibold">Period / Month:</td>
                                <td class="fw-semibold text-success">
                                    {{ $imprest->month_name }} &bull; (FY {{ $imprest->financialYear->year }})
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

            <style>
                .imprest-item-trigger {
                    cursor: pointer;
                    transition: background-color 0.15s ease;
                }
                .imprest-item-trigger:hover {
                    background-color: #f8fafc !important;
                }
                .imprest-item-trigger[aria-expanded="true"] {
                    background-color: #f1f5f9 !important;
                }
                .imprest-item-trigger .item-chevron {
                    display: inline-block;
                    transition: transform 0.2s ease;
                }
                .imprest-item-trigger[aria-expanded="true"] .item-chevron {
                    transform: rotate(180deg);
                    color: #0e2942 !important;
                }
                .imprest-item-detail-row > td {
                    padding: 0 !important;
                    border-top: 0 !important;
                    background: #f8fafc;
                }
                /* Formal Accounting Ledger Sheet */
                .acct-sheet {
                    background: #ffffff;
                    border: 1px solid #cbd5e1;
                    border-top: 3px solid #0e2942;
                    border-radius: 4px;
                    overflow: hidden;
                }
                .acct-sheet-header {
                    background: #f8fafc;
                    border-bottom: 1px solid #cbd5e1;
                    padding: 0.55rem 0.9rem;
                }
                .acct-ledger-table {
                    width: 100%;
                    margin-bottom: 0;
                    border-collapse: collapse;
                    font-size: 0.8rem;
                }
                .acct-ledger-table thead th {
                    background: #ffffff;
                    color: #334155;
                    font-size: 0.67rem;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.6px;
                    padding: 0.45rem 0.9rem;
                    border-bottom: 2px solid #0e2942;
                }
                .acct-ledger-table tbody td {
                    padding: 0.42rem 0.9rem;
                    border-bottom: 1px solid #eef2f6;
                    color: #1e293b;
                    vertical-align: middle;
                }
                .acct-ledger-table .acct-section-row td {
                    background: #f8fafc;
                    color: #0e2942;
                    font-size: 0.68rem;
                    font-weight: 700;
                    text-transform: uppercase;
                    letter-spacing: 0.55px;
                    padding: 0.35rem 0.9rem;
                    border-top: 1px solid #cbd5e1;
                    border-bottom: 1px solid #cbd5e1;
                }
                .acct-ledger-table .acct-amt {
                    text-align: right;
                    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                    font-variant-numeric: tabular-nums;
                    white-space: nowrap;
                    width: 190px;
                }
                .acct-ledger-table .acct-subtotal-row td {
                    font-weight: 700;
                    background: #fcfdff;
                    border-top: 1px solid #475569;
                    border-bottom: 3px double #0e2942;
                    color: #0f172a;
                    padding-top: 0.5rem;
                    padding-bottom: 0.5rem;
                }
                .acct-ledger-table .acct-deduct {
                    color: #991b1b;
                }
                .acct-tag-pass {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.25rem;
                    font-size: 0.67rem;
                    font-weight: 700;
                    letter-spacing: 0.2px;
                    color: #166534;
                    background: #ffffff;
                    border: 1px solid #86efac;
                    border-radius: 3px;
                    padding: 0.12rem 0.45rem;
                }
                .acct-tag-warn {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.25rem;
                    font-size: 0.67rem;
                    font-weight: 700;
                    letter-spacing: 0.2px;
                    color: #991b1b;
                    background: #fef2f2;
                    border: 1px solid #fca5a5;
                    border-radius: 3px;
                    padding: 0.12rem 0.45rem;
                }
                .item-adjust-input {
                    min-width: 130px;
                    max-width: 155px;
                    border-color: #94a3b8;
                    background: #ffffff;
                }
                .item-adjust-input:focus {
                    border-color: #0e2942;
                    box-shadow: 0 0 0 0.15rem rgba(14, 41, 66, 0.15);
                }
            </style>

            @php
                $instHeadNo = $imprest->institution->head_no ?? $imprest->institution->vote_code;
                $remMonths = $evaluation['remaining_months'] ?? max(1, 13 - (int) ($imprest->month ?: date('n')));
                $isTreasuryViewer = $user->isTreasuryUser() || $user->isTreasuryAdmin();
                $canTreasuryUserAdjust = $imprest->isCertified() && $user->canVerifyImprest() && $imprest->items->isNotEmpty();
                $canTreasuryAdminAdjust = $imprest->isVerified() && $user->isTreasuryAdmin() && $imprest->items->isNotEmpty();
                $canAdjustItems = $canTreasuryUserAdjust || $canTreasuryAdminAdjust;
                $hasItemApprovals = $imprest->items->contains(fn($it) => $it->approved_amount !== null);
                $hasItemRecommendations = $imprest->items->contains(fn($it) => $it->recommended_amount !== null);
                $showRecommendedCol = $canAdjustItems || $hasItemRecommendations || $hasItemApprovals;
                $isWithinLimit = $evaluation['is_within_monthly_limit'] ?? true;
                $auditsByItemId = collect($evaluation['item_audits'] ?? [])->keyBy('item_id');
                $initialTotalRecommended = $imprest->items->isNotEmpty()
                    ? (float) $imprest->items->sum(fn($it) => $it->approved_amount !== null
                        ? (float) $it->approved_amount
                        : ($it->recommended_amount !== null ? (float) $it->recommended_amount : (float) $it->requested_amount))
                    : (float) ($imprest->approved_amount ?? $imprest->recommended_amount ?? $evaluation['recommended_amount'] ?? $imprest->requested_amount);
            @endphp

            @if($imprest->items->isNotEmpty())
                <!-- Card 1B: Formal Accounting Schedule of Requested Imprest Items -->
                <div class="gov-card p-4 mb-4">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-2 pb-3 mb-3 border-bottom">
                        <div class="d-flex align-items-start gap-2 flex-grow-1" style="min-width: 0;">
                            <div class="rounded-circle bg-light border text-dark d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                <i class="bi bi-journal-text fs-5" style="color: #0e2942;"></i>
                            </div>
                            <div style="min-width: 0;">
                                <h6 class="fw-bold text-dark mb-0">Requested Imprest Items ({{ $imprest->request_type_label }})</h6>
                                <small class="text-muted d-block">
                                    @if($canTreasuryAdminAdjust)
                                        Click any item to inspect its accounting schedule; adjust approved item amounts below before adding to Ready to Release list.
                                    @elseif($canTreasuryUserAdjust)
                                        Click any item to inspect its accounting schedule &amp; monthly limit; adjust individual amounts below before verifying.
                                    @elseif($isTreasuryViewer)
                                        Click any item to inspect its accounting schedule &amp; monthly limit check
                                    @else
                                        Click any item to inspect its allocation &amp; imprest position
                                    @endif
                                </small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto text-nowrap">
                            @if($imprest->items->count() > 1)
                                <button type="button" id="toggleAllItemAuditsBtn" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.74rem;">
                                    <i class="bi bi-arrows-expand me-1"></i>Expand All
                                </button>
                            @endif
                            <span class="badge bg-light text-dark border font-monospace">{{ $imprest->items->count() }} {{ \Illuminate\Support\Str::plural('Item', $imprest->items->count()) }}</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm gov-table mb-0 align-middle" style="font-size: 0.83rem;">
                            <thead>
                                <tr>
                                    <th style="width: 32px;">#</th>
                                    <th>Imprest Item</th>
                                    <th class="text-end">Balance Allocation</th>
                                    <th class="text-end">Requested Amount</th>
                                    @if($showRecommendedCol)
                                        <th class="text-end" style="min-width: 150px;">
                                            @if($canTreasuryAdminAdjust)
                                                Approved / Adj. (LKR)
                                            @elseif($canTreasuryUserAdjust)
                                                Adjusted / Rec. (LKR)
                                            @elseif($hasItemApprovals)
                                                Approved
                                            @else
                                                Recommended
                                            @endif
                                        </th>
                                    @endif
                                    <th>Remarks</th>
                                    <th class="text-center" style="width: 32px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($imprest->items as $idx => $item)
                                    @php
                                        $audit = $auditsByItemId->get($item->id);
                                        $itemWithinLimit = $audit ? $audit['is_within_monthly_limit'] : true;
                                        $limitDiff = $audit ? (float) $audit['monthly_limit_variance'] : 0;
                                        $collapseId = 'item-audit-' . $item->id;
                                        $itemFallbackRec = $item->approved_amount !== null
                                            ? (float) $item->approved_amount
                                            : ($item->recommended_amount !== null ? (float) $item->recommended_amount : (float) $item->requested_amount);
                                        $itemInitialRec = $canTreasuryAdminAdjust
                                            ? old("item_approved_amounts.{$item->id}", $itemFallbackRec)
                                            : old("item_recommended_amounts.{$item->id}", $itemFallbackRec);
                                    @endphp
                                    <tr class="imprest-item-trigger"
                                        role="button"
                                        tabindex="0"
                                        data-collapse-target="#{{ $collapseId }}"
                                        aria-expanded="false"
                                        aria-controls="{{ $collapseId }}"
                                        title="Click to inspect accounting schedule">
                                        <td class="text-muted fw-semibold">{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $item->item_name }}</div>
                                            @if($isTreasuryViewer && $audit)
                                                <div class="mt-1">
                                                    <span class="{{ $itemWithinLimit ? 'acct-tag-pass' : 'acct-tag-warn' }} js-row-limit-badge" data-item-id="{{ $item->id }}">
                                                        <i class="bi {{ $itemWithinLimit ? 'bi-check2' : 'bi-exclamation-triangle-fill' }}"></i>
                                                        {{ $itemWithinLimit ? 'Within Monthly Limit' : 'Exceeds Monthly Limit' }}
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-end font-monospace text-dark">
                                            LKR {{ number_format($audit ? $audit['balance_allocation'] : $item->available_balance, 2) }}
                                        </td>
                                        <td class="text-end font-monospace fw-semibold text-dark">
                                            LKR {{ number_format($item->requested_amount, 2) }}
                                        </td>
                                        @if($showRecommendedCol)
                                            <td class="text-end item-adjust-cell" style="cursor: default;">
                                                @if($canAdjustItems)
                                                    @php
                                                        $formattedInitialRec = number_format((float) str_replace(',', '', (string) $itemInitialRec), 2, '.', ',');
                                                    @endphp
                                                    <input type="text"
                                                           inputmode="decimal"
                                                           autocomplete="off"
                                                           class="form-control form-control-sm text-end font-monospace fw-bold ms-auto item-adjust-input"
                                                           data-item-id="{{ $item->id }}"
                                                           data-requested="{{ (float) $item->requested_amount }}"
                                                           data-balance="{{ $audit ? (float) $audit['balance_allocation'] : (float) $item->available_balance }}"
                                                           data-limit="{{ $audit ? (float) $audit['imprest_limit_per_month'] : 0 }}"
                                                           data-released-month="{{ $audit ? (float) $audit['released_this_month'] : 0 }}"
                                                           data-committed-value="{{ $formattedInitialRec }}"
                                                           value="{{ $formattedInitialRec }}"
                                                           placeholder="{{ $formattedInitialRec }}"
                                                           title="Click to re-enter full adjusted amount"
                                                           aria-label="Adjusted recommended amount for {{ $item->item_name }}">
                                                @else
                                                    @php
                                                        $recVal = $item->approved_amount !== null
                                                            ? (float) $item->approved_amount
                                                            : ($item->recommended_amount !== null ? (float) $item->recommended_amount : (float) $item->requested_amount);
                                                    @endphp
                                                    <span class="font-monospace fw-bold {{ abs($recVal - (float) $item->requested_amount) > 0.005 ? 'text-primary' : 'text-dark' }}">
                                                        LKR {{ number_format($recVal, 2) }}
                                                    </span>
                                                @endif
                                            </td>
                                        @endif
                                        <td class="text-muted small">{{ $item->remarks ?: '-' }}</td>
                                        <td class="text-center text-muted">
                                            <i class="bi bi-chevron-down item-chevron"></i>
                                        </td>
                                    </tr>
                                    @if($audit)
                                        <tr class="imprest-item-detail-row">
                                            <td colspan="{{ $showRecommendedCol ? 7 : 6 }}">
                                                <div class="collapse item-audit-collapse" id="{{ $collapseId }}">
                                                    <div class="p-3">
                                                        <div class="acct-sheet">
                                                            <div class="acct-sheet-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                                <div>
                                                                    <div class="fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.6px; color: #0e2942;">
                                                                        Accounting Schedule &mdash; {{ $audit['item_name'] }}
                                                                    </div>
                                                                    <div class="text-muted" style="font-size: 0.71rem;">
                                                                        Financial Year {{ $imprest->financialYear->year }} &bull; {{ $imprest->month_name }}@if($instHeadNo) &bull; Head {{ $instHeadNo }}@endif
                                                                    </div>
                                                                </div>
                                                                @if($isTreasuryViewer)
                                                                    <span class="{{ $itemWithinLimit ? 'acct-tag-pass' : 'acct-tag-warn' }} js-detail-limit-tag" data-item-id="{{ $item->id }}">
                                                                        <i class="bi {{ $itemWithinLimit ? 'bi-check2' : 'bi-exclamation-triangle-fill' }}"></i>
                                                                        {{ $itemWithinLimit ? 'Within Monthly Limit' : 'Exceeds Monthly Limit' }}
                                                                    </span>
                                                                @endif
                                                            </div>

                                                            <table class="acct-ledger-table">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Particulars</th>
                                                                        <th class="text-end">Amount (LKR)</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <tr class="acct-section-row">
                                                                        <td colspan="2">A. Allocation &amp; Imprest Position (FY {{ $imprest->financialYear->year }})</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td>Net Allocation <span class="text-muted small">(Allocation + Supplementary &minus; Withdrawal)</span></td>
                                                                        <td class="acct-amt fw-semibold">{{ number_format($audit['net_allocation'], 2) }}</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="acct-deduct">Less: Imprest Released up to now</td>
                                                                        <td class="acct-amt acct-deduct">({{ number_format($audit['released_up_to_now'], 2) }})</td>
                                                                    </tr>
                                                                    <tr class="acct-subtotal-row">
                                                                        <td>Balance Allocation <span class="text-muted small fw-normal">(Net Allocation &minus; Imprest Released up to now)</span></td>
                                                                        <td class="acct-amt">{{ number_format($audit['balance_allocation'], 2) }}</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td>Imprest Released for this Month ({{ $imprest->month_name }})</td>
                                                                        <td class="acct-amt">{{ number_format($audit['released_this_month'], 2) }}</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td>Requested Amount <span class="text-muted small">(Submitted by Institution)</span></td>
                                                                        <td class="acct-amt fw-semibold">{{ number_format($audit['requested_amount'], 2) }}</td>
                                                                    </tr>
                                                                    @if($showRecommendedCol)
                                                                        <tr>
                                                                            <td class="fw-semibold" style="color: #0e2942;">Treasury Adjusted / Recommended Amount</td>
                                                                            <td class="acct-amt fw-bold js-item-rec-display" data-item-id="{{ $item->id }}" style="color: #0e2942;">
                                                                                {{ number_format((float) $itemInitialRec, 2) }}
                                                                            </td>
                                                                        </tr>
                                                                    @endif

                                                                    @if($isTreasuryViewer)
                                                                        <tr class="acct-section-row">
                                                                            <td colspan="2">B. Treasury Monthly Limit Assessment ({{ $imprest->month_name }} &bull; Balance Allocation &divide; {{ $audit['remaining_months'] }} {{ \Illuminate\Support\Str::plural('month', $audit['remaining_months']) }})</td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td>Imprest Limit per Month</td>
                                                                            <td class="acct-amt fw-semibold" style="color: #0e2942;">{{ number_format($audit['imprest_limit_per_month'], 2) }}</td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td class="acct-deduct">
                                                                                Less: {{ $imprest->month_name }} Exposure
                                                                                <span class="text-muted small">(Released this Month + {{ $showRecommendedCol ? 'Recommended' : 'Requested' }})</span>
                                                                            </td>
                                                                            <td class="acct-amt acct-deduct">
                                                                                (<span class="js-item-exposure-display" data-item-id="{{ $item->id }}">{{ number_format($audit['month_total_with_request'], 2) }}</span>)
                                                                            </td>
                                                                        </tr>
                                                                        <tr class="acct-subtotal-row">
                                                                            <td>
                                                                                Monthly Limit Check &mdash;
                                                                                <span class="js-item-variance-label" data-item-id="{{ $item->id }}" style="color: {{ $itemWithinLimit ? '#166534' : '#991b1b' }};">
                                                                                    {{ $itemWithinLimit ? 'Remaining Monthly Headroom' : 'Excess Over Monthly Limit' }}
                                                                                </span>
                                                                            </td>
                                                                            <td class="acct-amt js-item-variance-display" data-item-id="{{ $item->id }}" style="color: {{ $itemWithinLimit ? '#166534' : '#991b1b' }};">
                                                                                {{ $limitDiff >= 0 ? number_format($limitDiff, 2) : '(' . number_format(abs($limitDiff), 2) . ')' }}
                                                                            </td>
                                                                        </tr>
                                                                    @endif
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                            <tfoot class="table-light" style="border-top: 2px solid #0e2942;">
                                <tr>
                                    <td colspan="3" class="text-end fw-bold text-dark">Total:</td>
                                    <td class="text-end font-monospace fw-bold text-dark">
                                        LKR {{ number_format($imprest->requested_amount, 2) }}
                                    </td>
                                    @if($showRecommendedCol)
                                        <td class="text-end font-monospace fw-bold" style="color: #0e2942;">
                                            <span id="tableTotalRecommended">LKR {{ number_format($initialTotalRecommended, 2) }}</span>
                                        </td>
                                    @endif
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif

            <!-- Card 2: Treasury Fund Availability Audit (Formal Accounting Summary) -->
            <div class="gov-card p-4 mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                            <i class="bi bi-journal-check fs-5" style="color: #0e2942;"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Treasury Budget and Imprest Availability Audit</h6>
                            <small class="text-muted">
                                @if($imprest->items->isEmpty() && $imprest->vote)
                                    Vote {{ $imprest->vote->number }}
                                    @if($instHeadNo) &bull; Head {{ $instHeadNo }} @endif
                                @else
                                    {{ $imprest->request_type_label }} Imprest Request
                                    @if($instHeadNo) &bull; Head {{ $instHeadNo }} @endif
                                @endif
                                &bull; FY {{ $imprest->financialYear->year }} ({{ $imprest->month_name }})
                            </small>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if($evaluation['is_sufficient'])
                            <span class="acct-tag-pass">
                                <i class="bi bi-check2"></i>Sufficient Balance
                            </span>
                        @else
                            <span class="acct-tag-warn">
                                <i class="bi bi-exclamation-triangle-fill"></i>Insufficient Balance
                            </span>
                        @endif

                        @if($isTreasuryViewer)
                            <span id="overallLimitBadge" class="{{ $isWithinLimit ? 'acct-tag-pass' : 'acct-tag-warn' }}">
                                <i class="bi {{ $isWithinLimit ? 'bi-check2' : 'bi-exclamation-triangle-fill' }}"></i>
                                {{ $isWithinLimit ? 'Within Monthly Limit' : 'Exceeds Monthly Limit' }}
                            </span>
                        @endif
                    </div>
                </div>

                @php
                    $overallLimit = (float) ($evaluation['imprest_limit_per_month'] ?? 0);
                    $overallReleasedMonth = (float) ($evaluation['released_this_month'] ?? 0);
                    $overallEffectiveReq = $showRecommendedCol ? $initialTotalRecommended : (float) $imprest->requested_amount;
                    $overallMonthTotal = round($overallReleasedMonth + $overallEffectiveReq, 2);
                    $overallLimitDiff = round($overallLimit - $overallMonthTotal, 2);
                    $overallSurplus = round((float) $evaluation['available_balance'] - $overallEffectiveReq, 2);
                @endphp

                <div class="acct-sheet">
                    <table class="acct-ledger-table">
                        <thead>
                            <tr>
                                <th>Particulars &mdash; Combined Audit Position</th>
                                <th class="text-end">Amount (LKR)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Total Net Allocation <span class="text-muted small">(Allocation + Supplementary &minus; Withdrawal)</span></td>
                                <td class="acct-amt fw-semibold">{{ number_format($evaluation['total_distributed'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="acct-deduct">Less: Total Imprest Released up to now</td>
                                <td class="acct-amt acct-deduct">({{ number_format($evaluation['total_issued'], 2) }})</td>
                            </tr>
                            <tr class="acct-subtotal-row">
                                <td>Total Balance Allocation <span class="text-muted small fw-normal">(Net Allocation &minus; Imprest Released up to now)</span></td>
                                <td class="acct-amt">{{ number_format($evaluation['available_balance'], 2) }}</td>
                            </tr>
                            <tr>
                                <td>Total Imprest Released for this Month ({{ $imprest->month_name }})</td>
                                <td class="acct-amt">{{ number_format($overallReleasedMonth, 2) }}</td>
                            </tr>
                            <tr>
                                <td>Current Requested Imprest Amount</td>
                                <td class="acct-amt fw-semibold">{{ number_format($imprest->requested_amount, 2) }}</td>
                            </tr>
                            @if($showRecommendedCol)
                                <tr>
                                    <td class="fw-semibold" style="color: #0e2942;">Treasury Recommended Imprest Amount</td>
                                    <td class="acct-amt fw-bold" id="summaryTotalRecommended" style="color: #0e2942;">{{ number_format($initialTotalRecommended, 2) }}</td>
                                </tr>
                            @endif

                            @if($isTreasuryViewer)
                                <tr class="acct-section-row">
                                    <td colspan="2">Treasury Monthly Limit Check ({{ $imprest->month_name }} &bull; Balance Allocation &divide; {{ $remMonths }} {{ \Illuminate\Support\Str::plural('month', $remMonths) }})</td>
                                </tr>
                                <tr>
                                    <td>Total Imprest Limit per Month</td>
                                    <td class="acct-amt fw-semibold" style="color: #0e2942;">{{ number_format($overallLimit, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="acct-deduct">Less: {{ $imprest->month_name }} Exposure <span class="text-muted small">(Released this Month + {{ $showRecommendedCol ? 'Recommended' : 'Requested' }})</span></td>
                                    <td class="acct-amt acct-deduct">(<span id="summaryMonthExposure">{{ number_format($overallMonthTotal, 2) }}</span>)</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">
                                        Monthly Limit Check &mdash;
                                        <span id="summaryLimitStatusText" style="color: {{ $isWithinLimit ? '#166534' : '#991b1b' }};">
                                            {{ $isWithinLimit ? 'Within Monthly Limit (Headroom)' : 'Exceeds Monthly Limit' }}
                                        </span>
                                    </td>
                                    <td class="acct-amt fw-bold" id="summaryLimitVariance" style="color: {{ $isWithinLimit ? '#166534' : '#991b1b' }};">
                                        {{ $overallLimitDiff >= 0 ? number_format($overallLimitDiff, 2) : '(' . number_format(abs($overallLimitDiff), 2) . ')' }}
                                    </td>
                                </tr>
                            @endif

                            <tr class="acct-subtotal-row">
                                <td>
                                    <span id="summarySurplusLabel" style="color: {{ $overallSurplus >= 0 ? '#166534' : '#991b1b' }};">
                                        {{ $overallSurplus >= 0 ? 'Surplus Balance Remaining After Release' : 'Deficit / Shortfall After Release' }}
                                    </span>
                                </td>
                                <td class="acct-amt" id="summarySurplusAmount" style="color: {{ $overallSurplus >= 0 ? '#166534' : '#991b1b' }};">
                                    {{ $overallSurplus >= 0 ? number_format($overallSurplus, 2) : '(' . number_format(abs($overallSurplus), 2) . ')' }}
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

                    @if($user->canCertifyImprest() && (int) $user->institution_id === (int) $imprest->institution_id)
                        <p class="text-muted mb-3" style="font-size: 0.82rem;">
                            As Institute {{ $user->designation ?: 'Admin' }}, verify that this requisition aligns with the departmental procurement and operational plan before forwarding to Northern Provincial Treasury.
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
                        <div class="text-muted fst-italic">"{{ $imprest->certifier_remarks ?: 'Certified by Institute ' . ($imprest->certifiedBy?->designation ?: 'Admin') . '.' }}"</div>
                        <small class="text-muted mt-1 d-block">By: {{ $imprest->certifiedBy->name ?? 'Admin' }} on {{ $imprest->certified_at ? $imprest->certified_at->format('d M Y, h:i A') : '' }}</small>
                    </div>

                    @if($user->canVerifyImprest())
                        <form action="{{ route('imprests.verify', $imprest) }}" method="POST" id="verifyImprestForm">
                            @csrf
                            @if($imprest->items->isNotEmpty())
                                @foreach($imprest->items as $item)
                                    @php
                                        $hiddenRecVal = old("item_recommended_amounts.{$item->id}", $item->recommended_amount !== null ? (float) $item->recommended_amount : (float) $item->requested_amount);
                                    @endphp
                                    <input type="hidden"
                                           name="item_recommended_amounts[{{ $item->id }}]"
                                           class="item-rec-hidden"
                                           data-item-id="{{ $item->id }}"
                                           value="{{ number_format((float) $hiddenRecVal, 2, '.', '') }}">
                                @endforeach
                            @endif

                            <div class="mb-3">
                                <label for="recommended_amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Recommended Imprest Amount (LKR) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold">LKR</span>
                                    @php
                                        $rawRecDisplay = old('recommended_amount', $canAdjustItems ? $initialTotalRecommended : $evaluation['recommended_amount']);
                                        $formattedRecDisplay = number_format((float) str_replace(',', '', (string) $rawRecDisplay), 2, '.', ',');
                                    @endphp
                                    <input type="text"
                                           inputmode="decimal"
                                           autocomplete="off"
                                           name="recommended_amount"
                                           id="recommended_amount"
                                           class="form-control font-monospace fw-bold {{ $canAdjustItems ? 'bg-light' : 'js-comma-amount' }}"
                                           value="{{ $formattedRecDisplay }}"
                                           {{ $canAdjustItems ? 'readonly' : '' }}
                                           required>
                                </div>
                                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                    @if($canAdjustItems)
                                        Auto-calculated from individual imprest item adjustments in the table on the left.
                                    @else
                                        Available Balance: LKR {{ number_format($evaluation['available_balance'], 2) }}
                                    @endif
                                </small>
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
                                          required>{{ old('verifier_remarks') }}</textarea>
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
                            <strong>At Treasury:</strong> Certified by Institute {{ $imprest->certifiedBy?->designation ?: 'Admin' }}. Currently undergoing fund availability audit by <strong>Northern Provincial Treasury Officers</strong>.
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stage 4: Treasury Admin Approval with Adjustment -> Add to Ready to Release List -->
            @if($imprest->isVerified())
                <div class="gov-card p-4 mb-4 border-start border-4 border-primary" id="approve-release-section">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-list-check fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Stage 4: Treasury Admin Approval</h6>
                            <small class="text-muted">Approve with optional adjustment &amp; add to Ready to Release list</small>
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
                        <form action="{{ route('imprests.approve-for-release', $imprest) }}" method="POST" id="approveForReleaseForm">
                            @csrf
                            @if($imprest->items->isNotEmpty())
                                @foreach($imprest->items as $item)
                                    @php
                                        $hiddenAppVal = old("item_approved_amounts.{$item->id}", $item->approved_amount !== null ? (float) $item->approved_amount : ($item->recommended_amount !== null ? (float) $item->recommended_amount : (float) $item->requested_amount));
                                    @endphp
                                    <input type="hidden"
                                           name="item_approved_amounts[{{ $item->id }}]"
                                           class="item-app-hidden"
                                           data-item-id="{{ $item->id }}"
                                           value="{{ number_format((float) str_replace(',', '', (string) $hiddenAppVal), 2, '.', '') }}">
                                @endforeach
                            @endif

                            <div class="mb-3">
                                <label for="approved_amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Approved Imprest Amount (LKR) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold">LKR</span>
                                    @php
                                        $rawAppDisplay = old('approved_amount', $canTreasuryAdminAdjust ? $initialTotalRecommended : ($imprest->recommended_amount ?? $imprest->requested_amount));
                                        $formattedAppDisplay = number_format((float) str_replace(',', '', (string) $rawAppDisplay), 2, '.', ',');
                                    @endphp
                                    <input type="text"
                                           inputmode="decimal"
                                           autocomplete="off"
                                           name="approved_amount"
                                           id="approved_amount"
                                           class="form-control font-monospace fs-5 text-success fw-bold {{ $canTreasuryAdminAdjust ? 'bg-light' : 'js-comma-amount' }}"
                                           value="{{ $formattedAppDisplay }}"
                                           {{ $canTreasuryAdminAdjust ? 'readonly' : '' }}
                                           required>
                                </div>
                                @if($canTreasuryAdminAdjust)
                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                                        Auto-calculated from individual approved item adjustments in the table on the left.
                                    </small>
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="admin_remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Treasury Admin Approval Remarks <span class="text-muted">(Optional)</span>
                                </label>
                                <textarea name="admin_remarks" id="admin_remarks" rows="2" class="form-control form-control-sm" placeholder="Enter approval remarks or adjustment note...">{{ old('admin_remarks') }}</textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success fw-bold w-100 py-2">
                                    <i class="bi bi-check2-square me-1"></i> Approve &amp; Add to Ready to Release List
                                </button>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-primary py-3 mb-0" style="font-size: 0.82rem;">
                            <i class="bi bi-clock-history me-1"></i>
                            <strong>Verified by Treasury:</strong> Fund availability has been confirmed. Awaiting approval by the <strong>Provincial Treasury Administrator</strong> to add to the Ready to Release list.
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stage 5: Ready to Release Queue (Treasury User enters Cheque No & Date -> Submit for Release Approval) -->
            @if($imprest->isReadyToRelease())
                <div class="gov-card p-4 mb-4 border-start border-4 border-info" id="ready-release-section">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-credit-card-2-front fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Stage 5: Ready to Release Queue</h6>
                            <small class="text-muted">Treasury User cheque entry &amp; submission for release approval</small>
                        </div>
                    </div>

                    <div class="alert alert-light border p-2 mb-3" style="font-size: 0.8rem;">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>Treasury Admin Approved Amount:</strong>
                            <span class="font-monospace fw-bold text-success fs-6">LKR {{ number_format($imprest->effective_approved_amount, 2) }}</span>
                        </div>
                        @if($imprest->admin_remarks)
                            <div class="text-muted fst-italic mt-1">"{{ $imprest->admin_remarks }}"</div>
                        @endif
                        <small class="text-muted d-block mt-1">Approved by {{ $imprest->approvedBy->name ?? 'Treasury Admin' }} on {{ $imprest->approved_at ? $imprest->approved_at->format('d M Y, h:i A') : '-' }}</small>
                    </div>

                    @if($user->canVerifyImprest())
                        <form action="{{ route('imprests.release.submit') }}" method="POST">
                            @csrf
                            <input type="hidden" name="selected_ids[]" value="{{ $imprest->id }}">
                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label for="single_cheque_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Cheque Number <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="cheque_numbers[{{ $imprest->id }}]"
                                           id="single_cheque_number"
                                           class="form-control form-control-sm font-monospace"
                                           value="{{ old("cheque_numbers.{$imprest->id}") }}"
                                           placeholder="e.g. CHQ-2026-001"
                                           required>
                                </div>
                                <div class="col-md-6">
                                    <label for="single_cheque_date" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Cheque Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="cheque_dates[{{ $imprest->id }}]"
                                           id="single_cheque_date"
                                           class="form-control form-control-sm"
                                           value="{{ old("cheque_dates.{$imprest->id}", date('Y-m-d')) }}"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="single_release_remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Release Remarks <span class="text-muted">(Optional)</span>
                                </label>
                                <textarea name="release_remarks" id="single_release_remarks" rows="2" class="form-control form-control-sm" placeholder="Optional note for Treasury Admin release approval...">{{ old('release_remarks') }}</textarea>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-warning text-dark fw-bold py-2">
                                    <i class="bi bi-send-check-fill me-1"></i> Submit for Release Approval
                                </button>
                                <a href="{{ route('imprests.ready-to-release', ['tab' => 'ready']) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-list-check me-1"></i> Open Full Ready to Release List (Batch Select)
                                </a>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-info py-3 mb-0" style="font-size: 0.82rem;">
                            <i class="bi bi-hourglass-split me-1"></i>
                            <strong>In Ready to Release List:</strong> Approved by Treasury Admin. Waiting for <strong>Treasury User</strong> to enter cheque details and submit for final release approval.
                            @if($user->isCentralTreasury())
                                <div class="mt-2">
                                    <a href="{{ route('imprests.ready-to-release', ['tab' => 'ready']) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-list-check me-1"></i> View Ready to Release List
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stage 6: Pending Final Release Approval (Treasury Admin Approves Release -> Credits Institute Received Imprest) -->
            @if($imprest->isPendingReleaseApproval())
                <div class="gov-card p-4 mb-4 border-start border-4 border-warning" id="final-release-section">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-patch-check-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Stage 6: Final Release Approval</h6>
                            <small class="text-muted">Treasury Admin approval credits Institution Received Imprest</small>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3" style="font-size: 0.82rem;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Release Amount:</span>
                            <strong class="font-monospace text-success fs-6">LKR {{ number_format($imprest->effective_approved_amount, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Cheque Number:</span>
                            <span class="badge bg-success text-white mt-1" style="font-size: 0.70rem;">{{ $imprest->release_cheque_number }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Cheque Date:</span>
                            <strong class="text-dark">{{ $imprest->release_cheque_date ? $imprest->release_cheque_date->format('d M Y') : '-' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Submitted By:</span>
                            <span class="text-dark">{{ $imprest->releaseSubmittedBy->name ?? 'Treasury User' }}</span>
                        </div>
                        @if($imprest->release_remarks)
                            <div class="mt-2 pt-2 border-top text-muted fst-italic">"{{ $imprest->release_remarks }}"</div>
                        @endif
                    </div>

                    @if($user->isTreasuryAdmin())
                        <form action="{{ route('imprests.approve-release', $imprest) }}" method="POST" class="mb-2">
                            @csrf
                            <div class="mb-3">
                                <label for="release_admin_remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Final Release Remarks <span class="text-muted">(Optional)</span>
                                </label>
                                <textarea name="admin_remarks" id="release_admin_remarks" rows="2" class="form-control form-control-sm" placeholder="Optional remarks upon approving release..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success fw-bold w-100 py-2">
                                <i class="bi bi-check2-all me-1"></i> Approve Release &amp; Credit Institute
                            </button>
                        </form>
                        <form action="{{ route('imprests.return-release', $imprest) }}" method="POST" onsubmit="return confirm('Return this request to Ready to Release queue to correct cheque details?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Return to Ready to Release Queue
                            </button>
                        </form>
                    @else
                        <div class="alert alert-warning py-3 mb-0" style="font-size: 0.82rem;">
                            <i class="bi bi-clock-history me-1"></i>
                            <strong>Pending Final Release Approval:</strong> Cheque <strong>{{ $imprest->release_cheque_number }}</strong> has been submitted by Treasury User and is awaiting final approval by <strong>Treasury Admin</strong>.
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stage 7: Institute User Receipt Acknowledgement (Receipt Number & Received Date) -->
            @if($imprest->isReleasedPendingReceipt())
                @php
                    $relDist = $imprest->distributions->last();
                    $relAmtDisplay = $relDist ? (float) $relDist->released_amount : $imprest->effective_approved_amount;
                    $relChequeNo = $imprest->release_cheque_number ?: ($relDist?->payment_reference ?: '-');
                    $relChequeDate = $imprest->release_cheque_date ?: $relDist?->released_at;
                @endphp
                <div class="gov-card p-4 mb-4 border-start border-4 border-warning" id="acknowledge-receipt-section">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-receipt-cutoff fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Institute Receipt Acknowledgement</h6>
                            <small class="text-muted">Enter Receipt Number &amp; Received Date to credit this imprest</small>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border mb-3" style="font-size: 0.82rem;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Treasury Released Amount:</span>
                            <strong class="font-monospace text-primary fs-6">LKR {{ number_format($relAmtDisplay, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Cheque Number:</span>
                            <span class="badge bg-dark font-monospace">{{ $relChequeNo }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Cheque Date:</span>
                            <strong class="text-dark">{{ $relChequeDate ? \Carbon\Carbon::parse($relChequeDate)->format('d M Y') : '-' }}</strong>
                        </div>
                    </div>

                    @if($user->canRequestImprest() && (int) $user->institution_id === (int) $imprest->institution_id)
                        <form action="{{ route('imprests.acknowledge-receipt', $imprest) }}" method="POST">
                            @csrf
                            <input type="hidden" name="redirect_to" value="show">
                            <div class="row g-2 mb-3">
                                <div class="col-md-6">
                                    <label for="receipt_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Official Receipt Number <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           name="receipt_number"
                                           id="receipt_number"
                                           class="form-control form-control-sm font-monospace"
                                           value="{{ old('receipt_number') }}"
                                           placeholder="e.g. RCPT-2026-001"
                                           required>
                                </div>
                                <div class="col-md-6">
                                    <label for="received_date" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                        Received Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date"
                                           name="received_date"
                                           id="received_date"
                                           class="form-control form-control-sm"
                                           value="{{ old('received_date', date('Y-m-d')) }}"
                                           required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="receipt_remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                    Receipt Remarks <span class="text-muted">(Optional)</span>
                                </label>
                                <textarea name="receipt_remarks" id="receipt_remarks" rows="2" class="form-control form-control-sm" placeholder="Optional acknowledgement remarks...">{{ old('receipt_remarks') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-success fw-bold w-100 py-2">
                                <i class="bi bi-check2-circle me-1"></i> Confirm Receipt &amp; Add to Institute Imprest
                            </button>
                        </form>
                    @else
                        <div class="alert alert-warning py-3 mb-0" style="font-size: 0.82rem;">
                            <i class="bi bi-hourglass-split me-1"></i>
                            <strong>Awaiting Institute Receipt:</strong> Released by Treasury Admin (Cheque <strong>{{ $relChequeNo }}</strong>). Waiting for <strong>Institute User</strong> to enter the Receipt Number &amp; Received Date before crediting to the institution.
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
                            <div><i class="bi bi-person-check me-1 text-success"></i>Issued By: <strong>{{ $imprest->releaseApprovedBy->name ?? $imprest->approvedBy->name ?? 'Treasury Admin' }}</strong> on {{ ($imprest->release_approved_at ?? $imprest->approved_at)?->format('d M Y, h:i A') ?? '' }}</div>
                            @if($imprest->receipt_number)
                                <div class="mt-1 pt-1 border-top">
                                    <i class="bi bi-receipt me-1 text-success"></i>Institute Receipt No: <strong class="font-monospace text-dark">{{ $imprest->receipt_number }}</strong>
                                    @if($imprest->received_date)
                                        &bull; Received Date: <strong>{{ $imprest->received_date->format('d M Y') }}</strong>
                                    @endif
                                    @if($imprest->receivedBy)
                                        <div class="small">Acknowledged By: <strong>{{ $imprest->receivedBy->name }}</strong></div>
                                    @endif
                                </div>
                            @endif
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
                                    @php
                                        $displayComment = $item->comment;
                                        $actorDesignation = $item->approver?->designation;
                                        if ($actorDesignation) {
                                            $displayComment = str_replace(
                                                ['Certified by Institute Admin', 'by institute user', 'Treasury Admin issued'],
                                                ['Certified by Institute ' . $actorDesignation, 'by Institute ' . $actorDesignation, $actorDesignation . ' issued'],
                                                $displayComment
                                            );
                                        }
                                        if ($item->action === 'verify') {
                                            if (str_starts_with($displayComment, 'Treasury availability verified:')) {
                                                $histBalance = $imprest->available_balance_at_verification ?? ($evaluation['available_balance'] ?? 0);
                                                $histRec = $imprest->recommended_amount ?? $imprest->requested_amount;
                                                $histLimitText = ($evaluation['is_within_monthly_limit'] ?? true) ? 'Within Monthly Limit' : 'Exceeds Monthly Limit';
                                                $histRemarks = trim((string) ($imprest->verifier_remarks ?? ''));
                                                $displayComment = sprintf(
                                                    'Budget availability verified: Balance Allocation LKR %s. Requested Amount: LKR %s. Adjusted / Recommended Amount: LKR %s (%s).%s',
                                                    number_format((float) $histBalance, 2),
                                                    number_format((float) $imprest->requested_amount, 2),
                                                    number_format((float) $histRec, 2),
                                                    $histLimitText,
                                                    $histRemarks !== '' ? ' Remarks: ' . $histRemarks : ''
                                                );
                                            }
                                            if (!$isTreasuryViewer) {
                                                $displayComment = str_replace(
                                                    [' (Within Monthly Limit)', ' (Exceeds Monthly Limit)'],
                                                    '',
                                                    $displayComment
                                                );
                                            }
                                        }
                                    @endphp
                                    <div class="text-dark bg-light p-2 rounded mt-1" style="font-size: 0.78rem;">
                                        {{ $displayComment }}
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const triggers = Array.from(document.querySelectorAll('.imprest-item-trigger'));
    const collapses = Array.from(document.querySelectorAll('.item-audit-collapse'));
    const toggleAllBtn = document.getElementById('toggleAllItemAuditsBtn');

    triggers.forEach(row => {
        const targetSel = row.getAttribute('data-collapse-target');
        const collapseEl = targetSel ? document.querySelector(targetSel) : null;

        row.addEventListener('click', function (e) {
            if (e.target.closest('.item-adjust-cell, .item-adjust-input, input, button, a, textarea, select')) {
                return;
            }
            if (collapseEl) {
                bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false }).toggle();
            }
        });

        row.addEventListener('keydown', function (e) {
            if (e.target.closest('.item-adjust-cell, .item-adjust-input, input, button, a, textarea, select')) {
                return;
            }
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (collapseEl) {
                    bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false }).toggle();
                }
            }
        });

        if (collapseEl) {
            collapseEl.addEventListener('shown.bs.collapse', () => row.setAttribute('aria-expanded', 'true'));
            collapseEl.addEventListener('hidden.bs.collapse', () => row.setAttribute('aria-expanded', 'false'));
        }
    });

    function syncToggleAllLabel() {
        if (!toggleAllBtn || collapses.length === 0) return;
        const allOpen = collapses.every(el => el.classList.contains('show'));
        toggleAllBtn.innerHTML = allOpen
            ? '<i class="bi bi-arrows-collapse me-1"></i>Collapse All'
            : '<i class="bi bi-arrows-expand me-1"></i>Expand All';
    }

    collapses.forEach(el => {
        el.addEventListener('shown.bs.collapse', syncToggleAllLabel);
        el.addEventListener('hidden.bs.collapse', syncToggleAllLabel);
    });

    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function () {
            const allOpen = collapses.every(el => el.classList.contains('show'));
            collapses.forEach(el => {
                const instance = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
                if (allOpen) {
                    instance.hide();
                } else {
                    instance.show();
                }
            });
        });
    }

    function parseCommaAmount(val) {
        if (val === null || val === undefined) return NaN;
        const cleaned = String(val).replace(/,/g, '').trim();
        if (cleaned === '' || cleaned === '.') return NaN;
        return parseFloat(cleaned);
    }

    function formatCommaInput(rawStr, padDecimals = false) {
        const cleaned = String(rawStr ?? '').replace(/[^\d.]/g, '');
        if (!cleaned) return '';

        const firstDot = cleaned.indexOf('.');
        let intPart = firstDot === -1 ? cleaned : cleaned.slice(0, firstDot);
        const decPart = firstDot === -1 ? null : cleaned.slice(firstDot + 1).replace(/\./g, '').slice(0, 2);

        if (intPart === '' && decPart !== null) {
            intPart = '0';
        } else {
            intPart = intPart.replace(/^0+(?=\d)/, '');
        }

        if (padDecimals) {
            const num = parseFloat(`${intPart || '0'}.${decPart ?? '00'}`);
            if (isNaN(num)) return '';
            const [fInt, fDec] = num.toFixed(2).split('.');
            return `${fInt.replace(/\B(?=(\d{3})+(?!\d))/g, ',')}.${fDec}`;
        }

        const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return decPart !== null ? `${formattedInt}.${decPart}` : formattedInt;
    }

    function attachCommaFormatter(input, onUpdate = null) {
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && this.selectionStart === this.selectionEnd && this.selectionStart > 0) {
                if (this.value[this.selectionStart - 1] === ',') {
                    this.setSelectionRange(this.selectionStart - 1, this.selectionStart - 1);
                }
            }
        });

        input.addEventListener('input', function () {
            const cursorPos = this.selectionStart ?? this.value.length;
            const beforeCursor = this.value.slice(0, cursorPos);
            const hadLeadingDot = /^\s*\./.test(beforeCursor);
            const significantBefore = beforeCursor.replace(/[^\d.]/g, '').length + (hadLeadingDot ? 1 : 0);

            const formatted = formatCommaInput(this.value, false);
            this.value = formatted;

            let newPos = 0;
            let seen = 0;
            while (newPos < formatted.length && seen < significantBefore) {
                if (/[\d.]/.test(formatted[newPos])) {
                    seen++;
                }
                newPos++;
            }
            this.setSelectionRange(newPos, newPos);

            if (onUpdate) onUpdate();
        });

        input.addEventListener('blur', function () {
            if (this.value.trim() === '') {
                this.value = '0.00';
            } else {
                this.value = formatCommaInput(this.value, true) || '0.00';
            }
            if (onUpdate) onUpdate();
        });
    }

    function attachReenterAmountInput(input, onUpdate = null) {
        const moveCaretToEnd = () => {
            const len = input.value.length;
            try {
                input.setSelectionRange(len, len);
            } catch (e) {}
        };

        input.addEventListener('focus', function () {
            if (this.value.trim() !== '') {
                this.dataset.committedValue = this.value.trim();
            }
            this.placeholder = this.dataset.committedValue || '0.00';
            this.value = '';
        });

        input.addEventListener('click', function (e) {
            e.stopPropagation();
            moveCaretToEnd();
        });

        input.addEventListener('mouseup', function (e) {
            e.preventDefault();
            moveCaretToEnd();
        });

        input.addEventListener('select', function () {
            moveCaretToEnd();
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                this.value = this.dataset.committedValue || '0.00';
                this.blur();
                if (onUpdate) onUpdate();
                return;
            }
            if (['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'Delete'].includes(e.key)) {
                e.preventDefault();
                moveCaretToEnd();
                return;
            }
            if ((e.ctrlKey || e.metaKey) && ['v', 'x'].includes(e.key.toLowerCase())) {
                e.preventDefault();
            }
        });

        input.addEventListener('paste', function (e) {
            e.preventDefault();
        });

        input.addEventListener('input', function () {
            this.value = formatCommaInput(this.value, false);
            moveCaretToEnd();
            if (onUpdate) onUpdate();
        });

        input.addEventListener('blur', function () {
            if (this.value.trim() === '') {
                this.value = this.dataset.committedValue || '0.00';
            } else {
                const formatted = formatCommaInput(this.value, true) || '0.00';
                this.value = formatted;
                this.dataset.committedValue = formatted;
            }
            if (onUpdate) onUpdate();
        });
    }

    document.querySelectorAll('.js-comma-amount').forEach(el => attachCommaFormatter(el));

    @if($canAdjustItems)
    // Live Treasury Individual Imprest Item Adjustment & Monthly Limit Recalculation
    const adjustInputs = Array.from(document.querySelectorAll('.item-adjust-input'));
    if (adjustInputs.length > 0) {
        const isLineMinistry = @json($imprest->request_type === \App\Models\ImprestTypeSetting::CATEGORY_LINE_MINISTRY);
        const totalBalanceAllocation = {{ (float) $evaluation['available_balance'] }};
        const totalMonthlyLimit = {{ (float) ($evaluation['imprest_limit_per_month'] ?? 0) }};
        const totalReleasedThisMonth = {{ (float) ($evaluation['released_this_month'] ?? 0) }};

        const fmtAmt = (val) => Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const fmtAcctSigned = (val) => val >= 0
            ? fmtAmt(val)
            : '(' + fmtAmt(Math.abs(val)) + ')';

        function syncTreasuryAdjustments() {
            let grandRecommended = 0;
            let anyExceedsLimit = false;

            adjustInputs.forEach(input => {
                const itemId = input.dataset.itemId;
                const limit = parseFloat(input.dataset.limit || '0');
                const releasedMonth = parseFloat(input.dataset.releasedMonth || '0');
                const rawValStr = (input === document.activeElement && input.value.trim() === '')
                    ? (input.dataset.committedValue || '0')
                    : input.value;
                let val = parseCommaAmount(rawValStr);
                if (isNaN(val) || val < 0) {
                    val = 0;
                }

                grandRecommended += val;

                // Sync hidden form inputs (Stage 3 Recommended or Stage 4 Approved)
                const hiddenRec = document.querySelector(`.item-rec-hidden[data-item-id="${itemId}"]`);
                if (hiddenRec) {
                    hiddenRec.value = val.toFixed(2);
                }
                const hiddenApp = document.querySelector(`.item-app-hidden[data-item-id="${itemId}"]`);
                if (hiddenApp) {
                    hiddenApp.value = val.toFixed(2);
                }

                // Update expanded accounting schedule for this item
                const recDisp = document.querySelector(`.js-item-rec-display[data-item-id="${itemId}"]`);
                if (recDisp) {
                    recDisp.textContent = fmtAmt(val);
                }

                const exposure = releasedMonth + val;
                const expDisp = document.querySelector(`.js-item-exposure-display[data-item-id="${itemId}"]`);
                if (expDisp) {
                    expDisp.textContent = fmtAmt(exposure);
                }

                const variance = limit - exposure;
                const withinLimit = (isLineMinistry && limit <= 0) || (limit > 0 && exposure <= (limit + 0.005));
                if (!withinLimit) {
                    anyExceedsLimit = true;
                }

                const varLabel = document.querySelector(`.js-item-variance-label[data-item-id="${itemId}"]`);
                if (varLabel) {
                    varLabel.textContent = withinLimit ? 'Remaining Monthly Headroom' : 'Excess Over Monthly Limit';
                    varLabel.style.color = withinLimit ? '#166534' : '#991b1b';
                }

                const varDisp = document.querySelector(`.js-item-variance-display[data-item-id="${itemId}"]`);
                if (varDisp) {
                    varDisp.textContent = fmtAcctSigned(variance);
                    varDisp.style.color = withinLimit ? '#166534' : '#991b1b';
                }

                const badgeHtml = withinLimit
                    ? '<i class="bi bi-check2"></i> Within Monthly Limit'
                    : '<i class="bi bi-exclamation-triangle-fill"></i> Exceeds Monthly Limit';

                document.querySelectorAll(`.js-row-limit-badge[data-item-id="${itemId}"], .js-detail-limit-tag[data-item-id="${itemId}"]`).forEach(badge => {
                    badge.classList.toggle('acct-tag-pass', withinLimit);
                    badge.classList.toggle('acct-tag-warn', !withinLimit);
                    badge.innerHTML = badgeHtml;
                });
            });

            // Sync totals in Requested Items footer, Stage 3 Recommended Amount, and Combined Audit Summary
            const tableTotalEl = document.getElementById('tableTotalRecommended');
            if (tableTotalEl) tableTotalEl.textContent = 'LKR ' + fmtAmt(grandRecommended);

            const recTotalInput = document.getElementById('recommended_amount');
            if (recTotalInput) recTotalInput.value = fmtAmt(grandRecommended);

            const appTotalInput = document.getElementById('approved_amount');
            if (appTotalInput) appTotalInput.value = fmtAmt(grandRecommended);

            const summaryRecEl = document.getElementById('summaryTotalRecommended');
            if (summaryRecEl) summaryRecEl.textContent = fmtAmt(grandRecommended);

            const overallExposure = totalReleasedThisMonth + grandRecommended;
            const overallLimitDiff = totalMonthlyLimit - overallExposure;
            const overallOk = !anyExceedsLimit;

            const summaryExpEl = document.getElementById('summaryMonthExposure');
            if (summaryExpEl) summaryExpEl.textContent = fmtAmt(overallExposure);

            const summaryLimitText = document.getElementById('summaryLimitStatusText');
            if (summaryLimitText) {
                summaryLimitText.textContent = overallOk ? 'Within Monthly Limit (Headroom)' : 'Exceeds Monthly Limit';
                summaryLimitText.style.color = overallOk ? '#166534' : '#991b1b';
            }

            const summaryLimitVar = document.getElementById('summaryLimitVariance');
            if (summaryLimitVar) {
                summaryLimitVar.textContent = fmtAcctSigned(overallLimitDiff);
                summaryLimitVar.style.color = overallOk ? '#166534' : '#991b1b';
            }

            const overallBadge = document.getElementById('overallLimitBadge');
            if (overallBadge) {
                overallBadge.classList.toggle('acct-tag-pass', overallOk);
                overallBadge.classList.toggle('acct-tag-warn', !overallOk);
                overallBadge.innerHTML = overallOk
                    ? '<i class="bi bi-check2"></i> Within Monthly Limit'
                    : '<i class="bi bi-exclamation-triangle-fill"></i> Exceeds Monthly Limit';
            }

            const surplus = totalBalanceAllocation - grandRecommended;
            const surplusLabel = document.getElementById('summarySurplusLabel');
            if (surplusLabel) {
                surplusLabel.textContent = surplus >= 0 ? 'Surplus Balance Remaining After Release' : 'Deficit / Shortfall After Release';
                surplusLabel.style.color = surplus >= 0 ? '#166534' : '#991b1b';
            }
            const surplusAmt = document.getElementById('summarySurplusAmount');
            if (surplusAmt) {
                surplusAmt.textContent = fmtAcctSigned(surplus);
                surplusAmt.style.color = surplus >= 0 ? '#166534' : '#991b1b';
            }
        }

        adjustInputs.forEach(input => {
            attachReenterAmountInput(input, syncTreasuryAdjustments);
            input.addEventListener('change', syncTreasuryAdjustments);
        });
        syncTreasuryAdjustments();
    }
    @endif
});
</script>
@endsection
