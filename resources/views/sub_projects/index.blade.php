@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 text-muted small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Sub-Project Master</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="bi bi-diagram-2 me-2 text-primary"></i>Sub-Project Classifications Master
            </h3>
            <p class="text-muted small mb-0">Configure standard descriptive names and titles for Sub-Project codes (e.g. 1, 2, 3, 8, 9, 10, 11, 12).</p>
        </div>
        <div class="d-flex gap-2 mt-2 mt-md-0">
            <a href="{{ route('budget-votes.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>View All Budget Votes
            </a>
            @if(Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser())
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSubProjectModal">
                    <i class="bi bi-plus-circle me-1"></i>Add Sub-Project Code
                </button>
            @endif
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

    <!-- Sub Projects List Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-list-columns-reverse me-2 text-secondary"></i>Sub-Project Codes & Descriptive Titles</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1">
                    {{ $subProjects->count() }} Classifications Configured
                </span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4" style="width: 100px;">Code</th>
                        <th style="min-width: 250px;">Sub-Project Descriptive Name</th>
                        <th>Description / Scope</th>
                        <th class="text-center" style="width: 120px;">Assigned Votes</th>
                        <th class="text-end" style="width: 200px;">Total 2026 Budget</th>
                        <th class="text-center" style="width: 100px;">Status</th>
                        <th class="text-end pe-4" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subProjects as $sp)
                        @php
                            $budget = $budgetTotals[$sp->code] ?? 0;
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-secondary-subtle text-dark border px-2 py-1 font-monospace fw-bold fs-6">
                                    {{ sprintf('%03d', (int)$sp->code) }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $sp->name }}</div>
                                <span class="text-muted small">Code: {{ $sp->code }}</span>
                            </td>
                            <td>
                                <span class="text-secondary small">{{ $sp->description ?: '—' }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">
                                    {{ number_format($sp->votes_count) }} votes
                                </span>
                            </td>
                            <td class="text-end fw-bold text-primary">
                                Rs. {{ number_format($budget, 2) }}
                            </td>
                            <td class="text-center">
                                @if($sp->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @if(Auth::user()->isSuperAdmin() || Auth::user()->isTreasuryUser())
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editSubProjectModal{{ $sp->id }}">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                @else
                                    <span class="text-muted small">View Only</span>
                                @endif
                            </td>
                        </tr>

                        <!-- Edit Modal for this Sub-Project -->
                        <div class="modal fade" id="editSubProjectModal{{ $sp->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <form action="{{ route('sub-projects.update', $sp) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header bg-light">
                                            <h5 class="modal-title fw-bold">
                                                <i class="bi bi-pencil me-2 text-primary"></i>Edit Sub-Project {{ $sp->code }}
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small text-muted">Sub-Project Code</label>
                                                <input type="text" class="form-control bg-light font-monospace" value="{{ $sp->code }}" disabled>
                                                <div class="form-text">Code cannot be changed as it is linked to 7-segment vote codes.</div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Descriptive Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control" value="{{ $sp->name }}" required>
                                                <div class="form-text">e.g. General Administration, Institutional Services, Development Activities</div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold small">Description / Scope</label>
                                                <textarea name="description" class="form-control" rows="3">{{ $sp->description }}</textarea>
                                            </div>
                                            <div class="form-check form-switch mt-3">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitch{{ $sp->id }}" {{ $sp->is_active ? 'checked' : '' }}>
                                                <label class="form-check-label fw-bold small" for="activeSwitch{{ $sp->id }}">Classification Active</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-check2-circle me-1"></i>Save Changes
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No sub-projects configured yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Sub-Project Modal -->
<div class="modal fade" id="createSubProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('sub-projects.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle me-2 text-primary"></i>Add New Sub-Project Code
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Sub-Project Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control font-monospace" placeholder="e.g. 4, 5, 13" required>
                        <div class="form-text">Single or multi-digit code (e.g. 1 to 99).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Descriptive Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Special Development Programme" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Description / Scope</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Optional details on scope of this sub-project..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Create Classification
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
