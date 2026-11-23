@extends('layouts.app')

@section('title', 'New Budget Allocation - NPC Treasury')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('budget-allocations.index') }}" class="text-decoration-none">Annual Allocations</a></li>
                    <li class="breadcrumb-item active" aria-current="page">New Allocation</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-calendar-plus text-primary me-2"></i>New Annual Budget Allocation
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Assign departmental annual budget allocation by Vote, Financial Head, and Central Grant Type
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('grant-allocations.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-wallet2 me-1"></i> View Provincial Grant Envelope (48B)
            </a>
            <a href="{{ route('budget-allocations.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Allocations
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

    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="gov-card p-4">
                <form action="{{ route('budget-allocations.store') }}" method="POST">
                    @csrf

                    <div class="row g-3">
                        <!-- Financial Year -->
                        <div class="col-md-6">
                            <label for="financial_year_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Financial Year <span class="text-danger">*</span>
                            </label>
                            <select name="financial_year_id" id="financial_year_id" class="form-select @error('financial_year_id') is-invalid @enderror" required>
                                @foreach($financialYears as $fy)
                                    <option value="{{ $fy->id }}" {{ old('financial_year_id') == $fy->id ? 'selected' : ($fy->is_active ? 'selected' : '') }}>
                                        FY {{ $fy->year }} {{ $fy->is_active ? '(Active)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('financial_year_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Recorded Date -->
                        <div class="col-md-6">
                            <label for="recorded_at" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Allocation Effective Date <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="recorded_at" id="recorded_at"
                                   class="form-control @error('recorded_at') is-invalid @enderror"
                                   value="{{ old('recorded_at', date('Y-m-d')) }}" required>
                            @error('recorded_at')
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
                                        Vote {{ $v->number }} - {{ \Illuminate\Support\Str::limit($v->description, 40) }}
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
                                        Head {{ $h->code }} - {{ \Illuminate\Support\Str::limit($h->description, 40) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('financial_head_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Grant Type Source -->
                        <div class="col-md-6">
                            <label for="grant_type" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Funding Source / Central Grant Type
                            </label>
                            <select name="grant_type" id="grant_type" class="form-select @error('grant_type') is-invalid @enderror">
                                <option value="">-- Select Grant Type (Optional) --</option>
                                @foreach($grantTypes as $code => $gt)
                                    <option value="{{ $code }}" {{ old('grant_type') == $code ? 'selected' : '' }}>
                                        {{ $gt['name'] }} ({{ $gt['category'] }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted">Links this departmental vote to the master statutory grant ceiling.</div>
                            @error('grant_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Reference No -->
                        <div class="col-md-6">
                            <label for="reference_no" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Allocation Reference No <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="reference_no" id="reference_no"
                                   class="form-control font-monospace text-uppercase @error('reference_no') is-invalid @enderror"
                                   placeholder="e.g. BA/2026/301/01"
                                   value="{{ old('reference_no') }}" required>
                            @error('reference_no')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Allocation Amount -->
                        <div class="col-12">
                            <label for="amount" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Allocation Amount (LKR) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">LKR</span>
                                <input type="number" step="0.01" min="1" name="amount" id="amount"
                                       class="form-control font-monospace fs-5 @error('amount') is-invalid @enderror"
                                       value="{{ old('amount') }}" placeholder="0.00" required>
                            </div>
                            @error('amount')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Purpose &amp; Program Description
                            </label>
                            <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror"
                                      placeholder="Brief explanation of program expenditure authorized under this vote...">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Remarks -->
                        <div class="col-12">
                            <label for="remarks" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Internal Treasury Remarks
                            </label>
                            <textarea name="remarks" id="remarks" rows="2" class="form-control"
                                      placeholder="Internal references or approval notes...">{{ old('remarks') }}</textarea>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('budget-allocations.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Save Budget Allocation (Draft)
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
