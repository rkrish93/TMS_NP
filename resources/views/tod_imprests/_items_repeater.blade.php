@php
    $initialItems = old('items');
    if (is_null($initialItems)) {
        if (isset($receipt) && $receipt->items->isNotEmpty()) {
            $initialItems = $receipt->items->map(fn($it) => [
                'imprest_type_id'     => $it->imprest_type_id,
                'imprest_sub_type_id' => $it->imprest_sub_type_id,
                'amount'              => $it->amount,
                'remarks'             => $it->remarks,
            ])->toArray();
        } elseif (isset($receipt)) {
            $initialItems = [[
                'imprest_type_id'     => $receipt->imprest_type_id,
                'imprest_sub_type_id' => $receipt->imprest_sub_type_id,
                'amount'              => $receipt->received_amount,
                'remarks'             => '',
            ]];
        } else {
            $initialItems = [[
                'imprest_type_id'     => '',
                'imprest_sub_type_id' => '',
                'amount'              => '',
                'remarks'             => '',
            ]];
        }
    }

    $typesJson = $mainTypes->map(function ($mType) {
        return [
            'id'       => $mType->id,
            'name'     => $mType->name,
            'code'     => $mType->code,
            'category' => $mType->category,
            'subTypes' => $mType->subTypes->map(fn($s) => [
                'id'   => $s->id,
                'name' => $s->name,
                'code' => $s->code,
            ])->values()->all(),
        ];
    })->values()->all();
@endphp

