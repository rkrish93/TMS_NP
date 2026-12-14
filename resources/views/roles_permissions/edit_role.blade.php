@extends('layouts.app')

@section('title', 'Edit Role & Permissions: ' . $role->name . ' - NPC-TMS')

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb bg-transparent p-0 mb-0" style="font-size: 0.85rem;">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('roles-permissions.index') }}" class="text-decoration-none text-muted">Roles &amp; Permissions</a></li>
            <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Edit Role: {{ $role->name }}</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('roles-permissions.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h4 class="fw-bold text-dark mb-0">Edit Role &amp; Permissions</h4>
                <span class="badge {{ $roleMetadata[$role->name]['badge_class'] ?? 'bg-primary' }}">
                    {{ $role->name }}
                </span>
            </div>
            <span class="text-muted" style="font-size: 0.85rem;">
                Modify role details and grant or revoke operational capabilities for all users assigned to this role.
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

    <form method="POST" action="{{ route('roles.update', $role) }}">
        @csrf
        @method('PUT')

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
                               value="{{ old('name', $role->name) }}"
                               {{ in_array($role->name, ['Super Admin', 'Super Administrator']) ? 'readonly' : 'required' }}>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @if(in_array($role->name, ['Super Admin', 'Super Administrator']))
                            <small class="text-danger d-block mt-1" style="font-size: 0.75rem;">
                                <i class="bi bi-lock-fill me-1"></i> Root Super Admin role name is immutable and always retains all system permissions automatically.
                            </small>
                        @else
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                                Unique system identifier for this role.
                            </small>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small mb-1">Assigned Users Count</label>
                        <div class="fw-bold text-dark">
                            <span class="badge bg-primary-subtle text-primary fs-6">{{ $role->users()->count() }} User(s)</span>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">
                            Updating permissions immediately affects all assigned accounts.
                        </small>
                    </div>

                    <div class="alert alert-warning py-2 px-3 border-warning-subtle mb-3" style="font-size: 0.78rem;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Live Cache Notice:</strong> Permission changes will immediately flush application permission caches and take effect upon next user request.
                    </div>

                    <div class="d-grid gap-2 pt-2">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Update Role &amp; Permissions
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
                                <i class="bi bi-key-fill me-1 text-warning"></i> Configure Role Permissions
                            </h6>
                            <small class="text-muted">Check or uncheck permissions to grant or revoke access for <strong>{{ $role->name }}</strong>.</small>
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
                                            Toggle Group
                                        </button>
                                    </div>
                                    <div class="card-body p-3 bg-white">
                                        <div class="row g-2">
                                            @foreach($groupData['permissions'] as $permName)
                                                @php
                                                    $isChecked = in_array($permName, old('permissions', $rolePermissions));
                                                @endphp
                                                <div class="col-md-6">
                                                    <div class="form-check p-2 rounded hover-bg border {{ $isChecked ? 'bg-light border-primary-subtle' : '' }}" style="background: #fafbfc;">
                                                        <input class="form-check-input perm-checkbox perm-group-{{ Str::slug($groupTitle) }}"
                                                               type="checkbox"
                                                               name="permissions[]"
                                                               value="{{ $permName }}"
                                                               id="perm_{{ $permName }}"
                                                               {{ $isChecked ? 'checked' : '' }}>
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
            });
        });
    });
</script>
@endsection
