@extends('layouts.app')

@section('title', 'Institution Profile - ' . $institution->name)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('institutions.index') }}" class="text-decoration-none">Institutions</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $institution->display_code }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-bank2 text-primary me-2"></i>{{ $institution->name }}
                </h4>
                @if($institution->is_active)
                    <span class="badge badge-approved px-2 py-1"><i class="bi bi-check-circle me-1"></i>Active</span>
                @else
                    <span class="badge bg-secondary px-2 py-1"><i class="bi bi-slash-circle me-1"></i>Inactive</span>
                @endif
            </div>
            <div class="text-muted mt-1" style="font-size: 0.85rem;">
                Financial Head: <strong class="font-monospace text-primary">{{ $institution->display_code }}</strong> | Northern Provincial Council
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('institutions.edit', $institution) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> Edit Details
            </a>
            <a href="{{ route('allocation-distributions.create') }}?institution_id={{ $institution->id }}" class="btn btn-primary btn-sm">
                <i class="bi bi-diagram-3-fill me-1"></i> Distribute Funds
            </a>
            <a href="{{ route('institutions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Directory
            </a>
        </div>
    </div>

    <!-- Overview Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL FUNDS DISTRIBUTED</div>
                <h3 class="fw-bold text-primary mb-0 mt-1">LKR {{ number_format($totalAllocated, 2) }}</h3>
                <div class="mt-2 text-muted" style="font-size: 0.75rem;">
                    From {{ $distributionCount }} treasury distribution records
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="text-muted fw-semibold" style="font-size: 0.75rem;">SETTLEMENT BANK</div>
                <h4 class="fw-bold text-dark mb-0 mt-1">{{ $institution->bank_name ?: 'Not Configured' }}</h4>
                <div class="mt-2 text-muted font-monospace" style="font-size: 0.75rem;">
                    {{ $institution->account_number ? 'A/C: ' . $institution->account_number : 'No account number' }}
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="gov-card p-3 border-start border-4 border-info">
                <div class="text-muted fw-semibold" style="font-size: 0.75rem;">REGISTERED PERSONNEL</div>
                <h4 class="fw-bold text-dark mb-0 mt-1">{{ $institution->users->count() }} Authorized Users</h4>
                <div class="mt-2 text-muted" style="font-size: 0.75rem;">
                    Portal accounts assigned to this office
                </div>
            </div>
        </div>
    </div>

    <!-- Two Column Detail Grid -->
    <div class="row g-4 mb-4">
        <!-- Left: Official Profile & Contact Details -->
        <div class="col-lg-6">
            <div class="gov-card p-4 h-100">
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-info-circle-fill fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Official Profile & Contact</h6>
                        <small class="text-muted">Registered administrative parameters</small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted fw-semibold" style="width: 170px; font-size: 0.85rem;">Institution Name:</td>
                                <td class="fw-bold text-dark" style="font-size: 0.85rem;">{{ $institution->name }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Financial Head No:</td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-1 fw-bold">
                                        {{ $institution->financial_head_no }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Institution Type:</td>
                                <td>
                                    <span class="badge {{ $institution->type_badge_class }} px-2 py-1" style="font-size: 0.78rem;">
                                        {{ $institution->type_label }}
                                    </span>
                                </td>
                            </tr>
                            @if($institution->parent)
                                <tr>
                                    <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Parent Ministry:</td>
                                    <td class="text-dark" style="font-size: 0.85rem;">
                                        <a href="{{ route('institutions.show', $institution->parent) }}" class="text-decoration-none">
                                            {{ $institution->parent->name }} (Head {{ $institution->parent->financial_head_no }})
                                        </a>
                                    </td>
                                </tr>
                            @endif
                            @if($institution->hod_designation)
                                <tr>
                                    <td class="text-muted fw-semibold" style="font-size: 0.85rem;">HOD Designation:</td>
                                    <td class="text-dark" style="font-size: 0.85rem;">
                                        <strong>{{ $institution->hod_designation }}</strong>
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Status:</td>
                                <td>
                                    @if($institution->is_active)
                                        <span class="badge badge-approved"><i class="bi bi-check-circle me-1"></i>Active</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="bi bi-slash-circle me-1"></i>Inactive</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Postal Address:</td>
                                <td class="text-dark" style="font-size: 0.85rem;">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $institution->postal_address }}
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Official Email:</td>
                                <td style="font-size: 0.85rem;">
                                    @if($institution->email)
                                        <a href="mailto:{{ $institution->email }}" class="text-decoration-none">
                                            <i class="bi bi-envelope-at-fill text-primary me-1"></i>{{ $institution->email }}
                                        </a>
                                    @else
                                        <span class="text-muted">Not provided</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Phone Number:</td>
                                <td style="font-size: 0.85rem;">
                                    @if($institution->phone_number)
                                        <a href="tel:{{ $institution->phone_number }}" class="text-decoration-none text-dark">
                                            <i class="bi bi-telephone-fill text-success me-1"></i>{{ $institution->phone_number }}
                                        </a>
                                    @else
                                        <span class="text-muted">Not provided</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Registered On:</td>
                                <td class="text-muted" style="font-size: 0.85rem;">
                                    {{ $institution->created_at ? $institution->created_at->format('d M Y, h:i A') : 'Initial System Setup' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Treasury Settlement Bank Account Card -->
        <div class="col-lg-6">
            <div class="gov-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-bank2 fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Official Treasury Bank Account</h6>
                            <small class="text-muted">Verified bank details for electronic fund transfers</small>
                        </div>
                    </div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                        <i class="bi bi-shield-check me-1"></i>Verified
                    </span>
                </div>

                <!-- Realistic Bank Passbook Style Card -->
                <div class="p-3 rounded-3 text-white mb-3" style="background: linear-gradient(135deg, #0e2942 0%, #153c5e 100%); box-shadow: 0 4px 15px rgba(14,41,66,0.25);">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-bank fs-4 text-warning"></i>
                            <div>
                                <span class="fw-bold tracking-wide d-block" style="font-size: 0.95rem; letter-spacing: 0.5px;">
                                    {{ $institution->bank_name ?: 'BANK OF CEYLON' }}
                                </span>
                                @if($institution->branch_name)
                                    <small class="text-light opacity-75" style="font-size: 0.72rem;">{{ $institution->branch_name }}</small>
                                @endif
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark fw-bold" style="font-size: 0.7rem;">OFFICIAL ACCOUNT</span>
                    </div>

                    <div class="mb-3">
                        <small class="text-light opacity-75 d-block" style="font-size: 0.72rem; text-transform: uppercase;">Account Holder Name</small>
                        <div class="fw-semibold text-white fs-6 text-truncate">
                            {{ $institution->account_holder_name ?: $institution->name }}
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-end pt-2 border-top border-secondary border-opacity-25">
                        <div>
                            <small class="text-light opacity-75 d-block" style="font-size: 0.72rem; text-transform: uppercase;">Account Number</small>
                            <span class="font-monospace fs-5 fw-bold text-warning" style="letter-spacing: 1.5px;">
                                {{ $institution->account_number ?: '•••• •••• ••••' }}
                            </span>
                        </div>
                        <div class="text-end">
                            <small class="text-light opacity-75 d-block" style="font-size: 0.7rem;">FINANCIAL HEAD NO</small>
                            <span class="font-monospace fw-semibold">{{ $institution->financial_head_no }}</span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted fw-semibold" style="width: 170px; font-size: 0.85rem;">Bank Name:</td>
                                <td class="fw-semibold text-dark" style="font-size: 0.85rem;">{{ $institution->bank_name ?: 'Not set' }}</td>
                            </tr>
                            @if($institution->branch_name)
                                <tr>
                                    <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Branch Name:</td>
                                    <td class="text-dark" style="font-size: 0.85rem;">{{ $institution->branch_name }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Account Holder Name:</td>
                                <td class="text-dark" style="font-size: 0.85rem;">{{ $institution->account_holder_name ?: 'Not set' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Account Number:</td>
                                <td class="font-monospace fw-bold text-primary" style="font-size: 0.85rem;">{{ $institution->account_number ?: 'Not set' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Fund Distributions to this Institution -->
    <div class="gov-card p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-diagram-3-fill fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-0">Recent Fund Distributions</h6>
                    <small class="text-muted">Direct allocations approved and issued to this institution</small>
                </div>
            </div>
            <a href="{{ route('allocation-distributions.index', ['institution_id' => $institution->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size: 0.78rem;">
                View All Distributions
            </a>
        </div>

        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Batch Reference</th>
                        <th>Financial Year</th>
                        <th>Budget Vote</th>
                        <th>Distributed Date</th>
                        <th class="text-end">Amount (LKR)</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($institution->allocationDistributions as $dist)
                        <tr>
                            <td class="fw-bold text-dark">{{ $dist->batch_no ?? ('DIST-' . $dist->id) }}</td>
                            <td>{{ $dist->financialYear->year ?? '-' }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    Vote {{ $dist->vote->number ?? '-' }}
                                </span>
                            </td>
                            <td>{{ $dist->distributed_at ? \Carbon\Carbon::parse($dist->distributed_at)->format('d M Y') : '-' }}</td>
                            <td class="text-end fw-bold text-primary">
                                {{ number_format($dist->amount, 2) }}
                            </td>
                            <td class="text-center">
                                @if($dist->status === 'approved')
                                    <span class="badge badge-approved px-2 py-1"><i class="bi bi-check-circle me-1"></i>Approved</span>
                                @else
                                    <span class="badge badge-pending px-2 py-1">{{ ucfirst($dist->status) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No fund distributions recorded for this institution yet.
                                <div class="mt-2">
                                    <a href="{{ route('allocation-distributions.create') }}?institution_id={{ $institution->id }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-plus-lg me-1"></i> Distribute Funds Now
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
