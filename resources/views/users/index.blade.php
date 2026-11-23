@extends('layouts.app')

@section('title', 'User Management - Northern Provincial Council')

@section('content')
<div class="container-fluid px-0">
    <!-- Header & Action Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">User Management</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-people-fill text-primary me-2"></i>User Management Directory
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official user registry, role-based access control (RBAC), and administrative directory for Northern Provincial Council TMS
            </span>
        </div>
        @can('create', App\Models\User::class)
            <div class="d-flex gap-2">
                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus-fill me-1"></i> Register New User
                </a>
            </div>
        @endcan
    </div>

    <!-- Alert Messages -->
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2 align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
                <div>{{ session('warning') }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL REGISTERED USERS</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $totalUsers }}</h3>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Active NPC System Accounts
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">ACTIVE ACCOUNTS</div>
                        <h3 class="fw-bold text-success mb-0 mt-1">{{ $activeUsers }}</h3>
                    </div>
                    <div class="rounded-circle bg-success-subtle text-success p-3">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Authorized to sign in &amp; transact
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">NPC TREASURY USERS</div>
                        <h3 class="fw-bold text-info mb-0 mt-1">{{ $treasuryUsers }}</h3>
                    </div>
                    <div class="rounded-circle bg-info-subtle text-info p-3">
                        <i class="bi bi-bank fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Treasury administration officers
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">PROVINCIAL INSTITUTIONS</div>
                        <h3 class="fw-bold text-warning mb-0 mt-1">{{ $institutionUsers }}</h3>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning p-3">
                        <i class="bi bi-buildings fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Departmental &amp; Zonal users
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-end">
            <!-- Keyword Search -->
            <div class="col-md-3">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">SEARCH</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Search by Name, NIC, Email, Mobile..."
                           value="{{ request('search') }}">
                </div>
            </div>

            <!-- User Level Filter -->
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">USER LEVEL</label>
                <select name="user_level" class="form-select form-select-sm">
                    <option value="">All User Levels</option>
                    @foreach($userLevels as $lvlKey => $lvlLabel)
                        <option value="{{ $lvlKey }}" {{ request('user_level') === $lvlKey ? 'selected' : '' }}>{{ $lvlLabel }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Role Filter -->
            <div class="col-md-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">ROLE</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    @foreach($availableRoles as $rName)
                        <option value="{{ $rName }}" {{ request('role') === $rName ? 'selected' : '' }}>{{ $rName }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Institution Filter -->
            @if(Auth::user()->isTreasuryAdmin() || Auth::user()->isAuditor())
                <div class="col-md-2">
                    <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">INSTITUTION</label>
                    <select name="institution_id" class="form-select form-select-sm">
                        <option value="">All Institutions</option>
                        @foreach($institutions as $inst)
                            <option value="{{ $inst->id }}" {{ request('institution_id') == $inst->id ? 'selected' : '' }}>
                                {{ $inst->financial_head_no ? $inst->financial_head_no . ' - ' : '' }}{{ $inst->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Status Filter -->
            <div class="col-md-1">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.75rem;">STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="min-width: 220px;">Full Name &amp; NIC</th>
                        <th style="min-width: 170px;">Official Contact</th>
                        <th style="min-width: 140px;">Designation</th>
                        <th style="min-width: 160px;">User Level</th>
                        <th style="min-width: 180px;">Assigned Institution</th>
                        <th style="min-width: 160px;">System Role</th>
                        <th class="text-center" style="min-width: 90px;">Status</th>
                        <th class="text-end" style="min-width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <!-- Full Name & NIC -->
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-size: 0.9rem;">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <a href="{{ route('users.show', $user) }}" class="text-dark text-decoration-none hover-primary">
                                                {{ $user->name }}
                                            </a>
                                        </div>
                                        @if($user->nic)
                                            <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.72rem;">
                                                <i class="bi bi-card-text me-1"></i>{{ $user->nic }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Contact -->
                            <td>
                                <div>
                                    <a href="mailto:{{ $user->email }}" class="text-decoration-none text-muted" style="font-size: 0.8rem;">
                                        <i class="bi bi-envelope-at me-1 text-primary"></i>{{ $user->email }}
                                    </a>
                                </div>
                                @if($user->mobile_number)
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        <i class="bi bi-telephone me-1 text-success"></i>{{ $user->mobile_number }}
                                    </div>
                                @endif
                            </td>

                            <!-- Designation -->
                            <td>
                                <div class="text-dark fw-medium" style="font-size: 0.82rem;">
                                    {{ $user->designation ?: 'Officer' }}
                                </div>
                            </td>

                            <!-- User Level -->
                            <td>
                                <span class="badge {{ $user->user_level_badge_class }} px-2 py-1" style="font-size: 0.75rem;">
                                    <i class="bi {{ $user->user_level === 'npc_treasury' ? 'bi-bank' : 'bi-building' }} me-1"></i>
                                    {{ $user->user_level_label }}
                                </span>
                            </td>

                            <!-- Institution -->
                            <td>
                                @if($user->institution)
                                    <div class="text-dark fw-semibold" style="font-size: 0.82rem;">
                                        <a href="{{ route('institutions.show', $user->institution) }}" class="text-decoration-none text-dark">
                                            {{ $user->institution->name }}
                                        </a>
                                    </div>
                                    <small class="text-muted font-monospace" style="font-size: 0.72rem;">
                                        Head {{ $user->institution->financial_head_no }}
                                    </small>
                                @else
                                    <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">NPC Treasury</span>
                                @endif
                            </td>

                            <!-- System Role -->
                            <td>
                                <span class="badge {{ $user->role_badge_class }} px-2 py-1" style="font-size: 0.75rem;">
                                    <i class="bi bi-shield-lock me-1"></i>{{ $user->role_name }}
                                </span>
                            </td>

                            <!-- Status -->
                            <td class="text-center">
                                @if($user->is_active)
                                    <span class="badge badge-approved px-2 py-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-check-circle me-1"></i>Active
                                    </span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-slash-circle me-1"></i>Inactive
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary" title="View Profile">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    @can('update', $user)
                                        <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-primary" title="Edit User">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan

                                    @can('toggleStatus', $user)
                                        <form action="{{ route('users.toggle-status', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} user {{ $user->name }}?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-{{ $user->is_active ? 'warning' : 'success' }}" title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}">
                                                <i class="bi {{ $user->is_active ? 'bi-person-dash' : 'bi-person-check' }}"></i>
                                            </button>
                                        </form>
                                    @endcan

                                    @can('delete', $user)
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete user {{ $user->name }}? (Accounts with transaction history will be deactivated instead).');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
                                    <strong>No users found matching your search and filter criteria.</strong>
                                    <div class="mt-2">
                                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">Clear Filters</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="pt-3 border-top mt-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
