@extends('layouts.app')

@section('title', 'Institution Registration')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('institutions.index') }}" class="text-decoration-none">Institutions</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Registration</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-building-add text-primary me-2"></i>New Institution Registration
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official registration of provincial ministry departments, zonal offices, boards, and local authorities under Northern Provincial Council
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('institutions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Directory
            </a>
        </div>
    </div>

    <!-- Error Summary Card -->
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

    <!-- Main Form -->
    <form action="{{ route('institutions.store') }}" method="POST" id="institutionForm">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Institutional Identity & Contact Info -->
            <div class="col-lg-7">
                <!-- Card 1: Identity & General Information -->
                <div class="gov-card p-4 mb-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-building fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Institutional Identity</h6>
                            <small class="text-muted">General provincial name and treasury identification</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Institution Name -->
                        <div class="col-12">
                            <label for="name" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Institution Full Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-bank"></i></span>
                                <input type="text" 
                                       class="form-control @error('name') is-invalid @enderror" 
                                       id="name" 
                                       name="name" 
                                       value="{{ old('name') }}" 
                                       placeholder="e.g. Department of Agriculture - Northern Province" 
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">Official gazetted title of the provincial department or authority.</small>
                        </div>

                        <!-- Finance Code -->
                        <div class="col-md-6">
                            <label for="finance_code" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Finance / Treasury Code <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-tag-fill"></i></span>
                                <input type="text" 
                                       class="form-control text-uppercase @error('finance_code') is-invalid @enderror" 
                                       id="finance_code" 
                                       name="finance_code" 
                                       value="{{ old('finance_code') }}" 
                                       placeholder="e.g. DOA-NP or FIN-033" 
                                       style="letter-spacing: 0.5px;"
                                       required>
                                @error('finance_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">Unique identifier code used in Treasury budget votes and ledger allocations.</small>
                        </div>

                        <!-- Active Status Checkbox -->
                        <div class="col-md-6 d-flex align-items-center pt-md-3">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       role="switch" 
                                       id="is_active" 
                                       name="is_active" 
                                       value="1" 
                                       {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-dark ms-1" for="is_active" style="font-size: 0.85rem;">
                                    Active for Fund Distributions
                                </label>
                                <div class="text-muted" style="font-size: 0.72rem;">Inactive institutions cannot receive new budget distributions.</div>
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="col-12">
                            <label for="address" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Physical / Postal Address <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-geo-alt-fill"></i></span>
                                <textarea class="form-control @error('address') is-invalid @enderror" 
                                          id="address" 
                                          name="address" 
                                          rows="2" 
                                          placeholder="e.g. Thirunelvely, Jaffna, Northern Province" 
                                          required>{{ old('address') }}</textarea>
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Contact & Official Communications -->
                <div class="gov-card p-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-telephone-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Official Contact Information</h6>
                            <small class="text-muted">Authorized communication channels for treasury dispatch and notices</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Email -->
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Official Email Address <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope-at-fill"></i></span>
                                <input type="email" 
                                       class="form-control @error('email') is-invalid @enderror" 
                                       id="email" 
                                       name="email" 
                                       value="{{ old('email') }}" 
                                       placeholder="e.g. info.agri@np.gov.lk" 
                                       required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">Official government email domain preferred (@np.gov.lk).</small>
                        </div>

                        <!-- Phone Number -->
                        <div class="col-md-6">
                            <label for="phone_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Official Phone / Contact Number <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-telephone"></i></span>
                                <input type="text" 
                                       class="form-control @error('phone_number') is-invalid @enderror" 
                                       id="phone_number" 
                                       name="phone_number" 
                                       value="{{ old('phone_number') }}" 
                                       placeholder="e.g. +94 21 222 4567" 
                                       required>
                                @error('phone_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">Landline office phone or official mobile line.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Banking & Settlement Details -->
            <div class="col-lg-5">
                <div class="gov-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-cash-coin fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Treasury Bank Account Details</h6>
                            <small class="text-muted">Settlement account for imprest and fund transfers</small>
                        </div>
                    </div>

                    <div class="alert alert-warning py-2 px-3 border-warning-subtle mb-3" style="font-size: 0.78rem;">
                        <i class="bi bi-shield-lock-fill me-1"></i>
                        <strong>Treasury Security Note:</strong> Funds will be disbursed strictly to this registered account upon approval of allocation distributions.
                    </div>

                    <div class="row g-3 flex-grow-1">
                        <!-- Bank Name -->
                        <div class="col-12">
                            <label for="bank_name" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Bank Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-bank2"></i></span>
                                <input class="form-control @error('bank_name') is-invalid @enderror" 
                                       list="bankOptions" 
                                       id="bank_name" 
                                       name="bank_name" 
                                       value="{{ old('bank_name', 'Bank of Ceylon') }}" 
                                       placeholder="Select or type bank name..." 
                                       required>
                                <datalist id="bankOptions">
                                    @foreach($defaultBanks as $bank)
                                        <option value="{{ $bank }}">
                                    @endforeach
                                </datalist>
                                @error('bank_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">State commercial bank (e.g. Bank of Ceylon, People's Bank).</small>
                        </div>

                        <!-- Bank Account Name -->
                        <div class="col-12">
                            <label for="bank_account_name" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Bank Account Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-person-badge"></i></span>
                                <input type="text" 
                                       class="form-control @error('bank_account_name') is-invalid @enderror" 
                                       id="bank_account_name" 
                                       name="bank_account_name" 
                                       value="{{ old('bank_account_name') }}" 
                                       placeholder="e.g. Deputy Provincial Director - Agriculture" 
                                       required>
                                @error('bank_account_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">Official account title as registered with the financial institution.</small>
                        </div>

                        <!-- Account Number -->
                        <div class="col-12">
                            <label for="account_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Bank Account Number <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-credit-card-2-front-fill"></i></span>
                                <input type="text" 
                                       class="form-control font-monospace @error('account_number') is-invalid @enderror" 
                                       id="account_number" 
                                       name="account_number" 
                                       value="{{ old('account_number') }}" 
                                       placeholder="e.g. 000789456123" 
                                       required>
                                @error('account_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">Account number without spaces or hyphens.</small>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="pt-4 mt-3 border-top d-flex gap-2 justify-content-end">
                        <a href="{{ route('institutions.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Register Institution
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
