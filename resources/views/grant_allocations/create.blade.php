@extends('layouts.app')

@section('title', 'Enter Start-of-Year Budget Allocation - NPC Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('grant-allocations.index') }}" class="text-decoration-none">Grant Allocations</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Enter Annual Allocation</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-wallet2 text-primary me-2"></i>Enter Start-of-Year Provincial Budget Allocation
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Record the Central Government &amp; Finance Commission Grant Allocations for Northern Provincial Council at financial year commencement
            </span>
        </div>
        <div>
            <a href="{{ route('grant-allocations.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Grant Allocations
            </a>
        </div>
    </div>

    <!-- Error Alert -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                <div>
                    <strong class="d-block mb-1">Please correct the following errors:</strong>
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

    <form action="{{ route('grant-allocations.store') }}" method="POST" id="grantAllocationForm">
        @csrf

        <div class="row g-4">
            <div class="col-12">
                <!-- Administrative Metadata Card -->
                <div class="gov-card p-4 mb-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-file-earmark-ruled fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Appropriation Statute &amp; Financial Year</h6>
                            <small class="text-muted">Statutory legislative authority and gazetted allocation dates</small>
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
                                    <option value="{{ $fy->id }}" {{ (old('financial_year_id', $activeYear?->id) == $fy->id) ? 'selected' : '' }}>
                                        FY {{ $fy->year }} {{ $fy->is_active ? '(Active Financial Year)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('financial_year_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Allocation Date -->
                        <div class="col-md-6">
                            <label for="allocation_date" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Effective / Allocation Date <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="allocation_date" id="allocation_date"
                                   class="form-control @error('allocation_date') is-invalid @enderror"
                                   value="{{ old('allocation_date', $defaultDate) }}" required>
                            @error('allocation_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Statute Reference -->
                        <div class="col-md-6">
                            <label for="statute_reference" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                NPC Appropriation Statute Ref <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="statute_reference" id="statute_reference"
                                   class="form-control font-monospace text-uppercase @error('statute_reference') is-invalid @enderror"
                                   placeholder="e.g. NP/APPR/2026/01"
                                   value="{{ old('statute_reference', $defaultStatute) }}" required>
                            <div class="form-text text-muted">Northern Provincial Council Annual Budget Appropriation Statute</div>
                            @error('statute_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Circular Reference -->
                        <div class="col-md-6">
                            <label for="circular_reference" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Finance Commission Circular Ref
                            </label>
                            <input type="text" name="circular_reference" id="circular_reference"
                                   class="form-control font-monospace text-uppercase @error('circular_reference') is-invalid @enderror"
                                   placeholder="e.g. FC/NPC/2026/01"
                                   value="{{ old('circular_reference', $defaultCircular) }}">
                            <div class="form-text text-muted">National Finance Commission Allocation Letter</div>
                            @error('circular_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Grant Type Allocation Table Card -->
                <div class="gov-card p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="bi bi-cash-stack fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Grant Type Budget Allocations</h6>
                                <small class="text-muted">Enter statutory allocation per Central Government grant classification</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-primary border font-monospace">Currency: LKR</span>
                    </div>

                    @php
                        $blockVal = old('block_grant_amount', $existingGrants->get(\App\Models\ProvincialGrantAllocation::GRANT_BLOCK)?->amount ?? 40000000000.00);
                        $psdgVal  = old('psdg_amount', $existingGrants->get(\App\Models\ProvincialGrantAllocation::GRANT_PSDG)?->amount ?? 5000000000.00);
                        $cbgVal   = old('cbg_amount', $existingGrants->get(\App\Models\ProvincialGrantAllocation::GRANT_CBG)?->amount ?? 2000000000.00);
                        $otherVal = old('other_approved_amount', $existingGrants->get(\App\Models\ProvincialGrantAllocation::GRANT_OTHER)?->amount ?? 1000000000.00);
                    @endphp

                    <div class="table-responsive">
                        <table class="table align-middle mb-0" id="grantInputsTable">
                            <thead class="table-light text-muted" style="font-size: 0.78rem;">
                                <tr>
                                    <th style="width: 250px;">GRANT TYPE</th>
                                    <th>CLASSIFICATION / SCOPE</th>
                                    <th style="width: 280px;" class="text-end">ALLOCATION AMOUNT (LKR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- 1. Block Grant -->
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-primary text-white px-2 py-1" style="font-size: 0.72rem;">1. RECURRENT</span>
                                            <strong class="text-dark">Block Grant</strong>
                                        </div>
                                        <small class="text-muted font-monospace d-block">BLOCK_GRANT</small>
                                    </td>
                                    <td>
                                        <div class="text-muted" style="font-size: 0.8rem;">
                                            Teachers &amp; administrative staff salaries, operational costs (ORE), utility bills, medicines, and routine maintenance.
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light fw-bold" style="font-size: 0.82rem;">LKR</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="block_grant_amount" id="block_grant_amount"
                                                   class="form-control text-end font-monospace fw-bold grant-input @error('block_grant_amount') is-invalid @enderror"
                                                   value="{{ $blockVal }}" required>
                                        </div>
                                        <div class="text-muted small mt-1 font-monospace" id="block_grant_words">LKR 40,000,000,000.00</div>
                                    </td>
                                </tr>

                                <!-- 2. PSDG -->
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-success text-white px-2 py-1" style="font-size: 0.72rem;">2. CAPITAL</span>
                                            <strong class="text-dark">PSDG</strong>
                                        </div>
                                        <small class="text-muted font-monospace d-block">PSDG (Province Specific)</small>
                                    </td>
                                    <td>
                                        <div class="text-muted" style="font-size: 0.8rem;">
                                            Provincial Specific Development Grant for infrastructure development, hospital wards, school buildings, and agricultural rehabilitation.
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light fw-bold" style="font-size: 0.82rem;">LKR</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="psdg_amount" id="psdg_amount"
                                                   class="form-control text-end font-monospace fw-bold grant-input @error('psdg_amount') is-invalid @enderror"
                                                   value="{{ $psdgVal }}" required>
                                        </div>
                                        <div class="text-muted small mt-1 font-monospace" id="psdg_words">LKR 5,000,000,000.00</div>
                                    </td>
                                </tr>

                                <!-- 3. CBG -->
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-warning text-dark px-2 py-1" style="font-size: 0.72rem;">3. CAPITAL</span>
                                            <strong class="text-dark">CBG</strong>
                                        </div>
                                        <small class="text-muted font-monospace d-block">CBG (Criteria Based)</small>
                                    </td>
                                    <td>
                                        <div class="text-muted" style="font-size: 0.8rem;">
                                            Criteria Based Grant targeting regional disparity reduction and local community needs across the 5 districts.
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light fw-bold" style="font-size: 0.82rem;">LKR</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="cbg_amount" id="cbg_amount"
                                                   class="form-control text-end font-monospace fw-bold grant-input @error('cbg_amount') is-invalid @enderror"
                                                   value="{{ $cbgVal }}" required>
                                        </div>
                                        <div class="text-muted small mt-1 font-monospace" id="cbg_words">LKR 2,000,000,000.00</div>
                                    </td>
                                </tr>

                                <!-- 4. Other Approved Grants -->
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-secondary text-white px-2 py-1" style="font-size: 0.72rem;">4. SPECIAL</span>
                                            <strong class="text-dark">Other Grants</strong>
                                        </div>
                                        <small class="text-muted font-monospace d-block">OTHER_APPROVED</small>
                                    </td>
                                    <td>
                                        <div class="text-muted" style="font-size: 0.8rem;">
                                            Other approved grants, Line Ministry co-funded capital interventions, and special matching grants.
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light fw-bold" style="font-size: 0.82rem;">LKR</span>
                                            <input type="number" step="0.01" min="0" 
                                                   name="other_approved_amount" id="other_approved_amount"
                                                   class="form-control text-end font-monospace fw-bold grant-input @error('other_approved_amount') is-invalid @enderror"
                                                   value="{{ $otherVal }}" required>
                                        </div>
                                        <div class="text-muted small mt-1 font-monospace" id="other_words">LKR 1,000,000,000.00</div>
                                    </td>
                                </tr>
                            </tbody>

                            <tfoot class="table-light border-top">
                                <tr>
                                    <td colspan="2" class="text-end fw-bold text-dark fs-6">
                                        TOTAL PROVINCIAL BUDGET ALLOCATION:
                                    </td>
                                    <td class="text-end">
                                        <div class="input-group">
                                            <span class="input-group-text bg-primary text-white fw-bold">LKR</span>
                                            <input type="text" id="total_calculated_display" readonly
                                                   class="form-control text-end font-monospace fw-bold fs-5 bg-white text-primary"
                                                   value="48,000,000,000.00">
                                        </div>
                                        <div class="text-primary fw-semibold small mt-1" id="total_words">
                                            LKR Forty Eight Billion (48 Billion)
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Approval & Submission Card -->
                <div class="gov-card p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Initial Status <span class="text-danger">*</span>
                            </label>
                            <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="approved" {{ old('status', 'approved') === 'approved' ? 'selected' : '' }}>
                                    Approved &amp; Sanctioned (Active Envelope)
                                </option>
                                <option value="submitted" {{ old('status') === 'submitted' ? 'selected' : '' }}>
                                    Submitted for Approval
                                </option>
                                <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>
                                    Draft
                                </option>
                            </select>
                            <div class="form-text text-muted">Approved status immediately authorizes the provincial funding envelope.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Treasury Remarks / Notes
                            </label>
                            <textarea name="remarks" id="remarks" rows="2" class="form-control"
                                      placeholder="Official Gazette or Finance Commission notice reference...">{{ old('remarks', 'Approved under Northern Province Annual Budget Appropriation Statute.') }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('grant-allocations.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Save Annual Budget Allocation
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const blockInput = document.getElementById('block_grant_amount');
    const psdgInput  = document.getElementById('psdg_amount');
    const cbgInput   = document.getElementById('cbg_amount');
    const otherInput = document.getElementById('other_approved_amount');
    const totalDisplay = document.getElementById('total_calculated_display');
    const totalWords = document.getElementById('total_words');

    function formatNumber(num) {
        return Number(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function updateTotal() {
        const b = parseFloat(blockInput.value) || 0;
        const p = parseFloat(psdgInput.value) || 0;
        const c = parseFloat(cbgInput.value) || 0;
        const o = parseFloat(otherInput.value) || 0;
        const sum = b + p + c + o;

        totalDisplay.value = formatNumber(sum);

        document.getElementById('block_grant_words').textContent = 'LKR ' + formatNumber(b);
        document.getElementById('psdg_words').textContent = 'LKR ' + formatNumber(p);
        document.getElementById('cbg_words').textContent = 'LKR ' + formatNumber(c);
        document.getElementById('other_words').textContent = 'LKR ' + formatNumber(o);

        const billions = (sum / 1000000000).toFixed(2);
        totalWords.textContent = 'LKR ' + formatNumber(sum) + ' (' + billions + ' Billion)';
    }

    [blockInput, psdgInput, cbgInput, otherInput].forEach(inp => {
        inp.addEventListener('input', updateTotal);
    });

    updateTotal();
});
</script>
@endsection
