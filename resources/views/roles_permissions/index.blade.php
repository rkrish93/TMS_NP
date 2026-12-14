@extends('layouts.app')

@section('title', 'Roles & Permissions Matrix - NPC-TMS')

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb bg-transparent p-0 mb-0" style="font-size: 0.85rem;">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Dashboard</a></li>
            <li class="breadcrumb-item text-muted">Governance &amp; Master Data</li>
            <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Roles &amp; Permissions</li>
        </ol>
    </nav>

    <!-- Government Banner -->
    <div class="gov-banner mb-4">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-warning text-dark px-2 py-1" style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">
                        <i class="bi bi-shield-lock-fill me-1"></i>SUPER ADMIN CONSOLE
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white" style="font-size: 0.72rem;">
                        13th Amendment • Statutory RBAC Envelope
                    </span>
                </div>
                <h4 class="fw-bold mb-1 text-white">Statutory Roles &amp; Permissions Matrix</h4>
                <p class="mb-0 text-white-50" style="font-size: 0.88rem;">
                    Centralized access control registry for the Northern Provincial Council Treasury Management System (NPC-TMS). Manage roles, edit role permissions, and register operational permissions.
                </p>
            </div>
            <div class="col-lg-5 text-lg-end mt-3 mt-lg-0 d-flex flex-wrap justify-content-lg-end gap-2">
                <a href="{{ route('roles.create') }}" class="btn btn-warning text-dark btn-sm fw-semibold shadow-sm">
                    <i class="bi bi-shield-plus me-1"></i> Create Role
                </a>
                <a href="{{ route('permissions.create') }}" class="btn btn-light text-dark btn-sm fw-semibold shadow-sm">
                    <i class="bi bi-key-fill me-1" style="color: #7c3aed;"></i> Create Permission
                </a>
                <a href="{{ route('users.index') }}" class="btn btn-outline-light btn-sm fw-semibold">
                    <i class="bi bi-people-fill me-1"></i> Users
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4 d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 h-100 kpi-card kpi-budget">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Active Roles</div>
                        <div class="kpi-value text-primary">{{ $totalRoles }}</div>
                        <small class="text-muted" style="font-size: 0.74rem;">Hierarchical RBAC definitions</small>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-shield-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 h-100 kpi-card kpi-supplementary">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">System Permissions</div>
                        <div class="kpi-value text-purple" style="color: #7c3aed;">{{ $totalPermissions }}</div>
                        <small class="text-muted" style="font-size: 0.74rem;">Operational capabilities</small>
                    </div>
                    <div class="kpi-icon bg-purple-subtle" style="background: rgba(124, 58, 237, 0.12); color: #7c3aed;">
                        <i class="bi bi-key-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 h-100 kpi-card kpi-distributed">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Provisioned Users</div>
                        <div class="kpi-value text-warning">{{ $totalUsersWithRoles }}</div>
                        <small class="text-muted" style="font-size: 0.74rem;">Active government users</small>
                    </div>
                    <div class="kpi-icon bg-warning-subtle text-warning">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 h-100 kpi-card kpi-remaining">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Super Administrators</div>
                        <div class="kpi-value text-danger">{{ $superAdminCount }}</div>
                        <small class="text-muted" style="font-size: 0.74rem;">Root security custodians</small>
                    </div>
                    <div class="kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-lock-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Pills -->
    <ul class="nav nav-pills mb-3 gap-2" id="rbacTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active px-4 py-2 fw-semibold" id="matrix-tab" data-bs-toggle="tab" data-bs-target="#matrix" type="button" role="tab">
                <i class="bi bi-grid-3x3-gap-fill me-1"></i> Role-Permission Matrix
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link px-4 py-2 fw-semibold" id="roles-tab" data-bs-toggle="tab" data-bs-target="#roles" type="button" role="tab">
                <i class="bi bi-person-badge me-1"></i> Role Directory &amp; Specifications ({{ $roles->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link px-4 py-2 fw-semibold" id="permissions-tab" data-bs-toggle="tab" data-bs-target="#permissions" type="button" role="tab">
                <i class="bi bi-key me-1"></i> Permissions Directory ({{ $permissions->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="rbacTabContent">
        <!-- Tab 1: Comprehensive Role-Permission Access Matrix -->
        <div class="tab-pane fade show active" id="matrix" role="tabpanel">
            <div class="gov-card p-0 overflow-hidden shadow-sm">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-shield-lock me-1 text-primary"></i> Statutory Access Rights Matrix
                        </h6>
                        <small class="text-muted">Columns represent statutory system roles; rows represent granular operational permissions.</small>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="d-flex align-items-center gap-1 text-success" style="font-size: 0.78rem;">
                            <i class="bi bi-check-circle-fill"></i> Granted
                        </span>
                        <span class="d-flex align-items-center gap-1 text-muted" style="font-size: 0.78rem;">
                            <i class="bi bi-dash-circle"></i> Not Permitted
                        </span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.8rem;">
                        <thead class="table-dark" style="background: #0e2942;">
                            <tr class="align-middle text-center">
                                <th class="text-start ps-3" style="min-width: 280px; width: 32%;">Operational Permission / Capability</th>
                                @foreach($roles as $role)
                                    @php
                                        $meta = $roleMetadata[$role->name] ?? [];
                                    @endphp
                                    <th style="min-width: 120px;">
                                        <div class="fw-bold text-white text-truncate">{{ $role->name }}</div>
                                        <div class="badge {{ $meta['badge_class'] ?? 'bg-secondary' }} my-1" style="font-size: 0.65rem;">
                                            {{ $meta['level_code'] ?? 'custom' }}
                                        </div>
                                        <div>
                                            <a href="{{ route('roles.edit', $role) }}"
                                               class="btn btn-outline-light btn-xs text-white border-white-50 py-0 px-2"
                                               style="font-size: 0.68rem;"
                                               title="Edit {{ $role->name }} & Permissions">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($permissionGroups as $groupTitle => $groupData)
                                <!-- Group Header Row -->
                                <tr class="table-secondary fw-bold" style="background-color: #e2e8f0;">
                                    <td colspan="{{ $roles->count() + 1 }}" class="py-2 ps-3 text-dark">
                                        <i class="bi {{ $groupData['icon'] }} me-2 text-primary"></i>
                                        <span>{{ $groupTitle }}</span>
                                        <small class="text-muted fw-normal ms-2">({{ $groupData['description'] }})</small>
                                    </td>
                                </tr>

                                <!-- Granular Permissions -->
                                @foreach($groupData['permissions'] as $permName)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold text-dark font-monospace" style="font-size: 0.78rem;">{{ $permName }}</div>
                                        </td>
                                        @foreach($roles as $role)
                                            @php
                                                $hasPermission = $role->permissions->contains('name', $permName);
                                            @endphp
                                            <td class="text-center">
                                                @if($hasPermission)
                                                    <span class="badge bg-success-subtle text-success p-1 rounded-circle" title="{{ $role->name }} has {{ $permName }}">
                                                        <i class="bi bi-check-lg fw-bold" style="font-size: 0.95rem;"></i>
                                                    </span>
                                                @else
                                                    <span class="text-black-50 opacity-25">
                                                        <i class="bi bi-dash"></i>
                                                    </span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab 2: Role Directory & Detailed Specifications -->
        <div class="tab-pane fade" id="roles" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">Registered system roles with their active accounts and granted permissions.</span>
                <a href="{{ route('roles.create') }}" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i> Add New Role
                </a>
            </div>

            <div class="row g-3">
                @foreach($roles as $role)
                    @php
                        $meta = $roleMetadata[$role->name] ?? [];
                        $rank = App\Models\User::roleRanks()[$role->name] ?? 10;
                    @endphp
                    <div class="col-lg-6 col-xl-4">
                        <div class="gov-card p-3 h-100 d-flex flex-column border">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1">{{ $role->name }}</h6>
                                    <span class="badge {{ $meta['badge_class'] ?? 'bg-secondary' }}" style="font-size: 0.72rem;">
                                        {{ $meta['level'] ?? 'Provincial TMS' }}
                                    </span>
                                </div>
                                <span class="badge bg-light text-dark border fw-bold" title="Statutory Role Rank">
                                    Rank {{ $rank }}
                                </span>
                            </div>

                            <p class="text-muted my-2 flex-grow-1" style="font-size: 0.8rem; line-height: 1.45;">
                                {{ $meta['description'] ?? 'Statutory provincial council role definition.' }}
                            </p>

                            <div class="pt-2 border-top mt-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted fw-semibold" style="font-size: 0.75rem;">Active Assigned Accounts:</small>
                                    <span class="badge bg-primary-subtle text-primary fw-bold">
                                        {{ $role->users->count() }} user(s)
                                    </span>
                                </div>
                                <div>
                                    <small class="text-muted d-block mb-1" style="font-size: 0.72rem; font-weight: 600;">GRANTED CAPABILITIES ({{ $role->permissions->count() }}):</small>
                                    <div class="d-flex flex-wrap gap-1 mb-3" style="max-height: 90px; overflow-y: auto;">
                                        @forelse($role->permissions as $p)
                                            <span class="badge bg-light text-dark border" style="font-size: 0.68rem; font-family: monospace;">
                                                {{ $p->name }}
                                            </span>
                                        @empty
                                            <span class="text-muted" style="font-size: 0.72rem;">No permissions assigned.</span>
                                        @endforelse
                                    </div>
                                </div>

                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                                    <i class="bi bi-pencil-square me-1"></i> Edit Role &amp; Permissions
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Tab 3: Permissions Directory -->
        <div class="tab-pane fade" id="permissions" role="tabpanel">
            <div class="gov-card p-0 overflow-hidden shadow-sm">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-key-fill me-1 text-purple" style="color: #7c3aed;"></i> Operational Permissions Directory
                        </h6>
                        <small class="text-muted">Registered capabilities in the system and their assigned roles.</small>
                    </div>
                    <a href="{{ route('permissions.create') }}" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i> Add New Permission
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.82rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 25%;">Permission Key</th>
                                <th style="width: 10%;">Guard</th>
                                <th style="width: 45%;">Assigned Roles</th>
                                <th style="width: 10%;">Created</th>
                                <th class="text-end pe-3" style="width: 10%;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($permissions as $perm)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark font-monospace" style="font-size: 0.82rem;">
                                            {{ $perm->name }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-muted border" style="font-size: 0.7rem;">
                                            {{ $perm->guard_name }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @forelse($perm->roles as $r)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                                                    {{ $r->name }}
                                                </span>
                                            @empty
                                                <span class="text-muted" style="font-size: 0.72rem;">None</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="text-muted small">
                                        {{ $perm->created_at ? $perm->created_at->format('Y-m-d') : 'System' }}
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('permissions.edit', $perm) }}" class="btn btn-outline-secondary btn-sm py-1 px-2" style="font-size: 0.75rem;">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No permissions registered in system.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
