@extends('layouts.app')

@section('title', 'TOD Imprest Types & Sub-Types - NPC Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header & Action Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-diagram-3-fill text-primary me-2"></i>TOD Imprest Classification & Types
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Configurable classification for National Treasury (TOD) cash imprests: Recurrent, Capital, Line Ministry Capital, and project sub-types
            </span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Received Imprest from TOD
            </a>
            <a href="{{ route('tod-imprest-types.create', ['parent_id' => '']) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-folder-plus me-1"></i> New Main Type
            </a>
            <a href="{{ route('tod-imprest-types.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> New Sub-Type
            </a>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">MAIN IMPREST CATEGORIES</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $totalMainTypes }}</h3>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="bi bi-folder2-open fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Recurrent, Capital & Line Ministry Capital
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="gov-card p-3 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">ACTIVE SUB-TYPES</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $totalSubTypes }}</h3>
                    </div>
                    <div class="rounded-circle bg-success-subtle text-success p-3">
                        <i class="bi bi-tags fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Salary, ORE, PSDG, CBG, Line Ministry projects
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL ACTIVE NODES</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $activeTypes }}</h3>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning p-3">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Enabled for Received Imprest from TOD
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('tod-imprest-types.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="text" name="search" class="form-control border-start-0"
                           placeholder="Search type name, sub-type, or code..."
                           value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-4">
                <select name="category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <option value="recurrent" {{ request('category') === 'recurrent' ? 'selected' : '' }}>Recurrent Imprest</option>
                    <option value="capital" {{ request('category') === 'capital' ? 'selected' : '' }}>Capital Imprest</option>
                    <option value="line_ministry_capital" {{ request('category') === 'line_ministry_capital' ? 'selected' : '' }}>Line Ministry Capital Imprest</option>
                    <option value="other" {{ request('category') === 'other' ? 'selected' : '' }}>Other / Special Grants</option>
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-filter me-1"></i> Apply Filter
                </button>
                @if(request()->anyFilled(['search', 'category']))
                    <a href="{{ route('tod-imprest-types.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Types Tree & Sub-Types List -->
    @forelse($mainTypes as $mainType)
        <div class="gov-card mb-4 overflow-hidden border">
            <!-- Main Type Header -->
            <div class="p-3 bg-light border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $mainType->category_badge_class }} px-2 py-1 text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                        {{ $mainType->category_label }}
                    </span>
                    <h5 class="fw-bold text-dark mb-0">
                        {{ $mainType->name }}
                    </h5>
                    <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size: 0.78rem;">
                        {{ $mainType->code }}
                    </span>
                    @if($mainType->is_active)
                        <span class="badge bg-success-subtle text-success" style="font-size: 0.7rem;">Active</span>
                    @else
                        <span class="badge bg-danger-subtle text-danger" style="font-size: 0.7rem;">Inactive</span>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small me-2">
                        <i class="bi bi-diagram-2 me-1"></i>{{ $mainType->subTypes->count() }} Sub-Types
                    </span>
                    <a href="{{ route('tod-imprest-types.create', ['parent_id' => $mainType->id]) }}" class="btn btn-xs btn-outline-primary" style="font-size: 0.75rem; padding: 3px 8px;">
                        <i class="bi bi-plus me-1"></i>Add Sub-Type
                    </a>
                    <a href="{{ route('tod-imprest-types.edit', $mainType) }}" class="btn btn-xs btn-outline-secondary" style="font-size: 0.75rem; padding: 3px 8px;">
                        <i class="bi bi-pencil me-1"></i>Edit
                    </a>
                    <form action="{{ route('tod-imprest-types.destroy', $mainType) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Are you sure you want to deactivate or remove this main type?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size: 0.75rem; padding: 3px 8px;">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
            </div>

            @if($mainType->description)
                <div class="px-3 py-2 bg-white text-muted small border-bottom fst-italic">
                    <i class="bi bi-info-circle me-1"></i> {{ $mainType->description }}
                </div>
            @endif

            <!-- Sub-Types Table -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light text-muted" style="font-size: 0.75rem;">
                        <tr>
                            <th class="ps-3" style="width: 140px;">SUB-TYPE CODE</th>
                            <th>SUB-TYPE NAME & DESCRIPTION</th>
                            <th style="width: 120px;">CATEGORY</th>
                            <th class="text-center" style="width: 130px;">REQUISITIONS</th>
                            <th class="text-center" style="width: 90px;">STATUS</th>
                            <th class="text-end pe-3" style="width: 140px;">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mainType->subTypes as $subType)
                            <tr>
                                <td class="ps-3">
                                    <span class="badge bg-light text-dark border font-monospace fw-semibold" style="font-size: 0.8rem;">
                                        {{ $subType->code }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $subType->name }}</div>
                                    @if($subType->description)
                                        <div class="text-muted small" style="font-size: 0.78rem;">
                                            {{ $subType->description }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $subType->category_badge_class }}" style="font-size: 0.7rem;">
                                        {{ $subType->category_label }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @php $recCount = $subType->sub_type_imprest_receipt_items_count ?? $subType->subTypeImprestReceiptItems()->count(); @endphp
                                    @if($recCount > 0)
                                        <span class="badge bg-primary-subtle text-primary">
                                            {{ $recCount }} Linked
                                        </span>
                                    @else
                                        <span class="text-muted" style="font-size: 0.75rem;">0</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($subType->is_active)
                                        <span class="badge bg-success-subtle text-success" style="font-size: 0.7rem;">Active</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger" style="font-size: 0.7rem;">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('tod-imprest-types.edit', $subType) }}" class="btn btn-outline-secondary" title="Edit Sub-Type">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('tod-imprest-types.destroy', $subType) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Deactivate or delete sub-type {{ $subType->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Deactivate / Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">
                                    <i class="bi bi-info-circle me-1"></i> No sub-types defined under this main type yet.
                                    <a href="{{ route('tod-imprest-types.create', ['parent_id' => $mainType->id]) }}" class="ms-2 text-decoration-none fw-semibold">
                                        + Add the first sub-type
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="gov-card p-5 text-center">
            <i class="bi bi-folder-x fs-1 text-muted d-block mb-3"></i>
            <h5 class="fw-bold text-dark">No Imprest Types Found</h5>
            <p class="text-muted small">No types matched your search filters. You can clear your search or create a new category.</p>
            <a href="{{ route('tod-imprest-types.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Create First TOD Imprest Type
            </a>
        </div>
    @endforelse
</div>
@endsection