<!-- Imprest Types & Amounts Dynamic Section -->
<div class="mt-4 pt-3 border-top">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">
                <i class="bi bi-layers-fill text-primary me-1"></i>Types of Imprest &amp; Amounts <span class="text-danger">*</span>
            </h6>
            <small class="text-muted">Add one or more imprest types received under this reference. Total amount is calculated automatically.</small>
        </div>
        <button type="button" id="addImprestItemBtn" class="btn btn-sm btn-outline-primary fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> Add Type
        </button>
    </div>

    <div class="table-responsive border rounded-3 bg-white">
        <table class="table table-sm align-middle mb-0" id="imprestItemsTable">
            <thead class="table-light text-muted" style="font-size: 0.74rem; text-transform: uppercase;">
                <tr>
                    <th class="ps-3" style="width: 40px;">#</th>
                    <th style="min-width: 190px;">Type of Imprest <span class="text-danger">*</span></th>
                    <th style="min-width: 190px;">Sub-Type <span class="fw-normal">(Optional)</span></th>
                    <th style="min-width: 170px;">Amount (LKR) <span class="text-danger">*</span></th>
                    <th class="text-center pe-2" style="width: 50px;"></th>
                </tr>
            </thead>
            <tbody id="imprestItemsBody">
                <!-- Rows rendered by JS -->
            </tbody>
            <tfoot class="table-light border-top">
                <tr>
                    <td colspan="3" class="ps-3 py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="text-muted small">
                                <span id="imprestItemCountBadge" class="badge bg-primary-subtle text-primary border border-primary-subtle me-1">1 type</span>
                                Auto-calculated total received imprest
                            </span>
                            <strong class="text-dark text-uppercase" style="font-size: 0.82rem;">Total Received Imprest:</strong>
                        </div>
                    </td>
                    <td colspan="2" class="text-end pe-3 py-3">
                        <div id="totalImprestDisplay" class="fw-bold font-monospace fs-5 text-success text-nowrap">
                            LKR 0.00
                        </div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const mainTypes = @json($typesJson);
    const initialItems = @json(array_values($initialItems));

    const tbody = document.getElementById('imprestItemsBody');
    const addBtn = document.getElementById('addImprestItemBtn');
    const totalDisplay = document.getElementById('totalImprestDisplay');
    const sideTotalDisplay = document.getElementById('sideTotalImprestDisplay');
    const countBadge = document.getElementById('imprestItemCountBadge');

    let rowIndex = 0;

    function formatLkr(value) {
        return 'LKR ' + Number(value || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function populateSubTypes(typeSelect, subTypeSelect, selectedSubTypeId = '') {
        const selectedTypeId = parseInt(typeSelect.value, 10);
        subTypeSelect.innerHTML = '';

        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = selectedTypeId ? '-- Select Sub-Type (Optional) --' : '-- Select Type First --';
        subTypeSelect.appendChild(defaultOpt);

        const matchedType = mainTypes.find(t => t.id === selectedTypeId);
        if (matchedType && matchedType.subTypes.length > 0) {
            matchedType.subTypes.forEach(st => {
                const opt = document.createElement('option');
                opt.value = st.id;
                opt.textContent = `${st.name} (${st.code})`;
                if (String(st.id) === String(selectedSubTypeId)) {
                    opt.selected = true;
                }
                subTypeSelect.appendChild(opt);
            });
        }
    }

    function recalculateTotal() {
        const rows = tbody.querySelectorAll('tr.imprest-item-row');
        let sum = 0;

        rows.forEach((row, idx) => {
            const numCell = row.querySelector('.row-number');
            if (numCell) numCell.textContent = idx + 1;

            const amtInput = row.querySelector('.item-amount-input');
            const val = parseFloat(amtInput?.value);
            if (!isNaN(val) && val > 0) {
                sum += val;
            }

            const removeBtn = row.querySelector('.remove-item-btn');
            if (removeBtn) {
                removeBtn.disabled = rows.length <= 1;
            }
        });

        const formatted = formatLkr(sum);
        if (totalDisplay) totalDisplay.textContent = formatted;
        if (sideTotalDisplay) sideTotalDisplay.textContent = formatted;
        if (countBadge) {
            countBadge.textContent = rows.length + (rows.length === 1 ? ' type' : ' types');
        }
    }

    function createRow(itemData = {}) {
        const idx = rowIndex++;
        const tr = document.createElement('tr');
        tr.className = 'imprest-item-row';

        let mainTypeOptions = '<option value="">-- Select Type --</option>';
        mainTypes.forEach(t => {
            const selected = String(t.id) === String(itemData.imprest_type_id || '') ? 'selected' : '';
            mainTypeOptions += `<option value="${t.id}" ${selected}>${t.name} (${t.code})</option>`;
        });

        const amountVal = itemData.amount !== undefined && itemData.amount !== null && itemData.amount !== ''
            ? itemData.amount
            : '';

        tr.innerHTML = `
            <td class="ps-3 text-muted fw-semibold row-number" style="font-size: 0.8rem;"></td>
            <td>
                <select name="items[${idx}][imprest_type_id]" class="form-select form-select-sm item-type-select" required>
                    ${mainTypeOptions}
                </select>
            </td>
            <td>
                <select name="items[${idx}][imprest_sub_type_id]" class="form-select form-select-sm item-subtype-select">
                    <option value="">-- Select Type First --</option>
                </select>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light fw-semibold">LKR</span>
                    <input type="number"
                           step="0.01"
                           min="0.01"
                           name="items[${idx}][amount]"
                           class="form-control font-monospace fw-bold text-end text-success item-amount-input"
                           value="${amountVal}"
                           placeholder="0.00"
                           required>
                </div>
            </td>
            <td class="text-center pe-2">
                <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn" title="Remove row">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);

        const typeSelect = tr.querySelector('.item-type-select');
        const subTypeSelect = tr.querySelector('.item-subtype-select');
        const amountInput = tr.querySelector('.item-amount-input');
        const removeBtn = tr.querySelector('.remove-item-btn');

        populateSubTypes(typeSelect, subTypeSelect, itemData.imprest_sub_type_id || '');

        typeSelect.addEventListener('change', function () {
            populateSubTypes(typeSelect, subTypeSelect, '');
        });

        amountInput.addEventListener('input', recalculateTotal);

        removeBtn.addEventListener('click', function () {
            if (tbody.querySelectorAll('tr.imprest-item-row').length > 1) {
                tr.remove();
                recalculateTotal();
            }
        });

        recalculateTotal();
    }

    addBtn.addEventListener('click', function () {
        createRow();
    });

    if (initialItems.length > 0) {
        initialItems.forEach(item => createRow(item));
    } else {
        createRow();
    }
});
</script>
