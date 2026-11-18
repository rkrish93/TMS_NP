@extends('layouts.app')

@section('title', 'New TOD Imprest Type - NPC Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-tag-fill text-primary me-2"></i>Create TOD Imprest Type / Sub-Type
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Define a new classification code for National Treasury (TOD) cash imprest requisitions
            </span>
        </div>
        <div>
            <a href="{{ route('tod-imprest-types.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Types List
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="gov-card p-4">
                <form action="{{ route('tod-imprest-types.store') }}" method="POST">
                    @csrf

                    <!-- Classification Scope Selector -->
                    <div class="mb-4 p-3 bg-light rounded border">
                        <label for="parent_id" class="form-label fw-bold text-dark">
                            Parent Main Type <span class="text-muted fw-normal">(Leave empty if creating a top-level Main Type)</span>
                        </label>
                        <select name="parent_id" id="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                            <option value="">-- None: This is a Top-Level Main Type (e.g. Recurrent, Capital) --</option>
                            @foreach($mainTypes as $mainType)
                                <option value="{{ $mainType->id }}"
                                    data-category="{{ $mainType->category }}"
                                    {{ (old('parent_id', $preselectedParentId) == $mainType->id) ? 'selected' : '' }}>
                                    [MAIN] {{ $mainType->name }} ({{ $mainType->code }}) &mdash; {{ $mainType->category_label }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted" id="parent_help_text">
                            Selecting a parent creates a sub-type (e.g., Teachers Salary under Recurrent Imprest, PSDG under Capital Imprest).
                        </div>
                        @error('parent_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <!-- Name -->
                        <div class="col-md-8">
                            <label for="name" class="form-label fw-semibold text-dark">
                                Type / Sub-Type Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name" id="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   placeholder="e.g. Teachers Salary Imprest, PSDG, Health Project"
                                   value="{{ old('name') }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Code -->
                        <div class="col-md-4">
                            <label for="code" class="form-label fw-semibold text-dark">
                                Unique Code <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="code" id="code"
                                   class="form-control font-monospace text-uppercase @error('code') is-invalid @enderror"
                                   placeholder="e.g. REC-TCHR, CAP-PSDG"
                                   value="{{ old('code') }}" required>
                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Category -->
                        <div class="col-md-6">
                            <label for="category" class="form-label fw-semibold text-dark">
                                Category <span class="text-danger">*</span>
                            </label>
                            <select name="category" id="category" class="form-select @error('category') is-invalid @enderror" required>
                                <option value="recurrent" {{ old('category') === 'recurrent' ? 'selected' : '' }}>Recurrent Imprest</option>
                                <option value="capital" {{ old('category') === 'capital' ? 'selected' : '' }}>Capital Imprest</option>
                                <option value="line_ministry_capital" {{ old('category') === 'line_ministry_capital' ? 'selected' : '' }}>Line Ministry Capital Imprest</option>
                                <option value="other" {{ old('category') === 'other' ? 'selected' : '' }}>Other / Special Grant</option>
                            </select>
                            <div class="form-text text-muted">Major budgetary classification of fund inflow.</div>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Sort Order -->
                        <div class="col-md-6">
                            <label for="sort_order" class="form-label fw-semibold text-dark">
                                Display Sort Order
                            </label>
                            <input type="number" name="sort_order" id="sort_order"
                                   class="form-control @error('sort_order') is-invalid @enderror"
                                   value="{{ old('sort_order', 10) }}" min="0" max="999">
                            <div class="form-text text-muted">Lower numbers appear first in requisition dropdowns.</div>
                            @error('sort_order')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold text-dark">
                                Purpose & Scope Description
                            </label>
                            <textarea name="description" id="description" rows="3"
                                      class="form-control @error('description') is-invalid @enderror"
                                      placeholder="Brief explanation of allowable expenditures under this imprest category...">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Active Toggle -->
                        <div class="col-12">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                                       {{ old('is_active', '1') ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-dark" for="is_active">
                                    Active for TOD Requisitions
                                </label>
                            </div>
                            <span class="text-muted small">Inactive types cannot be selected on new TOD imprest requests.</span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('tod-imprest-types.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Save Imprest Type
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const parentSelect = document.getElementById('parent_id');
    const categorySelect = document.getElementById('category');

    parentSelect.addEventListener('change', function () {
        const selectedOpt = parentSelect.options[parentSelect.selectedIndex];
        const cat = selectedOpt.getAttribute('data-category');
        if (cat) {
            categorySelect.value = cat;
        }
    });
});
</script>
@endsection
