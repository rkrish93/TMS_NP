@extends('layouts.app')

@section('title', 'New Imprest Request - Northern Provincial Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('imprests.index') }}" class="text-decoration-none">Imprest Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Step 1: Request Imprest</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-cash-coin text-warning me-2"></i>Stage 1: Institute Imprest Request
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official requisition of advance funds against approved annual budget allocation by provincial institution
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Imprest List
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

    <form action="{{ route('imprests.store') }}" method="POST" id="imprestRequestForm">
        @csrf

        <div class="row g-4">
            <!-- Left Form Column -->
            <div class="col-lg-7">
                <div class="gov-card p-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-file-earmark-text fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Requisition Parameters</h6>
                            <small class="text-muted">Specify the target institution, budget vote, and period</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Institution Selection -->
                        <div class="col-12">
                            <label for="institution_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Provincial Institution <span class="text-danger">*</span>
                            </label>
                            @if(!$isTreasury && Auth::user()->institution_id)
                                <input type="hidden" name="institution_id" id="institution_id" value="{{ Auth::user()->institution_id }}">
                                <input type="text" class="form-control bg-light" value="{{ Auth::user()->institution->name }} (Head {{ Auth::user()->institution->head_no ?? Auth::user()->institution->vote_code }})" readonly>
                                <small class="text-muted" style="font-size: 0.72rem;">Locked to your assigned government institution.</small>
                            @else
                                <select name="institution_id" id="institution_id" class="form-select @error('institution_id') is-invalid @enderror" required>
                                    <option value="">Select Institution...</option>
                                    @foreach($institutions as $inst)
                                        <option value="{{ $inst->id }}" {{ old('institution_id', $defaultInstitutionId) == $inst->id ? 'selected' : '' }}>
                                            {{ ($inst->head_no ?? $inst->vote_code) ? ($inst->head_no ?? $inst->vote_code) . ' - ' : '' }}{{ $inst->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('institution_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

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

                        <!-- Imprest Month -->
                        <div class="col-md-6">
                            <label for="month" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Imprest Period (Month) <span class="text-danger">*</span>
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

                        <!-- Requested Amount -->
                        <div class="col-12">
                            <label for="requested_amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Requested Imprest Amount (LKR) <span class="text-danger">*</span>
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
                            <small class="text-muted" style="font-size: 0.72rem;">Must not exceed available uncommitted allocation under the selected vote.</small>
                        </div>

                        <!-- Description & Justification -->
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Official Purpose &amp; Justification <span class="text-danger">*</span>
                            </label>
                            <textarea name="description" 
                                      id="description" 
                                      rows="3" 
                                      class="form-control @error('description') is-invalid @enderror" 
                                      placeholder="State the detailed operational purposes (e.g. recurrent maintenance, field staff allowances, utility bills, consumable supplies)..." 
                                      required>{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="pt-4 mt-3 border-top d-flex gap-2 justify-content-end">
                        <a href="{{ route('imprests.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send-check me-1"></i> Submit Imprest Request
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Live Treasury Availability Check Card -->
            <div class="col-lg-5">
                <div class="gov-card p-4 h-100">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-speedometer2 fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Live Allocation Audit</h6>
                            <small class="text-muted">Real-time availability from Treasury ledger</small>
                        </div>
                    </div>

                    <div id="availabilityLoader" class="text-center py-4 text-muted d-none">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                        <span>Auditing Treasury allocations...</span>
                    </div>

                    <div id="availabilityPrompt" class="text-center py-4 text-muted">
                        <i class="bi bi-funnel fs-1 d-block mb-2 text-secondary"></i>
                        <p class="mb-0" style="font-size: 0.82rem;">Select Institution, Budget Vote, and Financial Head to compute live available balance.</p>
                    </div>

                    <div id="availabilityResults" class="d-none">
                        <div class="p-3 rounded-3 mb-3" style="background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%); color: white;">
                            <small class="text-light opacity-75 d-block text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.5px;">Available Imprest Balance</small>
                            <h3 class="fw-bold text-warning mb-0 mt-1" id="dispAvailableBalance">LKR 0.00</h3>
                            <small class="text-light opacity-75 mt-1 d-block" style="font-size: 0.72rem;">Available for this Vote &amp; Head in FY</small>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-borderless mb-0" style="font-size: 0.82rem;">
                                <tbody>
                                    <tr class="border-bottom">
                                        <td class="text-muted py-2">Total Distributed Allocation:</td>
                                        <td class="text-end fw-bold py-2" id="dispTotalDistributed">LKR 0.00</td>
                                    </tr>
                                    <tr class="border-bottom">
                                        <td class="text-muted py-2">Prior Imprests Released:</td>
                                        <td class="text-end fw-semibold text-danger py-2" id="dispTotalIssued">- LKR 0.00</td>
                                    </tr>
                                    <tr class="border-bottom bg-light">
                                        <td class="fw-bold py-2">Net Available Balance:</td>
                                        <td class="text-end fw-bold text-success py-2" id="dispNetAvailable">LKR 0.00</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div id="sufficiencyAlert" class="mt-3 alert py-2 px-3 d-none" style="font-size: 0.78rem;">
                            <!-- Dynamic Alert Message -->
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 border-info-subtle mt-4" style="font-size: 0.78rem;">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        <strong>4-Step Treasury Rule:</strong> After submission by Institute User, the request must be certified by Institute Admin before Treasury availability verification and disbursement.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const instSelect = document.getElementById('institution_id');
    const fySelect   = document.getElementById('financial_year_id');
    const voteSelect = document.getElementById('vote_id');
    const headSelect = document.getElementById('financial_head_id');
    const amountInput = document.getElementById('requested_amount');

    const loader  = document.getElementById('availabilityLoader');
    const prompt  = document.getElementById('availabilityPrompt');
    const results = document.getElementById('availabilityResults');

    const dispAvailable = document.getElementById('dispAvailableBalance');
    const dispDistributed = document.getElementById('dispTotalDistributed');
    const dispIssued = document.getElementById('dispTotalIssued');
    const dispNet = document.getElementById('dispNetAvailable');
    const sufficiencyAlert = document.getElementById('sufficiencyAlert');

    let currentAvailable = 0;

    function checkAvailability() {
        const instId = instSelect ? instSelect.value : null;
        const fyId   = fySelect ? fySelect.value : null;
        const voteId = voteSelect ? voteSelect.value : null;
        const headId = headSelect ? headSelect.value : null;

        if (!instId || !fyId || !voteId || !headId) {
            prompt.classList.remove('d-none');
            results.classList.add('d-none');
            return;
        }

        prompt.classList.add('d-none');
        loader.classList.remove('d-none');
        results.classList.add('d-none');

        const url = `{{ route('imprests.api.availability') }}?institution_id=${instId}&financial_year_id=${fyId}&vote_id=${voteId}&financial_head_id=${headId}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                loader.classList.add('d-none');
                results.classList.remove('d-none');

                currentAvailable = parseFloat(data.available_balance);

                dispAvailable.textContent = 'LKR ' + data.formatted_available;
                dispDistributed.textContent = 'LKR ' + Number(data.total_distributed).toLocaleString('en-US', {minimumFractionDigits: 2});
                dispIssued.textContent = '- LKR ' + Number(data.total_issued).toLocaleString('en-US', {minimumFractionDigits: 2});
                dispNet.textContent = 'LKR ' + data.formatted_available;

                evaluateSufficiency();
            })
            .catch(err => {
                loader.classList.add('d-none');
                prompt.classList.remove('d-none');
            });
    }

    function evaluateSufficiency() {
        const requested = parseFloat(amountInput.value) || 0;
        if (requested <= 0) {
            sufficiencyAlert.classList.add('d-none');
            return;
        }

        sufficiencyAlert.classList.remove('d-none');
        if (requested <= currentAvailable && currentAvailable > 0) {
            sufficiencyAlert.className = 'mt-3 alert alert-success py-2 px-3 border-success-subtle';
            sufficiencyAlert.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> <strong>Sufficient Balance:</strong> Requested amount is within available balance (Surplus: LKR ${(currentAvailable - requested).toLocaleString('en-US', {minimumFractionDigits: 2})}).`;
        } else {
            sufficiencyAlert.className = 'mt-3 alert alert-danger py-2 px-3 border-danger-subtle';
            sufficiencyAlert.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Warning:</strong> Requested amount exceeds available balance by LKR ${(requested - currentAvailable).toLocaleString('en-US', {minimumFractionDigits: 2})}. Treasury check will flag this variance.`;
        }
    }

    if (instSelect) instSelect.addEventListener('change', checkAvailability);
    if (fySelect) fySelect.addEventListener('change', checkAvailability);
    if (voteSelect) voteSelect.addEventListener('change', checkAvailability);
    if (headSelect) headSelect.addEventListener('change', checkAvailability);
    if (amountInput) amountInput.addEventListener('input', evaluateSufficiency);

    // Initial check if values present
    if (voteSelect && voteSelect.value && headSelect && headSelect.value) {
        checkAvailability();
    }
});
</script>
@endpush
@endsection
