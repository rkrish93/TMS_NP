@extends('layouts.app')

@section('title', 'Requisition Imprest from TOD - Northern Provincial Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tod-imprests.index') }}" class="text-decoration-none">Imprest from TOD</a></li>
                    <li class="breadcrumb-item active" aria-current="page">New Requisition</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-bank2 text-primary me-2"></i>Requisition Imprest from TOD
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official cash imprest application submitted by Northern Provincial Treasury to Department of Treasury Operations (TOD), General Treasury, Colombo
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to TOD Imprests
            </a>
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

    <form action="{{ route('tod-imprests.store') }}" method="POST">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Parameters -->
            <div class="col-lg-7">
                <div class="gov-card p-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-file-earmark-text fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">TOD Requisition Parameters</h6>
                            <small class="text-muted">Target vote, accounting head, and central treasury cash requirements</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Financial Year -->
                        <div class="col-md-6">
                            <label for="financial_year_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Financial Year <span class="text-danger">*</span>
                            </label>
                            <select name="financial_year_id" id="financial_year_id" class="form-select @error('financial_year_id') is-invalid @enderror" required>
                                @foreach($financialYears as $fy)
                                    <option value="{{ $fy->id }}" {{ old('financial_year_id', $activeYear?->id) == $fy->id ? 'selected' : '' }}>
                                        FY {{ $fy->year }} {{ $fy->is_active ? '(Active)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('financial_year_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Month -->
                        <div class="col-md-6">
                            <label for="month" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Target Month <span class="text-danger">*</span>
                            </label>
                            <select name="month" id="month" class="form-select @error('month') is-invalid @enderror" required>
                                @php
                                    $months = [
                                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                                    ];
                                    $currentMonth = (int) date('n');
                                @endphp
                                @foreach($months as $num => $name)
                                    <option value="{{ $num }}" {{ old('month', $currentMonth) == $num ? 'selected' : '' }}>
                                        {{ $num }}. {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('month')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Budget Vote -->
                        <div class="col-md-6">
                            <label for="vote_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Budget Vote <span class="text-danger">*</span>
                            </label>
                            <select name="vote_id" id="vote_id" class="form-select @error('vote_id') is-invalid @enderror" required>
                                <option value="">Select Vote...</option>
                                @foreach($votes as $v)
                                    <option value="{{ $v->id }}" {{ old('vote_id') == $v->id ? 'selected' : '' }}>
                                        Vote {{ $v->number }} - {{ \Illuminate\Support\Str::limit($v->description, 35) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('vote_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Financial Head -->
                        <div class="col-md-6">
                            <label for="financial_head_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Financial Head <span class="text-danger">*</span>
                            </label>
                            <select name="financial_head_id" id="financial_head_id" class="form-select @error('financial_head_id') is-invalid @enderror" required>
                                <option value="">Select Head...</option>
                                @foreach($financialHeads as $h)
                                    <option value="{{ $h->id }}" {{ old('financial_head_id') == $h->id ? 'selected' : '' }}>
                                        Head {{ $h->code }} - {{ \Illuminate\Support\Str::limit($h->description, 35) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('financial_head_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Imprest Classification: Main Type & Sub-Type -->
                        <div class="col-md-6">
                            <label for="imprest_type_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Imprest Main Type
                            </label>
                            <select name="imprest_type_id" id="imprest_type_id" class="form-select @error('imprest_type_id') is-invalid @enderror">
                                <option value="">-- Select Main Type (Optional) --</option>
                                @foreach($mainTypes as $mType)
                                    <option value="{{ $mType->id }}"
                                        data-category="{{ $mType->category }}"
                                        {{ old('imprest_type_id') == $mType->id ? 'selected' : '' }}>
                                        {{ $mType->name }} ({{ $mType->code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('imprest_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="imprest_sub_type_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Imprest Sub-Type
                            </label>
                            <select name="imprest_sub_type_id" id="imprest_sub_type_id" class="form-select @error('imprest_sub_type_id') is-invalid @enderror">
                                <option value="">-- Select Sub-Type (Optional) --</option>
                                @foreach($mainTypes as $mType)
                                    @foreach($mType->subTypes as $sSubType)
                                        <option value="{{ $sSubType->id }}"
                                            data-parent-id="{{ $mType->id }}"
                                            {{ old('imprest_sub_type_id') == $sSubType->id ? 'selected' : '' }}>
                                            {{ $sSubType->name }} ({{ $sSubType->code }})
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                            <div class="form-text text-muted" id="sub_type_hint" style="font-size: 0.75rem;">
                                e.g. Teachers Salary, Other Staff Salary, PSDG, CBG, or Line Ministry project.
                            </div>
                            @error('imprest_sub_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Requested Amount -->
                        <div class="col-12">
                            <label for="requested_amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Requested Imprest Amount from TOD (LKR) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">LKR</span>
                                <input type="number" 
                                       step="0.01" 
                                       min="1" 
                                       name="requested_amount" 
                                       id="requested_amount" 
                                       class="form-control font-monospace fs-5 @error('requested_amount') is-invalid @enderror" 
                                       value="{{ old('requested_amount') }}" 
                                       placeholder="0.00" 
                                       required>
                                @error('requested_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Submitted Date -->
                        <div class="col-md-6">
                            <label for="submitted_at" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Date of Submission to TOD <span class="text-danger">*</span>
                            </label>
                            <input type="date" 
                                   name="submitted_at" 
                                   id="submitted_at" 
                                   class="form-control @error('submitted_at') is-invalid @enderror" 
                                   value="{{ old('submitted_at', date('Y-m-d')) }}" 
                                   required>
                            @error('submitted_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Reference No -->
                        <div class="col-md-6">
                            <label for="reference_no" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Requisition Reference No <span class="text-muted">(Optional - auto-generated if blank)</span>
                            </label>
                            <input type="text" 
                                   name="reference_no" 
                                   id="reference_no" 
                                   class="form-control font-monospace text-uppercase @error('reference_no') is-invalid @enderror" 
                                   value="{{ old('reference_no') }}" 
                                   placeholder="e.g. TOD-REQ/2026/301/0001">
                            @error('reference_no')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Description & Purpose -->
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Purpose &amp; Cash Requirement Justification <span class="text-danger">*</span>
                            </label>
                            <textarea name="description" 
                                      id="description" 
                                      rows="3" 
                                      class="form-control @error('description') is-invalid @enderror" 
                                      placeholder="Detail the provincial cash needs (e.g. Monthly recurrent salaries for provincial teachers and medical staff, emergency drug supplies, local government operational funds)..." 
                                      required>{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Internal Remarks -->
                        <div class="col-12">
                            <label for="remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Internal Treasury Notes <span class="text-muted">(Optional)</span>
                            </label>
                            <textarea name="remarks" 
                                      id="remarks" 
                                      rows="2" 
                                      class="form-control" 
                                      placeholder="Internal dispatch notes or TOD communication reference...">{{ old('remarks') }}</textarea>
                        </div>
                    </div>

                    <div class="pt-4 mt-3 border-top d-flex gap-2 justify-content-end">
                        <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send-check me-1"></i> Submit Requisition to TOD
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Context Information -->
            <div class="col-lg-5">
                <div class="gov-card p-4 h-100">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Department of Treasury Operations (TOD)</h6>
                            <small class="text-muted">National General Treasury Cash Flow Protocol</small>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 mb-3" style="background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%); color: white;">
                        <small class="text-light opacity-75 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Recipient Authority</small>
                        <h6 class="fw-bold text-warning mb-1 mt-1">General Treasury &bull; Ministry of Finance</h6>
                        <small class="text-light opacity-90 d-block" style="font-size: 0.75rem;">
                            Department of Treasury Operations (TOD), The Secretariat, Colombo 01
                        </small>
                    </div>

                    <div class="text-muted" style="font-size: 0.82rem; line-height: 1.6;">
                        <p class="mb-2">
                            <strong>Official Flow:</strong> The Northern Provincial Council submits monthly cash forecast requisitions to TOD against the approved Annual Budget Statute.
                        </p>
                        <p class="mb-2">
                            Upon verification and release by TOD, remittances are deposited directly into the <strong>Northern Provincial Treasury Main Settlement Account (Bank of Ceylon)</strong> via CBSL RTGS.
                        </p>
                        <p class="mb-0">
                            Once this requisition is created, you can record incoming partial or full remittances using the <strong>Record TOD Imprest Receipt</strong> feature.
                        </p>
                    </div>

                    <div class="alert alert-warning py-2 px-3 border-warning-subtle mt-4" style="font-size: 0.78rem;">
                        <i class="bi bi-shield-check me-1"></i>
                        <strong>Treasury Reconciliation:</strong> Recording TOD receipts automatically updates the Provincial Inflow Ledger and confirms cash availability for institution advances.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('imprest_type_id');
    const subTypeSelect = document.getElementById('imprest_sub_type_id');
    const originalSubOptions = Array.from(subTypeSelect.options);

    function filterSubTypes() {
        const selectedTypeId = typeSelect.value;
        const currentSelectedVal = subTypeSelect.value;

        // Reset options to empty first
        subTypeSelect.innerHTML = '';

        // Add default placeholder
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = selectedTypeId ? '-- Select Sub-Type --' : '-- Select Main Type First --';
        subTypeSelect.appendChild(defaultOpt);

        let hasSelectedRetained = false;

        originalSubOptions.forEach(opt => {
            if (!opt.value) return; // skip old placeholder
            const parentId = opt.getAttribute('data-parent-id');
            if (!selectedTypeId || parentId === selectedTypeId) {
                const clone = opt.cloneNode(true);
                if (clone.value === currentSelectedVal) {
                    clone.selected = true;
                    hasSelectedRetained = true;
                }
                subTypeSelect.appendChild(clone);
            }
        });

        if (!hasSelectedRetained && currentSelectedVal) {
            subTypeSelect.value = '';
        }
    }

    typeSelect.addEventListener('change', filterSubTypes);
    // Initial run on page load
    filterSubTypes();
});
</script>
@endsection
