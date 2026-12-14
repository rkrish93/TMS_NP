@extends('layouts.app')

@section('title', 'Edit Received Imprest from TOD - ' . $receipt->reference_no)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tod-imprests.index') }}" class="text-decoration-none">Received Imprest from TOD</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit {{ $receipt->reference_no }}</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-pencil-square text-primary me-2"></i>Edit Received Imprest from TOD
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Update details and imprest type breakdown for <strong class="font-monospace">{{ $receipt->reference_no }}</strong>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Received Imprests
            </a>
        </div>
    </div>

    <!-- Error Alert -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                <div>
                    <strong class="d-block mb-1">Please correct the following errors before saving:</strong>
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

    <form action="{{ route('tod-imprests.update', $receipt) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="gov-card p-4">
                    <div class="row g-3">
                        <!-- Reference Number -->
                        <div class="col-md-6">
                            <label for="reference_no" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Reference Number <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="reference_no"
                                   id="reference_no"
                                   class="form-control font-monospace @error('reference_no') is-invalid @enderror"
                                   value="{{ old('reference_no', $receipt->reference_no) }}"
                                   required>
                            @error('reference_no')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Receipt Number -->
                        <div class="col-md-6">
                            <label for="receipt_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Receipt Number <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="receipt_number"
                                   id="receipt_number"
                                   class="form-control font-monospace @error('receipt_number') is-invalid @enderror"
                                   value="{{ old('receipt_number', $receipt->receipt_number) }}"
                                   required>
                            @error('receipt_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Received Date -->
                        <div class="col-md-6">
                            <label for="received_at" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Received Date <span class="text-danger">*</span>
                            </label>
                            <input type="date"
                                   name="received_at"
                                   id="received_at"
                                   class="form-control @error('received_at') is-invalid @enderror"
                                   value="{{ old('received_at', $receipt->received_at?->format('Y-m-d')) }}"
                                   required>
                            @error('received_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Financial Year -->
                        <div class="col-md-6">
                            <label for="financial_year_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Financial Year
                            </label>
                            <select name="financial_year_id" id="financial_year_id" class="form-select @error('financial_year_id') is-invalid @enderror">
                                @foreach($financialYears as $fy)
                                    <option value="{{ $fy->id }}" {{ old('financial_year_id', $receipt->financial_year_id) == $fy->id ? 'selected' : '' }}>
                                        FY {{ $fy->year }} {{ $fy->is_active ? '(Active)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('financial_year_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Dynamic Types & Amounts Repeater -->
                    @include('tod_imprests._items_repeater')

                    <!-- Remarks -->
                    <div class="mt-4">
                        <label for="remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                            Remarks / Notes <span class="text-muted">(Optional)</span>
                        </label>
                        <textarea name="remarks"
                                  id="remarks"
                                  rows="2"
                                  class="form-control @error('remarks') is-invalid @enderror">{{ old('remarks', $receipt->remarks) }}</textarea>
                        @error('remarks')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="pt-4 mt-3 border-top d-flex gap-2 justify-content-end">
                        <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Update Received Imprest
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Live Total -->
            <div class="col-lg-4">
                <div class="gov-card p-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-calculator-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Live Imprest Total</h6>
                            <small class="text-muted">Auto-calculated from lines</small>
                        </div>
                    </div>

                    <div class="p-3 rounded-3" style="background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%); color: white;">
                        <small class="text-light opacity-75 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Total Received Imprest</small>
                        <h3 id="sideTotalImprestDisplay" class="fw-bold text-warning mb-1 mt-1 font-monospace">
                            LKR {{ number_format($receipt->received_amount, 2) }}
                        </h3>
                        <small class="text-light opacity-75 d-block" style="font-size: 0.75rem;">
                            Ref: {{ $receipt->reference_no }} &bull; Receipt: {{ $receipt->receipt_number }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
