@extends('layouts.app')

@section('title', 'Create New Operational Permission - NPC-TMS')

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb bg-transparent p-0 mb-0" style="font-size: 0.85rem;">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('roles-permissions.index') }}" class="text-decoration-none text-muted">Roles &amp; Permissions</a></li>
            <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Create Permission</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('roles-permissions.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h4 class="fw-bold text-dark mb-0">Create New Permission</h4>
                <span class="badge bg-danger" style="font-size: 0.72rem;">Super Admin Only</span>
            </div>
            <span class="text-muted" style="font-size: 0.85rem;">
                Register a new granular operational capability and optionally assign it to system roles.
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

    <form method="POST" action="{{ route('permissions.store') }}">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Permission Definition -->
            <div class="col-lg-6">
                <div class="gov-card p-4">
                    <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">
                        <i class="bi bi-key-fill me-1 text-primary"></i> Permission Details
                    </h6>

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold text-dark" style="font-size: 0.85rem;">
                            Permission Key / Identifier <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control font-monospace @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="e.g. export-financial-reports"
                               required
                               autofocus>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                            Use lower-case hyphen-separated keys (e.g. <code>view-vouchers</code>, <code>reconcile-bank-statements</code>).
                        </small>
                    </div>

                    <div class="alert alert-info py-2 px-3 border-info-subtle mb-3" style="font-size: 0.78rem;">
                        <i class="bi bi-shield-check me-1"></i>
                        <strong>RBAC Standard:</strong> Once registered, this permission can be checked in Blade directives with <code>&#64;can('key-name')</code> and protected in controller middleware.
                    </div>

                    <div class="d-flex gap-2 pt-2">
                        <button type="submit" class="btn btn-primary fw-semibold px-4">
                            <i class="bi bi-check-circle me-1"></i> Save Permission
                        </button>
                        <a href="{{ route('roles-permissions.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Column: Assign to Existing Roles -->
            <div class="col-lg-6">
                <div class="gov-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-person-badge-fill me-1 text-warning"></i> Grant Immediately to Roles
                            </h6>
                            <small class="text-muted">Optionally check the roles that should hold this permission.</small>
                        </div>
                    </div>

                    <div class="row g-2">
                        @foreach($roles as $r)
                            <div class="col-12">
                                <div class="form-check p-2 rounded hover-bg border" style="background: #fafbfc;">
                                    <input class="form-check-input ms-1 me-2"
                                           type="checkbox"
                                           name="roles[]"
                                           value="{{ $r->name }}"
                                           id="role_{{ $r->id }}"
                                           {{ in_array($r->name, old('roles', [])) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold text-dark" for="role_{{ $r->id }}" style="cursor: pointer; font-size: 0.85rem;">
                                        {{ $r->name }}
                                    </label>
                                    <span class="badge bg-light text-muted border ms-2" style="font-size: 0.68rem;">
                                        {{ $r->guard_name }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
