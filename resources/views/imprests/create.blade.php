@extends('layouts.app')

@section('title', 'Request Imprest - Northern Provincial Treasury')

@section('content')
@php
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
    ];
    $currentMonth = (int) date('n');
    $oldItems = old('items', []);
@endphp

<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('imprests.index') }}" class="text-decoration-none">Imprest Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Request Imprest</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-cash-coin text-warning me-2"></i>Stage 1: Institute Imprest Request
            </h4>

        </div>

    </div>

    <!-- Error Alert -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                <div>
                    <strong class="d-block mb-1">Please correct the following errors before submitting:</strong>
                    <ul class="mb-0 ps-3" style="font-size: 0.85rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('imprests.store') }}" method="POST" id="imprestRequestForm">
        @csrf

        <!-- Step 1: Request Header Parameters -->
        <div class="gov-card p-4 mb-4">
            <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-file-earmark-text fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-0">Imprest Request Details</h6>
                    <small class="text-muted">Select Month and Imprest Request Type</small>
                </div>
            </div>

            <div class="row g-3">
                <!-- Provincial Institution -->
                <div class="col-md-4">
                    <label for="institution_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Provincial Institution <span class="text-danger">*</span>
                    </label>
                    @if(!$isTreasury && Auth::user()->institution_id)
                        <input type="hidden" name="institution_id" id="institution_id" value="{{ Auth::user()->institution_id }}"
                               data-label="{{ Auth::user()->institution->name }} (Head {{ Auth::user()->institution->head_no ?? Auth::user()->institution->vote_code }})">
                        <input type="text" class="form-control bg-light" value="{{ Auth::user()->institution->name }} (Head {{ Auth::user()->institution->head_no ?? Auth::user()->institution->vote_code }})" readonly>
                    @else
                        <select name="institution_id" id="institution_id" class="form-select @error('institution_id') is-invalid @enderror" required>
                            <option value="">-- Select Institution --</option>
                            @foreach($institutions as $inst)
                                <option value="{{ $inst->id }}" {{ old('institution_id', $defaultInstitutionId) == $inst->id ? 'selected' : '' }}>
                                    {{ ($inst->head_no ?? $inst->vote_code) ? 'Head ' . ($inst->head_no ?? $inst->vote_code) . ' - ' : '' }}{{ $inst->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <!-- Financial Year (Strictly locked to Active Financial Year - cannot be changed) -->
                <div class="col-md-2">
                    <label for="financial_year_display" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Financial Year <i class="bi bi-lock-fill text-muted ms-1" title="Locked to Active Financial Year"></i>
                    </label>
                    <input type="hidden"
                           name="financial_year_id"
                           id="financial_year_id"
                           value="{{ $activeYear?->id }}"
                           data-label="FY {{ $activeYear?->year ?? 2026 }} (Active)">
                    <input type="text"
                           id="financial_year_display"
                           class="form-control bg-light fw-bold text-primary"
                           value="FY {{ $activeYear?->year ?? 2026 }} (Active)"
                           readonly
                           disabled>
                </div>

                <!-- Month -->
                <div class="col-md-2">
                    <label for="month" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Imprest Month <span class="text-danger">*</span>
                    </label>
                    <select name="month" id="month" class="form-select @error('month') is-invalid @enderror" required>
                        @foreach($months as $num => $name)
                            <option value="{{ $num }}" {{ old('month', $currentMonth) == $num ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Imprest Request Type (Only categories with allocated Sub-Projects for this institution) -->
                <div class="col-md-4">
                    <label for="request_type" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Imprest Request Type <span class="text-danger">*</span>
                    </label>
                    @php
                        $typeOptionLabels = [
                            'recurrent'     => 'Recurrent',
                            'capital'       => 'Capital',
                            'line_ministry' => 'Line Ministry',
                        ];
                    @endphp
                    <select name="request_type" id="request_type" class="form-select fw-semibold border-primary @error('request_type') is-invalid @enderror" required>
                        <option value="">-- Select Request Type --</option>
                        @foreach($availableRequestTypes as $idx => $typeKey)
                            <option value="{{ $typeKey }}" {{ old('request_type') === $typeKey ? 'selected' : '' }}>
                                {{ $idx + 1 }}. {{ $typeOptionLabels[$typeKey] ?? ucfirst($typeKey) }}
                            </option>
                        @endforeach
                    </select>
                    @error('request_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Step 2: Prompt before Request Type is chosen -->
        <div id="selectTypePrompt" class="gov-card p-5 text-center text-muted mb-4">
            <i class="bi bi-ui-checks-grid fs-1 d-block mb-2 text-primary opacity-75"></i>
            <h6 class="fw-bold text-dark">Select an Imprest Request Type Above</h6>
            <p class="small mb-0">Choose an available Imprest Request Type above to load your institution's allocated items, check live allocation balances, and add your requested imprest items.</p>
        </div>

        <!-- Step 2B: Dynamic Request Items Container -->
        <div id="requestItemsSection" class="gov-card p-4 mb-4 d-none">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-list-ul fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">
                            <span id="selectedTypeTitle">Imprest</span> Items &mdash; Requested Imprest Amount
                        </h6>
                        <small class="text-muted">Click the <strong>+</strong> button to add multiple items under this request</small>
                    </div>
                </div>

            </div>

            <!-- Warning if no settings configured for selected category -->
            <div id="noSettingsAlert" class="alert alert-warning d-none align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>No Imprest Types configured for <span id="missingCatName"></span> yet!</strong>
                    Please add them first under <strong>Settings &rarr; Imprest Types</strong>.
                </div>
                <a href="{{ route('settings.imprest-types.index') }}" class="btn btn-warning btn-sm fw-semibold text-nowrap">
                    <i class="bi bi-sliders me-1"></i> Configure in Settings
                </a>
            </div>

            <!-- Dynamic Rows -->
            <div id="itemsContainer" class="d-flex flex-column gap-3">
                <!-- Rows dynamically injected via JS -->
            </div>

            <!-- Footer Bar: Quick + Button & Live Total -->
            <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
                <button type="button" id="addRequestItemBottomBtn" class="btn btn-outline-primary btn-sm fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i> Add Another Item
                </button>

                <div class="d-flex align-items-center gap-3 bg-light px-4 py-2 rounded-3 border">
                    <div class="text-end">
                        <span class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.7rem;">Total Requested Imprest Amount</span>
                        <span id="grandTotalDisplay" class="fw-bold font-monospace fs-4 text-success">LKR 0.00</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 mt-3 border-top d-flex justify-content-end gap-2">
                <a href="{{ route('imprests.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="button" id="openSummaryModalBtn" class="btn btn-success px-4 fw-semibold">
                    <i class="bi bi-send-check me-1"></i> Submit for Certification
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Request Item Card & Summary Modal Styles -->
<style>
    .request-item-card {
        background: #ffffff;
        border: 1px solid #dbe4ee;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(14, 41, 66, 0.04);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .request-item-card:hover,
    .request-item-card:focus-within {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(14, 41, 66, 0.06);
    }
    .item-position-strip {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3px solid var(--npc-primary, #0e2942);
        border-radius: 7px;
        padding: 0.55rem 0.9rem;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        transition: opacity 0.15s ease, border-color 0.15s ease, background-color 0.15s ease;
    }
    .item-position-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem 0.95rem;
    }
    .item-position-row + .item-position-row {
        padding-top: 0.45rem;
        border-top: 1px dashed #e2e8f0;
    }
    .item-position-strip.is-empty {
        opacity: 0.65;
    }
    .item-position-strip.is-excess {
        background: #fffbeb;
        border-color: #fde68a;
        border-left-color: #d97706;
    }
    .item-position-strip.is-excess .item-position-row + .item-position-row {
        border-top-color: #fde68a;
    }
    .item-pos-metric {
        display: inline-flex;
        align-items: baseline;
        gap: 0.35rem;
        font-size: 0.78rem;
        line-height: 1.4;
        white-space: nowrap;
    }
    .item-pos-metric i {
        font-size: 0.78rem;
    }
    .item-pos-label {
        color: #475569;
        font-weight: 500;
    }
    .item-pos-val {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-variant-numeric: tabular-nums;
        font-weight: 700;
        font-size: 0.8rem;
        letter-spacing: -0.01em;
    }
    .item-pos-val.val-net {
        color: #0e2942;
    }
    .item-pos-val.val-pending {
        color: #b45309;
    }
    .item-pos-val.val-balance {
        color: #1d4ed8;
    }
    .item-pos-val.val-balance.is-excess {
        color: #b45309;
    }
    .item-pos-val.val-received {
        color: #15803d;
    }
    .item-pos-val.val-month {
        color: #0f766e;
    }
    .item-pos-divider {
        width: 1px;
        height: 14px;
        background: #cbd5e1;
        flex-shrink: 0;
    }
    @media (max-width: 767.98px) {
        .item-pos-divider {
            display: none;
        }
        .item-pos-metric {
            white-space: normal;
        }
    }
    .imprest-summary-modal .modal-dialog {
        max-width: 920px;
    }
    .imprest-summary-modal .modal-content {
        border: 0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 24px 60px rgba(7, 23, 38, 0.28);
    }
    .imprest-summary-modal .summary-header {
        background: linear-gradient(135deg, var(--npc-primary, #0e2942) 0%, var(--npc-primary-light, #163e63) 100%);
        border-bottom: 3px solid var(--npc-accent, #c69214);
        padding: 1.25rem 1.5rem;
    }
    .imprest-summary-modal .summary-header-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--npc-accent, #c69214) 0%, #9b700c 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(198, 146, 20, 0.35);
    }
    .imprest-summary-modal .summary-overline {
        font-size: 0.68rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: var(--npc-accent-light, #e8b84b);
        font-weight: 700;
    }
    .imprest-summary-modal .summary-meta-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .imprest-summary-modal .summary-meta-label {
        font-size: 0.68rem;
        text-transform: uppercase;
        letter-spacing: 0.65px;
        color: #64748b;
        font-weight: 700;
        margin-bottom: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .imprest-summary-modal .summary-type-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #eaf1f8;
        color: var(--npc-primary, #0e2942);
        border: 1px solid #c5d8eb;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 0.25rem 0.65rem;
        border-radius: 999px;
    }
    .imprest-summary-modal .summary-table-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
    }
    .imprest-summary-modal .summary-table thead th {
        background: #f1f5f9;
        color: #475569;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #cbd5e1;
        white-space: nowrap;
    }
    .imprest-summary-modal .summary-table tbody td {
        padding: 0.85rem 1rem;
        vertical-align: middle;
        border-color: #f1f5f9;
        font-size: 0.86rem;
    }
    .imprest-summary-modal .summary-table tbody tr:hover {
        background-color: #fafcff;
    }
    .imprest-summary-modal .summary-row-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 6px;
        background: #f1f5f9;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 700;
    }
    .imprest-summary-modal .summary-amount {
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .imprest-summary-modal .summary-table tfoot td {
        background: #f8fafc;
        border-top: 2px solid #cbd5e1;
        padding: 0.9rem 1rem;
    }
    .imprest-summary-modal .summary-attestation {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3px solid var(--npc-primary, #0e2942);
        border-radius: 8px;
        padding: 0.7rem 0.95rem;
        font-size: 0.8rem;
        color: #475569;
    }
    .imprest-summary-modal .btn-confirm-submit {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        border: 0;
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(4, 120, 87, 0.25);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .imprest-summary-modal .btn-confirm-submit:hover {
        background: linear-gradient(135deg, #047857 0%, #065f46 100%);
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(4, 120, 87, 0.32);
    }
    @media (min-width: 768px) {
        .imprest-summary-modal .summary-meta-divider {
            border-right: 1px solid #e2e8f0;
        }
    }
</style>

<div class="modal fade imprest-summary-modal" id="imprestSummaryModal" tabindex="-1" aria-labelledby="imprestSummaryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <!-- Official Navy Header -->
            <div class="modal-header summary-header text-white align-items-start">
                <div class="d-flex align-items-center gap-3">
                    <div class="summary-header-icon">
                        <i class="bi bi-clipboard2-check-fill"></i>
                    </div>
                    <div>
                        <div class="summary-overline">Stage 1 &bull; Pre-Submission Verification</div>
                        <h5 class="modal-title fw-bold mb-1 text-white" id="imprestSummaryModalLabel">
                            Imprest Request Summary
                        </h5>
                        <p class="mb-0 small" style="color: rgba(255, 255, 255, 0.78); font-size: 0.8rem;">
                            Review all details, allocation balances, and requested amounts before forwarding for certification.
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white mt-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Structured Metadata Strip -->
                <div class="summary-meta-card p-3 mb-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-6 summary-meta-divider">
                            <div class="summary-meta-label">
                                <i class="bi bi-building text-secondary"></i> Provincial Institution
                            </div>
                            <div class="fw-bold text-dark" style="font-size: 0.92rem;" id="summaryInstitution">-</div>
                        </div>
                        <div class="col-md-3 summary-meta-divider">
                            <div class="summary-meta-label">
                                <i class="bi bi-calendar3 text-secondary"></i> Imprest Period
                            </div>
                            <div class="fw-semibold text-dark" style="font-size: 0.9rem;" id="summaryPeriod">-</div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-meta-label">
                                <i class="bi bi-layers text-secondary"></i> Request Type
                            </div>
                            <span class="summary-type-pill" id="summaryRequestType">-</span>
                        </div>
                    </div>
                </div>

                <!-- Excess Warning (if any item exceeds allocation balance) -->
                <div id="summaryBalanceWarning" class="alert alert-warning border-0 border-start border-4 border-warning py-2 px-3 small d-none mb-3">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-exclamation-triangle-fill text-warning mt-1"></i>
                        <div>
                            <strong class="text-dark">Allocation Balance Advisory:</strong>
                            One or more requested amounts exceed the currently displayed allocation balance. Treasury will review during verification.
                        </div>
                    </div>
                </div>

                <!-- Section Label -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.7px;">
                        <i class="bi bi-list-check me-1"></i>Itemized Request Breakdown
                    </span>
                    <span class="badge rounded-pill bg-light text-secondary border fw-semibold" id="summaryItemCountBadge">0 Items</span>
                </div>

                <!-- Itemized Summary Table -->
                <div class="table-responsive summary-table-wrap mb-3">
                    <table class="table summary-table mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 52px;">#</th>
                                <th>Imprest Item</th>
                                <th class="text-end">Balance Allocation</th>
                                <th class="text-end">Requested Amount</th>
                                <th class="ps-4" style="min-width: 170px;">Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="summaryTableBody">
                            <!-- Filled dynamically by JS -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end">
                                    <span class="text-uppercase fw-bold text-secondary" style="font-size: 0.75rem; letter-spacing: 0.6px;">
                                        Total Requested Imprest
                                    </span>
                                </td>
                                <td class="text-end font-monospace fw-bold fs-5 summary-amount" style="color: #047857;" id="summaryGrandTotal">LKR 0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Pre-submission Notice -->
                <div class="summary-attestation d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check fs-5 flex-shrink-0" style="color: var(--npc-primary, #0e2942);"></i>
                    <span>
                        By confirming, this imprest request will be logged and routed to <strong>Stage 2 (Institution Certification)</strong> for official review.
                    </span>
                </div>
            </div>

            <div class="modal-footer bg-light px-4 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary px-3 fw-medium" data-bs-dismiss="modal">
                    <i class="bi bi-arrow-left me-1"></i> Go Back &amp; Edit
                </button>
                <button type="button" id="confirmSubmitBtn" class="btn btn-confirm-submit px-4 py-2 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Submit for Certification
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const allSettingsByCategory = @json($allSettingsByCategory);
    const allocatedSubProjectsByInstitution = @json($allocatedSubProjectsByInstitution);
    let settingsByCategory = @json($settingsByCategory);
    const oldItems = @json($oldItems);
    const apiAvailabilityUrl = "{{ route('imprests.api.item-availability') }}";

    const form = document.getElementById('imprestRequestForm');
    const instInput = document.getElementById('institution_id');
    const fySelect = document.getElementById('financial_year_id');
    const monthSelect = document.getElementById('month');
    const requestTypeSelect = document.getElementById('request_type');

    const selectTypePrompt = document.getElementById('selectTypePrompt');
    const requestItemsSection = document.getElementById('requestItemsSection');
    const selectedTypeTitle = document.getElementById('selectedTypeTitle');
    const noSettingsAlert = document.getElementById('noSettingsAlert');
    const missingCatName = document.getElementById('missingCatName');
    const itemsContainer = document.getElementById('itemsContainer');
    const addBtn = document.getElementById('addRequestItemBtn');
    const addBottomBtn = document.getElementById('addRequestItemBottomBtn');
    const grandTotalDisplay = document.getElementById('grandTotalDisplay');
    const openSummaryBtn = document.getElementById('openSummaryModalBtn');
    const confirmSubmitBtn = document.getElementById('confirmSubmitBtn');

    const categoryLabels = {
        recurrent: 'Recurrent',
        capital: 'Capital',
        line_ministry: 'Line Ministry'
    };

    let rowCounter = 0;

    function formatLkr(num) {
        return 'LKR ' + Number(num || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function parseAmount(val) {
        if (val === null || val === undefined) return NaN;
        const cleaned = String(val).replace(/,/g, '').trim();
        if (cleaned === '' || cleaned === '.') return NaN;
        return parseFloat(cleaned);
    }

    function formatAmountInputValue(rawStr, padDecimals = false) {
        const cleaned = String(rawStr ?? '').replace(/[^\d.]/g, '');
        if (!cleaned) {
            return { formatted: '', raw: '' };
        }

        const firstDot = cleaned.indexOf('.');
        let intPart = firstDot === -1 ? cleaned : cleaned.slice(0, firstDot);
        const decPart = firstDot === -1 ? null : cleaned.slice(firstDot + 1).replace(/\./g, '').slice(0, 2);

        if (intPart === '' && decPart !== null) {
            intPart = '0';
        } else {
            intPart = intPart.replace(/^0+(?=\d)/, '');
        }

        const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        if (padDecimals) {
            const num = parseFloat(`${intPart}.${decPart ?? '00'}`);
            if (isNaN(num)) {
                return { formatted: '', raw: '' };
            }
            const fixed = num.toFixed(2);
            const [fInt, fDec] = fixed.split('.');
            return {
                formatted: `${fInt.replace(/\B(?=(\d{3})+(?!\d))/g, ',')}.${fDec}`,
                raw: fixed
            };
        }

        if (decPart !== null) {
            return {
                formatted: `${formattedInt}.${decPart}`,
                raw: decPart === '' ? intPart : `${intPart}.${decPart}`
            };
        }

        return {
            formatted: formattedInt,
            raw: intPart
        };
    }

    function syncAmountValidity(displayInput, rawInput) {
        if (!displayInput || !rawInput) return;
        const val = parseAmount(rawInput.value);
        if (displayInput.value.trim() === '') {
            displayInput.setCustomValidity('');
        } else if (isNaN(val) || val < 0.01) {
            displayInput.setCustomValidity('Please enter an amount of at least 0.01.');
        } else {
            displayInput.setCustomValidity('');
        }
    }

    function recalculateGrandTotal() {
        const rows = itemsContainer.querySelectorAll('.request-item-card');
        let total = 0;
        rows.forEach((row, idx) => {
            const numBadge = row.querySelector('.row-index-badge');
            if (numBadge) numBadge.textContent = '#' + (idx + 1);

            const amtRawInput = row.querySelector('.item-requested-amount-raw');
            const amtInput = row.querySelector('.item-requested-amount');
            const val = parseAmount(amtRawInput?.value || amtInput?.value);
            if (!isNaN(val) && val > 0) {
                total += val;
            }

            const removeBtn = row.querySelector('.remove-row-btn');
            if (removeBtn) {
                removeBtn.disabled = rows.length <= 1;
            }
        });

        grandTotalDisplay.textContent = formatLkr(total);
    }

    function getSelectedMonthName() {
        return monthSelect?.options[monthSelect.selectedIndex]?.text?.trim() || 'This Month';
    }

    function syncRowBalanceIndicator(row) {
        const strip = row.querySelector('.item-position-strip');
        const availDisplay = row.querySelector('.item-available-balance');
        const availRaw = parseFloat(row.querySelector('.item-available-raw')?.value || '0');
        const settingId = row.querySelector('.item-setting-select')?.value;
        const reqType = requestTypeSelect?.value;
        const reqAmt = parseAmount(
            row.querySelector('.item-requested-amount-raw')?.value ||
            row.querySelector('.item-requested-amount')?.value
        );

        const isExcess = Boolean(
            settingId &&
            reqType !== 'line_ministry' &&
            !isNaN(reqAmt) &&
            reqAmt > 0 &&
            reqAmt > availRaw
        );

        if (strip) {
            strip.classList.toggle('is-excess', isExcess);
        }
        if (availDisplay) {
            availDisplay.classList.toggle('is-excess', isExcess);
        }
    }

    function fetchRowAvailability(row) {
        const settingId = row.querySelector('.item-setting-select')?.value;
        const instId = instInput?.value;
        const fyId = fySelect?.value;
        const monthVal = monthSelect?.value || '';
        const strip = row.querySelector('.item-position-strip');
        const netDisplay = row.querySelector('.item-net-allocation');
        const netHidden = row.querySelector('.item-net-allocation-raw');
        const pendingDisplay = row.querySelector('.item-pending-requested');
        const pendingHidden = row.querySelector('.item-pending-requested-raw');
        const availDisplay = row.querySelector('.item-available-balance');
        const availHidden = row.querySelector('.item-available-raw');
        const receivedDisplay = row.querySelector('.item-received-imprest');
        const receivedHidden = row.querySelector('.item-received-imprest-raw');
        const monthDisplay = row.querySelector('.item-received-month');
        const monthHidden = row.querySelector('.item-received-month-raw');
        const monthLabel = row.querySelector('.item-month-label');

        if (monthLabel) {
            monthLabel.textContent = getSelectedMonthName();
        }

        const seq = String((parseInt(row.dataset.fetchSeq || '0', 10) || 0) + 1);
        row.dataset.fetchSeq = seq;

        if (!settingId || !instId || !fyId) {
            if (netDisplay) netDisplay.textContent = 'LKR 0.00';
            if (netHidden) netHidden.value = '0';
            if (pendingDisplay) pendingDisplay.textContent = 'LKR 0.00';
            if (pendingHidden) pendingHidden.value = '0';
            if (availDisplay) availDisplay.textContent = 'LKR 0.00';
            if (availHidden) availHidden.value = '0';
            if (receivedDisplay) receivedDisplay.textContent = 'LKR 0.00';
            if (receivedHidden) receivedHidden.value = '0';
            if (monthDisplay) monthDisplay.textContent = 'LKR 0.00';
            if (monthHidden) monthHidden.value = '0';
            if (strip) strip.classList.add('is-empty');
            syncRowBalanceIndicator(row);
            return;
        }

        if (strip) strip.classList.remove('is-empty');
        if (netDisplay) netDisplay.textContent = 'Checking...';
        if (pendingDisplay) pendingDisplay.textContent = 'Checking...';
        if (availDisplay) availDisplay.textContent = 'Checking...';
        if (receivedDisplay) receivedDisplay.textContent = 'Checking...';
        if (monthDisplay) monthDisplay.textContent = 'Checking...';

        const url = `${apiAvailabilityUrl}?institution_id=${encodeURIComponent(instId)}&financial_year_id=${encodeURIComponent(fyId)}&imprest_type_setting_id=${encodeURIComponent(settingId)}&month=${encodeURIComponent(monthVal)}`;

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(resp => {
                if (!resp.ok) throw new Error('Network error');
                return resp.json();
            })
            .then(data => {
                if (row.dataset.fetchSeq !== seq) return;

                const netAlloc = parseFloat(data.total_allocated || 0);
                const pendingReq = parseFloat(data.pending_requested || 0);
                const bal = parseFloat(data.available_balance || 0);
                const received = parseFloat(data.total_received_imprest || 0);
                const receivedMonth = parseFloat(data.released_for_month || 0);

                if (netHidden) netHidden.value = netAlloc;
                if (pendingHidden) pendingHidden.value = pendingReq;
                if (availHidden) availHidden.value = bal;
                if (receivedHidden) receivedHidden.value = received;
                if (monthHidden) monthHidden.value = receivedMonth;

                if (netDisplay) {
                    netDisplay.textContent = data.formatted_allocated !== undefined
                        ? 'LKR ' + data.formatted_allocated
                        : formatLkr(netAlloc);
                }
                if (pendingDisplay) {
                    pendingDisplay.textContent = data.formatted_pending_requested !== undefined
                        ? 'LKR ' + data.formatted_pending_requested
                        : formatLkr(pendingReq);
                }
                if (receivedDisplay) {
                    receivedDisplay.textContent = data.formatted_received_imprest !== undefined
                        ? 'LKR ' + data.formatted_received_imprest
                        : formatLkr(received);
                }
                if (monthDisplay) {
                    monthDisplay.textContent = data.formatted_released_for_month !== undefined
                        ? 'LKR ' + data.formatted_released_for_month
                        : formatLkr(receivedMonth);
                }
                if (availDisplay) {
                    if (data.is_line_ministry && bal === 0) {
                        availDisplay.textContent = 'Line Ministry Fund (LKR 0.00)';
                    } else {
                        availDisplay.textContent = 'LKR ' + data.formatted_available;
                    }
                }
                syncRowBalanceIndicator(row);
            })
            .catch(() => {
                if (row.dataset.fetchSeq !== seq) return;
                if (netDisplay) netDisplay.textContent = 'LKR 0.00';
                if (netHidden) netHidden.value = '0';
                if (pendingDisplay) pendingDisplay.textContent = 'LKR 0.00';
                if (pendingHidden) pendingHidden.value = '0';
                if (availDisplay) availDisplay.textContent = 'LKR 0.00';
                if (availHidden) availHidden.value = '0';
                if (receivedDisplay) receivedDisplay.textContent = 'LKR 0.00';
                if (receivedHidden) receivedHidden.value = '0';
                if (monthDisplay) monthDisplay.textContent = 'LKR 0.00';
                if (monthHidden) monthHidden.value = '0';
                syncRowBalanceIndicator(row);
            });
    }

    function buildSettingOptionsHtml(category, selectedId = '') {
        const list = settingsByCategory[category] || [];
        let html = `<option value="">-- Select ${categoryLabels[category] || ''} Item --</option>`;
        list.forEach(item => {
            const sel = String(item.id) === String(selectedId) ? 'selected' : '';
            html += `<option value="${item.id}" ${sel}>${item.label}</option>`;
        });
        return html;
    }

    function syncDuplicateItemOptions() {
        const selects = Array.from(itemsContainer.querySelectorAll('.item-setting-select'));

        selects.forEach(sel => {
            sel.setCustomValidity('');
            const selectedInOthers = new Set(
                selects
                    .filter(other => other !== sel && other.value !== '')
                    .map(other => String(other.value))
            );

            Array.from(sel.options).forEach(opt => {
                if (!opt.value) return;
                if (!opt.dataset.originalLabel) {
                    opt.dataset.originalLabel = opt.textContent;
                }
                const isUsedElsewhere = selectedInOthers.has(String(opt.value));
                opt.disabled = isUsedElsewhere;
                opt.textContent = isUsedElsewhere
                    ? `${opt.dataset.originalLabel} (Already selected)`
                    : opt.dataset.originalLabel;
            });
        });

        const category = requestTypeSelect.value;
        const availableCount = (settingsByCategory[category] || []).length;
        const limitReached = availableCount === 0 || selects.length >= availableCount;
        [addBtn, addBottomBtn].forEach(btn => {
            if (!btn) return;
            btn.disabled = limitReached;
            btn.title = limitReached && availableCount > 0
                ? 'All available imprest items have been added'
                : '';
        });
    }

    function addItemRow(category, preset = {}) {
        const idx = rowCounter++;
        const card = document.createElement('div');
        card.className = 'request-item-card p-3';

        const optionsHtml = buildSettingOptionsHtml(category, preset.imprest_type_setting_id || '');
        const presetAmt = preset.requested_amount !== undefined && preset.requested_amount !== null && preset.requested_amount !== ''
            ? formatAmountInputValue(preset.requested_amount, true)
            : { formatted: '', raw: '' };
        const remVal = preset.remarks !== undefined && preset.remarks !== null ? preset.remarks : '';
        const selectedMonthName = getSelectedMonthName();
        const isEmptyClass = preset.imprest_type_setting_id ? '' : 'is-empty';

        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle row-index-badge">#1</span>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 remove-row-btn" title="Remove Item">
                    <i class="bi bi-trash"></i> Remove
                </button>
            </div>
            <div class="row g-3 align-items-end">
                <div class="col-lg-7 col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1">
                        Select ${categoryLabels[category] || 'Imprest'} Item <span class="text-danger">*</span>
                    </label>
                    <select name="items[${idx}][imprest_type_setting_id]" class="form-select form-select-sm item-setting-select" required>
                        ${optionsHtml}
                    </select>
                </div>
                <div class="col-lg-5 col-md-6">
                    <label class="form-label small fw-bold text-dark mb-1">
                        Request Amount (LKR) <span class="text-danger">*</span>
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light fw-bold text-secondary">LKR</span>
                        <input type="hidden"
                               name="items[${idx}][requested_amount]"
                               class="item-requested-amount-raw"
                               value="${presetAmt.raw}">
                        <input type="text"
                               inputmode="decimal"
                               autocomplete="off"
                               class="form-control font-monospace fw-bold text-success text-end item-requested-amount"
                               value="${presetAmt.formatted}"
                               placeholder="0.00"
                               required>
                    </div>
                </div>
                <div class="col-12">
                    <input type="hidden" class="item-net-allocation-raw" value="0">
                    <input type="hidden" class="item-pending-requested-raw" value="0">
                    <input type="hidden" class="item-available-raw" value="0">
                    <input type="hidden" class="item-received-imprest-raw" value="0">
                    <input type="hidden" class="item-received-month-raw" value="0">
                    <div class="item-position-strip ${isEmptyClass}">
                        <div class="item-position-row">
                            <span class="item-pos-metric" title="Approved Allocation + Supplementary − Withdrawal">
                                <i class="bi bi-bank" style="color: #0e2942;"></i>
                                <span class="item-pos-label">Net Allocation:</span>
                                <span class="item-pos-val val-net item-net-allocation">LKR 0.00</span>
                            </span>
                            <span class="item-pos-divider" aria-hidden="true"></span>
                            <span class="item-pos-metric" title="Submitted, Certified, or Verified requests awaiting Treasury payment">
                                <i class="bi bi-hourglass-split" style="color: #b45309;"></i>
                                <span class="item-pos-label">Already Requested (Not Paid):</span>
                                <span class="item-pos-val val-pending item-pending-requested">LKR 0.00</span>
                            </span>
                            <span class="item-pos-divider" aria-hidden="true"></span>
                            <span class="item-pos-metric" title="Net Allocation − Imprest Received − Already Requested (Not Paid)">
                                <i class="bi bi-wallet2 text-primary"></i>
                                <span class="item-pos-label">Balance Allocation:</span>
                                <span class="item-pos-val val-balance item-available-balance">LKR 0.00</span>
                            </span>
                        </div>
                        <div class="item-position-row">
                            <span class="item-pos-metric">
                                <i class="bi bi-check-circle text-success"></i>
                                <span class="item-pos-label">Imprest Received up to now:</span>
                                <span class="item-pos-val val-received item-received-imprest">LKR 0.00</span>
                            </span>
                            <span class="item-pos-divider" aria-hidden="true"></span>
                            <span class="item-pos-metric">
                                <i class="bi bi-calendar-check" style="color: #0f766e;"></i>
                                <span class="item-pos-label">Imprest Received for this Month (<span class="item-month-label">${selectedMonthName}</span>):</span>
                                <span class="item-pos-val val-month item-received-month">LKR 0.00</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold text-dark mb-1">
                        Remarks
                    </label>
                    <textarea name="items[${idx}][remarks]"
                              rows="2"
                              class="form-control form-control-sm item-remarks"
                              placeholder="Enter purpose / remarks for this item...">${remVal}</textarea>
                </div>
            </div>
        `;

        itemsContainer.appendChild(card);

        const settingSelect = card.querySelector('.item-setting-select');
        const amtInput = card.querySelector('.item-requested-amount');
        const amtRawInput = card.querySelector('.item-requested-amount-raw');
        const removeBtn = card.querySelector('.remove-row-btn');

        settingSelect.addEventListener('change', function () {
            const val = this.value;
            if (val) {
                const isDuplicate = Array.from(itemsContainer.querySelectorAll('.item-setting-select'))
                    .some(other => other !== this && String(other.value) === String(val));
                if (isDuplicate) {
                    this.value = '';
                    syncDuplicateItemOptions();
                    fetchRowAvailability(card);
                    this.setCustomValidity('The same imprest item cannot be selected more than once.');
                    this.reportValidity();
                    return;
                }
            }
            syncDuplicateItemOptions();
            fetchRowAvailability(card);
        });

        amtInput.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && this.selectionStart === this.selectionEnd && this.selectionStart > 0) {
                if (this.value[this.selectionStart - 1] === ',') {
                    this.setSelectionRange(this.selectionStart - 1, this.selectionStart - 1);
                }
            }
        });

        amtInput.addEventListener('input', function () {
            const cursorPos = this.selectionStart ?? this.value.length;
            const beforeCursor = this.value.slice(0, cursorPos);
            const hadLeadingDot = /^\s*\./.test(beforeCursor);
            const significantBefore = beforeCursor.replace(/[^\d.]/g, '').length + (hadLeadingDot ? 1 : 0);

            const { formatted, raw } = formatAmountInputValue(this.value, false);
            this.value = formatted;
            amtRawInput.value = raw;

            let newPos = 0;
            let seen = 0;
            while (newPos < formatted.length && seen < significantBefore) {
                if (/[\d.]/.test(formatted[newPos])) {
                    seen++;
                }
                newPos++;
            }
            this.setSelectionRange(newPos, newPos);

            syncAmountValidity(this, amtRawInput);
            syncRowBalanceIndicator(card);
            recalculateGrandTotal();
        });

        amtInput.addEventListener('blur', function () {
            if (this.value.trim() === '') {
                amtRawInput.value = '';
                syncAmountValidity(this, amtRawInput);
                syncRowBalanceIndicator(card);
                recalculateGrandTotal();
                return;
            }
            const { formatted, raw } = formatAmountInputValue(this.value, true);
            this.value = formatted;
            amtRawInput.value = raw;
            syncAmountValidity(this, amtRawInput);
            syncRowBalanceIndicator(card);
            recalculateGrandTotal();
        });

        removeBtn.addEventListener('click', function () {
            if (itemsContainer.querySelectorAll('.request-item-card').length > 1) {
                card.remove();
                recalculateGrandTotal();
                syncDuplicateItemOptions();
            }
        });

        if (preset.imprest_type_setting_id) {
            fetchRowAvailability(card);
        }

        recalculateGrandTotal();
        syncDuplicateItemOptions();
    }

    function renderCategorySection(category, presetItems = []) {
        itemsContainer.innerHTML = '';

        if (!category) {
            selectTypePrompt.classList.remove('d-none');
            requestItemsSection.classList.add('d-none');
            return;
        }

        selectTypePrompt.classList.add('d-none');
        requestItemsSection.classList.remove('d-none');
        selectedTypeTitle.textContent = categoryLabels[category] || category;

        const list = settingsByCategory[category] || [];
        if (list.length === 0) {
            noSettingsAlert.classList.remove('d-none');
            noSettingsAlert.classList.add('d-flex');
            missingCatName.textContent = categoryLabels[category] || category;
        } else {
            noSettingsAlert.classList.add('d-none');
            noSettingsAlert.classList.remove('d-flex');
        }

        if (presetItems.length > 0) {
            presetItems.forEach(item => addItemRow(category, item));
        } else {
            addItemRow(category);
        }
    }

    requestTypeSelect.addEventListener('change', function () {
        renderCategorySection(this.value);
    });

    function syncTypesForInstitution(instId) {
        const allocatedIds = (allocatedSubProjectsByInstitution[String(instId)] || []).map(Number);
        const filtered = { recurrent: [], capital: [], line_ministry: [] };

        ['recurrent', 'capital', 'line_ministry'].forEach(cat => {
            const items = allSettingsByCategory[cat] || [];
            filtered[cat] = instId
                ? items.filter(it => it.sub_project_id && allocatedIds.includes(Number(it.sub_project_id)))
                : items;
        });

        settingsByCategory = filtered;

        // Rebuild Imprest Request Type dropdown to only show categories available for this institution
        const prevType = requestTypeSelect.value;
        requestTypeSelect.innerHTML = '<option value="">-- Select Request Type --</option>';
        let num = 1;
        let stillValid = false;
        ['recurrent', 'capital', 'line_ministry'].forEach(cat => {
            if ((settingsByCategory[cat] || []).length > 0) {
                const opt = document.createElement('option');
                opt.value = cat;
                opt.textContent = `${num++}. ${categoryLabels[cat]}`;
                if (cat === prevType) {
                    opt.selected = true;
                    stillValid = true;
                }
                requestTypeSelect.appendChild(opt);
            }
        });

        if (stillValid) {
            renderCategorySection(prevType);
        } else {
            requestTypeSelect.value = '';
            renderCategorySection('');
        }
    }

    // Re-filter available types & items if Institution changes (Central Treasury users)
    if (instInput && instInput.tagName === 'SELECT') {
        instInput.addEventListener('change', function () {
            syncTypesForInstitution(this.value);
        });
        if (instInput.value) {
            syncTypesForInstitution(instInput.value);
        }
    }
    if (fySelect && fySelect.tagName === 'SELECT') {
        fySelect.addEventListener('change', function () {
            itemsContainer.querySelectorAll('.request-item-card').forEach(fetchRowAvailability);
        });
    }
    if (monthSelect) {
        monthSelect.addEventListener('change', function () {
            const mName = getSelectedMonthName();
            itemsContainer.querySelectorAll('.request-item-card').forEach(card => {
                const lbl = card.querySelector('.item-month-label');
                if (lbl) lbl.textContent = mName;
                fetchRowAvailability(card);
            });
        });
    }

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            const category = requestTypeSelect.value;
            const availableCount = (settingsByCategory[category] || []).length;
            const currentCount = itemsContainer.querySelectorAll('.request-item-card').length;
            if (category && currentCount < availableCount) {
                addItemRow(category);
            }
        });
    }

    if (addBottomBtn) {
        addBottomBtn.addEventListener('click', function () {
            const category = requestTypeSelect.value;
            const availableCount = (settingsByCategory[category] || []).length;
            const currentCount = itemsContainer.querySelectorAll('.request-item-card').length;
            if (category && currentCount < availableCount) {
                addItemRow(category);
            }
        });
    }

    // Open Summary Modal before actually submitting!
    openSummaryBtn.addEventListener('click', function () {
        const rows = itemsContainer.querySelectorAll('.request-item-card');
        rows.forEach(row => {
            row.querySelector('.item-setting-select')?.setCustomValidity('');
            syncAmountValidity(
                row.querySelector('.item-requested-amount'),
                row.querySelector('.item-requested-amount-raw')
            );
        });

        if (!form.reportValidity()) {
            return;
        }

        if (rows.length === 0) {
            alert('Please add at least one imprest item.');
            return;
        }

        const seenIds = new Set();
        for (const row of rows) {
            const sel = row.querySelector('.item-setting-select');
            const val = sel?.value;
            if (val) {
                if (seenIds.has(val)) {
                    sel.setCustomValidity('The same imprest item cannot be selected more than once.');
                    sel.reportValidity();
                    return;
                }
                seenIds.add(val);
            }
        }

        // Populate Modal Header Metadata
        let instLabel = '-';
        if (instInput.tagName === 'SELECT') {
            instLabel = instInput.options[instInput.selectedIndex]?.text || '-';
        } else {
            instLabel = instInput.getAttribute('data-label') || '-';
        }
        document.getElementById('summaryInstitution').textContent = instLabel;

        const fyText = (fySelect.tagName === 'SELECT')
            ? (fySelect.options[fySelect.selectedIndex]?.text || '')
            : (fySelect.getAttribute('data-label') || '');
        const monthText = monthSelect.options[monthSelect.selectedIndex]?.text || '';
        document.getElementById('summaryPeriod').textContent = `${monthText} • ${fyText}`;

        const reqType = requestTypeSelect.value;
        document.getElementById('summaryRequestType').textContent = categoryLabels[reqType] || reqType;

        const itemCountBadge = document.getElementById('summaryItemCountBadge');
        if (itemCountBadge) {
            itemCountBadge.textContent = `${rows.length} ${rows.length === 1 ? 'Item' : 'Items'}`;
        }

        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        // Populate Itemized Summary Table
        const tbody = document.getElementById('summaryTableBody');
        tbody.innerHTML = '';

        let grandTotal = 0;
        let hasExcess = false;

        rows.forEach((row, idx) => {
            const sel = row.querySelector('.item-setting-select');
            const selectedOption = sel.options[sel.selectedIndex];
            const itemName = selectedOption?.dataset?.originalLabel || selectedOption?.text || '-';
            const availText = row.querySelector('.item-available-balance')?.textContent?.trim() || 'LKR 0.00';
            const availRaw = parseFloat(row.querySelector('.item-available-raw')?.value || '0');
            const reqAmt = parseAmount(
                row.querySelector('.item-requested-amount-raw')?.value ||
                row.querySelector('.item-requested-amount')?.value
            ) || 0;
            const remarks = row.querySelector('.item-remarks')?.value?.trim() || '';

            grandTotal += reqAmt;
            const isRowExcess = reqType !== 'line_ministry' && reqAmt > availRaw;
            if (isRowExcess) {
                hasExcess = true;
            }

            const tr = document.createElement('tr');
            if (isRowExcess) {
                tr.classList.add('table-warning');
            }
            tr.innerHTML = `
                <td class="text-center">
                    <span class="summary-row-num">${idx + 1}</span>
                </td>
                <td class="fw-semibold text-dark">${escapeHtml(itemName)}</td>
                <td class="text-end font-monospace summary-amount" style="color: #1e40af;">${escapeHtml(availText)}</td>
                <td class="text-end font-monospace fw-bold summary-amount" style="color: ${isRowExcess ? '#b45309' : '#047857'};">
                    ${isRowExcess ? '<i class="bi bi-exclamation-circle-fill me-1" title="Exceeds Allocation Balance"></i>' : ''}${formatLkr(reqAmt)}
                </td>
                <td class="ps-4 small ${remarks ? 'text-secondary' : 'text-muted fst-italic'}">${remarks ? escapeHtml(remarks) : 'No remarks'}</td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById('summaryGrandTotal').textContent = formatLkr(grandTotal);

        const warnBox = document.getElementById('summaryBalanceWarning');
        if (hasExcess) {
            warnBox.classList.remove('d-none');
        } else {
            warnBox.classList.add('d-none');
        }

        const modalEl = document.getElementById('imprestSummaryModal');
        const summaryModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        summaryModal.show();
    });

    // Confirm button inside modal submits the form
    confirmSubmitBtn.addEventListener('click', function () {
        confirmSubmitBtn.disabled = true;
        confirmSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Submitting...';
        form.submit();
    });

    // Restore old input on validation failure
    if (requestTypeSelect.value) {
        renderCategorySection(requestTypeSelect.value, oldItems);
    }
});
</script>
@endsection
