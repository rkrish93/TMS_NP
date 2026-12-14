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
                    <small class="text-muted">Select institution, financial period, and Imprest Request Type</small>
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
            <p class="small mb-0">Choose an available Imprest Request Type above to load your institution's allocated items, check live available balances, and add your requested imprest items.</p>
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

<!-- Summary Confirmation Modal (Shown BEFORE storing!) -->
<div class="modal fade" id="imprestSummaryModal" tabindex="-1" aria-labelledby="imprestSummaryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="imprestSummaryModalLabel">
                        <i class="bi bi-clipboard-check-fill me-2"></i>Imprest Request Summary &mdash; Review Before Submission
                    </h5>
                    <small class="opacity-75">Please verify all entered items, balances, and amounts before submitting for certification.</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Header Meta Summary -->
                <div class="row g-2 mb-3 p-3 rounded-3 bg-light border" style="font-size: 0.84rem;">
                    <div class="col-md-5">
                        <span class="text-muted d-block small">Institution:</span>
                        <strong class="text-dark" id="summaryInstitution">-</strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted d-block small">Period:</span>
                        <strong class="text-dark" id="summaryPeriod">-</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted d-block small">Request Type:</span>
                        <span class="badge bg-primary px-2 py-1" id="summaryRequestType">-</span>
                    </div>
                </div>

                <!-- Excess Warning (if any item exceeds available balance) -->
                <div id="summaryBalanceWarning" class="alert alert-warning py-2 px-3 small d-none mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Note:</strong> One or more requested amounts exceed the currently displayed available balance. Treasury will review during verification.
                </div>

                <!-- Itemized Summary Table -->
                <div class="table-responsive border rounded">
                    <table class="table table-sm align-middle mb-0" style="font-size: 0.84rem;">
                        <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem;">
                            <tr>
                                <th class="ps-3" style="width: 40px;">#</th>
                                <th>Imprest Item</th>
                                <th class="text-end" style="width: 155px;">Available Balance</th>
                                <th class="text-end" style="width: 155px;">Requested Amount</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="summaryTableBody">
                            <!-- Filled dynamically by JS -->
                        </tbody>
                        <tfoot class="table-light border-top">
                            <tr>
                                <td colspan="3" class="text-end fw-bold text-dark text-uppercase py-2">Total Requested Imprest:</td>
                                <td class="text-end fw-bold font-monospace fs-6 text-success py-2" id="summaryGrandTotal">LKR 0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="modal-footer bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    <i class="bi bi-arrow-left me-1"></i> Go Back &amp; Edit
                </button>
                <button type="button" id="confirmSubmitBtn" class="btn btn-success px-4 fw-bold">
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

    function recalculateGrandTotal() {
        const rows = itemsContainer.querySelectorAll('.request-item-card');
        let total = 0;
        rows.forEach((row, idx) => {
            const numBadge = row.querySelector('.row-index-badge');
            if (numBadge) numBadge.textContent = '#' + (idx + 1);

            const amtInput = row.querySelector('.item-requested-amount');
            const val = parseFloat(amtInput?.value);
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

    function fetchRowAvailability(row) {
        const settingId = row.querySelector('.item-setting-select')?.value;
        const instId = instInput?.value;
        const fyId = fySelect?.value;
        const availDisplay = row.querySelector('.item-available-balance');
        const availHidden = row.querySelector('.item-available-raw');

        if (!settingId || !instId || !fyId) {
            availDisplay.value = 'LKR 0.00';
            availHidden.value = '0';
            return;
        }

        availDisplay.value = 'Checking...';

        const url = `${apiAvailabilityUrl}?institution_id=${encodeURIComponent(instId)}&financial_year_id=${encodeURIComponent(fyId)}&imprest_type_setting_id=${encodeURIComponent(settingId)}`;

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(resp => {
                if (!resp.ok) throw new Error('Network error');
                return resp.json();
            })
            .then(data => {
                const bal = parseFloat(data.available_balance || 0);
                availHidden.value = bal;
                if (data.is_line_ministry && bal === 0) {
                    availDisplay.value = 'Line Ministry Fund (LKR 0.00)';
                } else {
                    availDisplay.value = 'LKR ' + data.formatted_available;
                }
            })
            .catch(() => {
                availDisplay.value = 'LKR 0.00';
                availHidden.value = '0';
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

    function addItemRow(category, preset = {}) {
        const idx = rowCounter++;
        const card = document.createElement('div');
        card.className = 'request-item-card p-3 rounded-3 border bg-light bg-opacity-50';

        const optionsHtml = buildSettingOptionsHtml(category, preset.imprest_type_setting_id || '');
        const amtVal = preset.requested_amount !== undefined && preset.requested_amount !== null ? preset.requested_amount : '';
        const remVal = preset.remarks !== undefined && preset.remarks !== null ? preset.remarks : '';

        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle row-index-badge">#1</span>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 remove-row-btn" title="Remove Item">
                    <i class="bi bi-trash"></i> Remove
                </button>
            </div>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label small fw-bold text-dark mb-1">
                        Select ${categoryLabels[category] || 'Imprest'} Item <span class="text-danger">*</span>
                    </label>
                    <select name="items[${idx}][imprest_type_setting_id]" class="form-select form-select-sm item-setting-select" required>
                        ${optionsHtml}
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-dark mb-1">
                        Available Balance (LKR)
                    </label>
                    <input type="hidden" class="item-available-raw" value="0">
                    <input type="text" class="form-control form-control-sm font-monospace fw-bold text-primary bg-white item-available-balance" value="LKR 0.00" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-dark mb-1">
                        Request Amount (LKR) <span class="text-danger">*</span>
                    </label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white fw-bold">LKR</span>
                        <input type="number"
                               step="0.01"
                               min="0.01"
                               name="items[${idx}][requested_amount]"
                               class="form-control font-monospace fw-bold text-success text-end item-requested-amount"
                               value="${amtVal}"
                               placeholder="0.00"
                               required>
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
        const removeBtn = card.querySelector('.remove-row-btn');

        settingSelect.addEventListener('change', function () {
            fetchRowAvailability(card);
        });

        amtInput.addEventListener('input', recalculateGrandTotal);

        removeBtn.addEventListener('click', function () {
            if (itemsContainer.querySelectorAll('.request-item-card').length > 1) {
                card.remove();
                recalculateGrandTotal();
            }
        });

        if (preset.imprest_type_setting_id) {
            fetchRowAvailability(card);
        }

        recalculateGrandTotal();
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

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            if (requestTypeSelect.value) {
                addItemRow(requestTypeSelect.value);
            }
        });
    }

    if (addBottomBtn) {
        addBottomBtn.addEventListener('click', function () {
            if (requestTypeSelect.value) {
                addItemRow(requestTypeSelect.value);
            }
        });
    }

    // Open Summary Modal before actually submitting!
    openSummaryBtn.addEventListener('click', function () {
        if (!form.reportValidity()) {
            return;
        }

        const rows = itemsContainer.querySelectorAll('.request-item-card');
        if (rows.length === 0) {
            alert('Please add at least one imprest item.');
            return;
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

        // Populate Itemized Summary Table
        const tbody = document.getElementById('summaryTableBody');
        tbody.innerHTML = '';

        let grandTotal = 0;
        let hasExcess = false;

        rows.forEach((row, idx) => {
            const sel = row.querySelector('.item-setting-select');
            const itemName = sel.options[sel.selectedIndex]?.text || '-';
            const availText = row.querySelector('.item-available-balance')?.value || 'LKR 0.00';
            const availRaw = parseFloat(row.querySelector('.item-available-raw')?.value || '0');
            const reqAmt = parseFloat(row.querySelector('.item-requested-amount')?.value || '0');
            const remarks = row.querySelector('.item-remarks')?.value?.trim() || '-';

            grandTotal += reqAmt;
            if (reqType !== 'line_ministry' && reqAmt > availRaw) {
                hasExcess = true;
            }

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="ps-3 text-muted fw-semibold">${idx + 1}</td>
                <td class="fw-semibold text-dark">${itemName}</td>
                <td class="text-end font-monospace text-primary">${availText}</td>
                <td class="text-end font-monospace fw-bold text-success">${formatLkr(reqAmt)}</td>
                <td class="text-muted small">${remarks}</td>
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
