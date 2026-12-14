@extends('layouts.app')

@section('title', 'Provincial Institutions Directory')

@section('content')
<div class="container-fluid px-0">
    <!-- Header & Action Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-buildings text-primary me-2"></i>Provincial Institutions Directory
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Authorized departments, zonal councils, health boards, and local authorities registered with Northern Provincial Treasury
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('institutions.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-building-add me-1"></i> Register New Institution
            </a>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL REGISTERED</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $totalCount }}</h3>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="bi bi-buildings fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Provincial Institutions under NPC
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">ACTIVE FOR ALLOCATION</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $activeCount }}</h3>
                    </div>
                    <div class="rounded-circle bg-success-subtle text-success p-3">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Eligible for fund disbursements
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">BANK ACCOUNTS LINKED</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $withBankCount }}</h3>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning p-3">
                        <i class="bi bi-bank2 fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Configured with Treasury settlement
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">SETTLEMENT BANKS</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $uniqueBanks->count() }}</h3>
                    </div>
                    <div class="rounded-circle bg-info-subtle text-info p-3">
                        <i class="bi bi-credit-card-2-front fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Active commercial banking partners
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('institutions.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SEARCH</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Search by Name, Head No, Contact, Account..."
                           value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">INSTITUTION TYPE</label>
                <select name="institution_type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    @foreach($institutionTypes ?? \App\Models\Institution::institutionTypes() as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" {{ request('institution_type') === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">BANK</label>
                <select name="bank_name" class="form-select form-select-sm">
                    <option value="">All Banks</option>
                    @foreach($uniqueBanks as $bank)
                        <option value="{{ $bank }}" {{ request('bank_name') == $bank ? 'selected' : '' }}>{{ $bank }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="col-md-1">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">PER PAGE</label>
                <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10</option>
                    <option value="15" {{ request('per_page') == 15 ? 'selected' : '' }}>15</option>
                    <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>All</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <a href="{{ route('institutions.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Institutions Table -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="min-width: 90px;">Financial Head No</th>
                        <th style="min-width: 220px;">Institution Name</th>
                        <th style="min-width: 120px;">Institution Type</th>
                        <th style="min-width: 170px;">Postal Address</th>
                        <th style="min-width: 170px;">Official Contact</th>
                        <th style="min-width: 140px;">Bank Name</th>
                        <th style="min-width: 160px;">Account Holder Name</th>
                        <th style="min-width: 130px;">Account Number</th>
                        <th class="text-center" style="min-width: 85px;">Status</th>
                        <th class="text-end" style="min-width: 95px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($institutions as $inst)
                        <tr>
                            <!-- Financial Head No -->
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-1 fw-bold" style="font-size: 0.82rem; letter-spacing: 0.5px;">
                                    {{ $inst->financial_head_no }}
                                </span>
                            </td>

                            <!-- Institution Name -->
                            <td>
                                <div class="fw-bold text-dark">
                                    <a href="{{ route('institutions.show', $inst) }}" class="text-dark text-decoration-none hover-primary">
                                        {{ $inst->name }}
                                    </a>
                                </div>
                                @if($inst->parent)
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        <i class="bi bi-arrow-return-right me-1 text-secondary"></i>Under: {{ $inst->parent->name }}
                                    </div>
                                @endif
                                @if($inst->hod_designation)
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        <i class="bi bi-person-badge me-1 text-primary"></i>{{ $inst->hod_designation }}
                                    </div>
                                @endif
                            </td>

                            <!-- Institution Type -->
                            <td>
                                <span class="badge {{ $inst->type_badge_class }} px-2 py-1" style="font-size: 0.75rem;">
                                    {{ $inst->type_label }}
                                </span>
                            </td>

                            <!-- Postal Address -->
                            <td>
                                <div class="text-muted text-break" style="font-size: 0.78rem;">
                                    <i class="bi bi-geo-alt me-1 text-danger"></i>{{ $inst->postal_address }}
                                </div>
                            </td>

                            <!-- Email & Phone Number -->
                            <td>
                                @if($inst->email)
                                    <div>
                                        <a href="mailto:{{ $inst->email }}" class="text-decoration-none text-muted" style="font-size: 0.78rem;">
                                            <i class="bi bi-envelope text-primary me-1"></i>{{ $inst->email }}
                                        </a>
                                    </div>
                                @endif
                                @if($inst->phone_number)
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        <i class="bi bi-telephone text-success me-1"></i>{{ $inst->phone_number }}
                                    </div>
                                @endif
                                @if(!$inst->email && !$inst->phone_number)
                                    <span class="text-muted" style="font-size: 0.75rem;">-</span>
                                @endif
                            </td>

                            <!-- Bank Name & Branch -->
                            <td>
                                @if($inst->bank_name)
                                    <div class="fw-semibold text-dark" style="font-size: 0.8rem;">
                                        <i class="bi bi-bank text-warning me-1"></i>{{ $inst->bank_name }}
                                    </div>
                                    @if($inst->branch_name)
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            <i class="bi bi-geo-alt me-1 text-secondary"></i>{{ $inst->branch_name }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted" style="font-size: 0.75rem;">-</span>
                                @endif
                            </td>

                            <!-- Account Holder Name -->
                            <td>
                                @if($inst->account_holder_name)
                                    <div class="text-muted text-break" style="font-size: 0.78rem;" title="{{ $inst->account_holder_name }}">
                                        <i class="bi bi-person-badge text-secondary me-1"></i>{{ $inst->account_holder_name }}
                                    </div>
                                @else
                                    <span class="text-muted" style="font-size: 0.75rem;">-</span>
                                @endif
                            </td>

                            <!-- Account Number -->
                            <td>
                                @if($inst->account_number)
                                    <div class="font-monospace text-primary fw-medium" style="font-size: 0.8rem;">
                                        <i class="bi bi-credit-card-2-front me-1"></i>{{ $inst->account_number }}
                                    </div>
                                @else
                                    <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">Pending</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="text-center">
                                @if($inst->is_active)
                                    <span class="badge badge-approved px-2 py-1">
                                        <i class="bi bi-check-circle me-1"></i>Active
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                        <i class="bi bi-slash-circle me-1"></i>Inactive
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('institutions.show', $inst) }}"
                                       class="btn btn-outline-primary"
                                       title="View Full Profile">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('institutions.edit', $inst) }}"
                                       class="btn btn-outline-secondary"
                                       title="Edit Details">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if($inst->allocation_distributions_count == 0 && $inst->users_count == 0)
                                        <button type="button"
                                                class="btn btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteModal{{ $inst->id }}"
                                                title="Delete Institution">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>

                                <!-- Delete Confirmation Modal -->
                                @if($inst->allocation_distributions_count == 0 && $inst->users_count == 0)
                                    <div class="modal fade" id="deleteModal{{ $inst->id }}" tabindex="-1" aria-labelledby="delModalLabel{{ $inst->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered text-start">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold" id="delModalLabel{{ $inst->id }}">
                                                        <i class="bi bi-exclamation-triangle text-danger me-1"></i> Confirm Institution Deletion
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-2">Are you sure you want to delete the institution <strong>{{ $inst->name }}</strong> (Head No: <code>{{ $inst->financial_head_no }}</code>)?</p>
                                                    <p class="text-danger small mb-0">This action will be permanently recorded in the treasury audit log.</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <form action="{{ route('institutions.destroy', $inst) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger">Confirm Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                <i class="bi bi-buildings fs-1 d-block mb-2 text-secondary"></i>
                                <div>No institutions found matching the criteria.</div>
                                <a href="{{ route('institutions.create') }}" class="btn btn-primary btn-sm mt-3">
                                    <i class="bi bi-building-add me-1"></i> Register New Institution
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3 pt-3 border-top">
            @if($institutions->hasPages())
                {{ $institutions->links() }}
            @else
                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.82rem;">
                    <span>Showing <strong class="text-dark">{{ $institutions->firstItem() ?? ($institutions->total() > 0 ? 1 : 0) }}</strong> to <strong class="text-dark">{{ $institutions->lastItem() ?? $institutions->total() }}</strong> of <strong class="text-dark">{{ $institutions->total() }}</strong> institutions</span>
                    <span class="badge bg-light text-muted border">Page 1 of 1</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
