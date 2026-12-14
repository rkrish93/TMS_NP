@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 text-muted small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('budget-votes.index') }}" class="text-decoration-none">Budget Votes</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Import Budget</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="bi bi-file-earmark-excel me-2 text-success"></i>Import Provincial Council Budget Allocations
            </h3>
            <p class="text-muted small mb-0">Import official budget lines from Sheet6 of Excel file into Votes and Annual Budget Allocations.</p>
        </div>
        <div>
            <a href="{{ route('budget-votes.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Budget Votes
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Current Database Status -->
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-database-check me-2 text-primary"></i>Current Ledger Status
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted">Total Budget Votes</span>
                            <span class="fw-bold fs-5 text-dark">{{ number_format($totalVotes) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted">Total Allocation (FY {{ $activeYear }})</span>
                            <span class="fw-bold fs-5 text-success">Rs. {{ number_format($totalBudget, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="text-muted">Heads / Institutions Covered</span>
                            <span class="fw-bold fs-5 text-primary">{{ $distinctHeads }} / 32 Heads</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-2">
                            <span class="text-muted">Target Sheet in Excel</span>
                            <span class="badge bg-secondary-subtle text-dark border font-monospace">Sheet6</span>
                        </div>
                    </div>

                    <div class="alert alert-light border small text-muted">
                        <h6 class="fw-bold text-dark"><i class="bi bi-info-circle me-1 text-primary"></i>7-Segment Code Generation:</h6>
                        Each vote code is automatically constructed using:
                        <ul class="mb-0 ps-3 mt-1">
                            <li><strong>Head:</strong> 3 digits (e.g. <code>400</code>)</li>
                            <li><strong>Programme:</strong> 2 digits (e.g. <code>03</code>)</li>
                            <li><strong>Project:</strong> 2 digits (e.g. <code>01</code>)</li>
                            <li><strong>Sub-Project:</strong> 3 digits (e.g. <code>001</code>)</li>
                            <li><strong>Object:</strong> 4 digits (e.g. <code>1001</code>)</li>
                            <li><strong>Sub-Object:</strong> 3 digits (e.g. <code>000</code>)</li>
                            <li><strong>Funding:</strong> Suffix (e.g. <code>/11</code>)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Import Form -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-cloud-arrow-up me-2 text-success"></i>Upload &amp; Execute Import
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('budget-votes.import.process') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <!-- Financial Year Selector -->
                        <div class="mb-4 p-3 bg-light rounded-3 border">
                            <label class="form-label fw-bold text-dark mb-1">
                                <i class="bi bi-calendar3 me-2 text-primary"></i>Target Financial Year <span class="text-danger">*</span>
                            </label>
                            <select name="financial_year" class="form-select fw-bold">
                                @foreach($financialYears as $fy)
                                    <option value="{{ $fy->year }}" {{ (isset($targetYear) ? $targetYear : $activeYear) == $fy->year ? 'selected' : '' }}>
                                        Financial Year {{ $fy->year }} {{ $fy->is_active ? '(Active FY)' : ($fy->year > $activeYear ? '(Upcoming FY)' : '') }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">
                                Select the target budget year. 2026 or 2027 will create/update the corresponding annual budget allocations and financial ledger entries.
                            </div>
                        </div>

                        <!-- Upload Budget Excel File -->
                        <div class="mb-4 p-3 border rounded-3 bg-white shadow-sm">
                            <label class="form-label fw-bold text-dark mb-2 fs-6">
                                <i class="bi bi-file-earmark-arrow-up text-success fs-5 me-2"></i>Select Budget Excel File (.xlsx) <span class="text-danger">*</span>
                            </label>
                            <input type="file" name="budget_file" class="form-control form-control-lg mb-2" accept=".xlsx, .xls">
                            <div class="form-text small text-muted">
                                Upload the annual Provincial Budget Excel file (e.g. <code>2026 Budget.xlsx</code> or <code>2027 Budget.xlsx</code>) containing <code>Sheet6</code> with official budget line items.
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('budget-votes.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success px-4 py-2 fw-semibold">
                                <i class="bi bi-cloud-arrow-up-fill me-2"></i>Execute Budget Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
