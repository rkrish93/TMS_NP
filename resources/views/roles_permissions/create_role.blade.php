@extends('layouts.app')

@section('title', 'Create New System Role - NPC-TMS')

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb bg-transparent p-0 mb-0" style="font-size: 0.85rem;">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('roles-permissions.index') }}" class="text-decoration-none text-muted">Roles &amp; Permissions</a></li>
            <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Create Role</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('roles-permissions.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h4 class="fw-bold text-dark mb-0">Create New System Role</h4>
                <span class="badge bg-danger" style="font-size: 0.72rem;">Super Admin Only</span>
            </div>
            <span class="text-muted" style="font-size: 0.85rem;">
                Define a new RBAC system role and assign its initial operational capabilities.
            </span>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-center gap-2 fw-semibold mb-1">
                <i class="bi bi-exclamation-triangle-fill"></i> Please correct the following errors:
            </div>
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('roles.store') }}">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Role Details -->
            <div class="col-lg-4">
                <div class="gov-card p-4 sticky-top" style="top: 20px;">
                    <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">
                        <i class="bi bi-shield-lock-fill me-1 text-primary"></i> Role Definition
                    </h6>

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                            Role Name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="e.g. Senior Treasury Auditor"
                               required
                               autofocus>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            Unique identifier for the system role.
                        </small>
                    </div>

                    <div class="alert alert-info py-2 px-3 border-info-subtle mb-3" style="font-size: 0.78rem;">
                        <i class="bi bi-info-circle me-1"></i>
                        <strong>Treasury Security Protocol:</strong> Roles grant aggregate permissions across provincial financial processes. Ensure least privilege.
                    </div>

                    <div class="d-grid gap-2 pt-2">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Create Role
                        </button>
                        <a href="{{ route('roles-permissions.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Column: Permissions Selection by Module -->
            <div class="col-lg-8">
                <div class="gov-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-key-fill me-1 text-warning"></i> Assign Operational Permissions
                            </h6>
                            <small class="text-muted">Select the capabilities this role is authorized to perform.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllGlobal">
                                Select All
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllGlobal">
                                Clear All
                            </button>
                        </div>
                    </div>

                    <div class="row g-3">
                        @foreach($permissionGroups as $groupTitle => $groupData)
                            <div class="col-12">
                                <div class="card border rounded-3 overflow-hidden shadow-sm">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2 px-3">
                                        <div>
                                            <i class="bi {{ $groupData['icon'] }} me-1 text-primary"></i>
                                            <strong class="text-dark" style="font-size: 0.85rem;">{{ $groupTitle }}</strong>
                                            <span class="text-muted small ms-1 d-none d-md-inline">({{ count($groupData['permissions']) }})</span>
                                        </div>
                                        <button type="button"
                                                class="btn btn-link btn-sm text-decoration-none p-0 toggle-group-btn"
                                                data-group="{{ Str::slug($groupTitle) }}"
                                                style="font-size: 0.75rem;">
                                            Select Group
                                        </button>
                                    </div>
                                    <div class="card-body p-3 bg-white">
                                        <div class="row g-2">
                                            @foreach($groupData['permissions'] as $permName)
                                                <div class="col-md-6">
                                                    <div class="form-check p-2 rounded hover-bg border" style="background: #fafbfc;">
                                                        <input class="form-check-input perm-checkbox perm-group-{{ Str::slug($groupTitle) }}"
                                                               type="checkbox"
                                                               name="permissions[]"
                                                               value="{{ $permName }}"
                                                               id="perm_{{ $permName }}"
                                                               {{ in_array($permName, old('permissions', [])) ? 'checked' : '' }}>
                                                        <label class="form-check-label fw-semibold font-monospace text-dark ms-1"
                                                               for="perm_{{ $permName }}"
                                                               style="font-size: 0.78rem; cursor: pointer;">
                                                            {{ $permName }}
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Global Select All / Clear All
        document.getElementById('selectAllGlobal')?.addEventListener('click', function () {
            document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = true);
        });

        document.getElementById('clearAllGlobal')?.addEventListener('click', function () {
            document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = false);
        });

        // Group Toggle
        document.querySelectorAll('.toggle-group-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const groupSlug = this.getAttribute('data-group');
                const checkboxes = document.querySelectorAll('.perm-group-' + groupSlug);
                const allChecked = Array.from(checkboxes).every(cb => cb.checked);
                checkboxes.forEach(cb => cb.checked = !allChecked);
                this.textContent = allChecked ? 'Select Group' : 'Clear Group';
            });
        });
    });
</script>
@endsection
