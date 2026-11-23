@extends('layouts.app')

@section('title', 'User Profile - ' . $user->name)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('users.index') }}" class="text-decoration-none">Users</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $user->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-person-circle text-primary me-2"></i>{{ $user->name }}
                </h4>
                @if($user->is_active)
                    <span class="badge badge-approved px-2 py-1"><i class="bi bi-check-circle me-1"></i>Active</span>
                @else
                    <span class="badge bg-secondary px-2 py-1"><i class="bi bi-slash-circle me-1"></i>Inactive</span>
                @endif
            </div>
            <div class="text-muted mt-1" style="font-size: 0.85rem;">
                NIC: <strong class="font-monospace text-primary">{{ $user->nic ?: 'Pending' }}</strong> |
                Role: <strong class="text-dark">{{ $user->role_name }}</strong>
            </div>
        </div>
        <div class="d-flex gap-2">
            @can('update', $user)
                <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit Profile
                </a>
            @endcan

            @can('toggleStatus', $user)
                <form action="{{ route('users.toggle-status', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirm {{ $user->is_active ? 'deactivating' : 'activating' }} {{ $user->name }}?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-{{ $user->is_active ? 'warning' : 'success' }} btn-sm">
                        <i class="bi {{ $user->is_active ? 'bi-person-dash' : 'bi-person-check' }} me-1"></i>
                        {{ $user->is_active ? 'Deactivate Account' : 'Activate Account' }}
                    </button>
                </form>
            @endcan

            @can('resetPassword', $user)
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                    <i class="bi bi-key me-1"></i> Reset Password
                </button>
            @endcan

            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Directory
            </a>
        </div>
    </div>

    <!-- Overview Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="text-muted fw-semibold" style="font-size: 0.75rem;">USER LEVEL &amp; ACCESS</div>
                <h4 class="fw-bold text-dark mb-0 mt-1">
                    <i class="bi {{ $user->user_level === 'npc_treasury' ? 'bi-bank' : 'bi-building' }} me-1 text-primary"></i>
                    {{ $user->user_level_label }}
                </h4>
                <div class="mt-2 text-muted" style="font-size: 0.75rem;">
                    Role: <span class="badge {{ $user->role_badge_class }}">{{ $user->role_name }}</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="text-muted fw-semibold" style="font-size: 0.75rem;">ASSIGNED INSTITUTION</div>
                <h5 class="fw-bold text-dark mb-0 mt-1 text-truncate">
                    {{ $user->institution ? $user->institution->name : 'NPC Treasury' }}
                </h5>
                <div class="mt-2 text-muted font-monospace" style="font-size: 0.75rem;">
                    Head {{ $user->institution ? $user->institution->financial_head_no : 'Central' }}
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="gov-card p-3 border-start border-4 border-info">
                <div class="text-muted fw-semibold" style="font-size: 0.75rem;">AUDIT ACTIVITIES RECORDED</div>
                <h3 class="fw-bold text-info mb-0 mt-1">{{ $auditLogs->count() }} Actions</h3>
                <div class="mt-2 text-muted" style="font-size: 0.75rem;">
                    Official actions logged in TMS
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Information Grid -->
    <div class="row g-4 mb-4">
        <!-- Profile Details Card -->
        <div class="col-lg-6">
            <div class="gov-card p-4 h-100">
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-person-vcard fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Official Profile Credentials</h6>
                        <small class="text-muted">Civil and contact records</small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted fw-semibold" style="width: 170px; font-size: 0.85rem;">Full Name:</td>
                                <td class="fw-bold text-dark" style="font-size: 0.85rem;">{{ $user->name }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">NIC Number:</td>
                                <td>
                                    <span class="badge bg-light text-primary border font-monospace px-2 py-1 fw-bold">
                                        {{ $user->nic ?: 'Not specified' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Designation:</td>
                                <td class="text-dark" style="font-size: 0.85rem;">{{ $user->designation ?: 'Government Officer' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Official Email:</td>
                                <td style="font-size: 0.85rem;">
                                    <a href="mailto:{{ $user->email }}" class="text-decoration-none">
                                        <i class="bi bi-envelope-at me-1 text-primary"></i>{{ $user->email }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Mobile Phone:</td>
                                <td style="font-size: 0.85rem;">
                                    <a href="tel:{{ $user->mobile_number }}" class="text-decoration-none text-dark">
                                        <i class="bi bi-telephone me-1 text-success"></i>{{ $user->mobile_number ?: 'Not specified' }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">User Level:</td>
                                <td>
                                    <span class="badge {{ $user->user_level_badge_class }} px-2 py-1" style="font-size: 0.78rem;">
                                        {{ $user->user_level_label }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">System Role:</td>
                                <td>
                                    <span class="badge {{ $user->role_badge_class }} px-2 py-1" style="font-size: 0.78rem;">
                                        {{ $user->role_name }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Account Status:</td>
                                <td>
                                    @if($user->is_active)
                                        <span class="badge badge-approved"><i class="bi bi-check-circle me-1"></i>Active</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="bi bi-slash-circle me-1"></i>Inactive</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold" style="font-size: 0.85rem;">Registered On:</td>
                                <td class="text-muted" style="font-size: 0.85rem;">
                                    {{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : 'System Initial Setup' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Assigned Institution Card -->
        <div class="col-lg-6">
            <div class="gov-card p-4 h-100">
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-bank2 fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Institutional Jurisdiction</h6>
                        <small class="text-muted">Statutory budget envelope and fund access scope</small>
                    </div>
                </div>

                @if($user->institution)
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <strong class="fs-6 text-dark d-block">{{ $user->institution->name }}</strong>
                                <span class="badge bg-primary-subtle text-primary font-monospace mt-1">
                                    Financial Head No: {{ $user->institution->financial_head_no }}
                                </span>
                            </div>
                            <span class="badge {{ $user->institution->type_badge_class }}">{{ $user->institution->type_label }}</span>
                        </div>
                        <div class="text-muted" style="font-size: 0.8rem;">
                            <i class="bi bi-geo-alt text-danger me-1"></i>{{ $user->institution->postal_address }}
                        </div>
                        @if($user->institution->bank_name)
                            <div class="text-muted mt-1" style="font-size: 0.78rem;">
                                <i class="bi bi-bank text-warning me-1"></i>Settlement: {{ $user->institution->bank_name }}
                                @if($user->institution->branch_name) - {{ $user->institution->branch_name }} @endif
                                (A/C: {{ $user->institution->account_number }})
                            </div>
                        @endif
                    </div>

                    <div class="alert alert-info py-2 px-3 border-info-subtle mb-0" style="font-size: 0.8rem;">
                        <i class="bi bi-shield-check text-primary me-1"></i>
                        <strong>Strict Scope:</strong> This officer can only create, certify, or view imprest requests and financial distributions allocated specifically to <strong>{{ $user->institution->name }}</strong>.
                    </div>
                @else
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <strong class="fs-6 text-dark d-block">Northern Provincial Treasury</strong>
                        <span class="badge bg-primary font-monospace mt-1">Central Provincial Administration</span>
                        <div class="text-muted mt-2" style="font-size: 0.8rem;">
                            Provincial Treasury, Kaithady, Jaffna, Northern Province
                        </div>
                    </div>

                    <div class="alert alert-primary py-2 px-3 border-primary-subtle mb-0" style="font-size: 0.8rem;">
                        <i class="bi bi-shield-lock-fill text-primary me-1"></i>
                        <strong>Provincial Jurisdiction:</strong> User operates with central treasury scope across provincial allocations, imprest verifications, and approvals.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Audit Logs by this User (Requirement 10) -->
    <div class="gov-card p-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-secondary-subtle text-secondary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-clock-history fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-0">Official Activity Audit Trail</h6>
                    <small class="text-muted">Recorded administrative actions and operations in TMS</small>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 170px;">Timestamp</th>
                        <th style="min-width: 180px;">Action Performed</th>
                        <th style="min-width: 160px;">Target Resource</th>
                        <th style="min-width: 120px;">Record ID</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $log)
                        <tr>
                            <td class="font-monospace text-muted">
                                {{ $log->performed_at ? $log->performed_at->format('d M Y, h:i:s A') : '-' }}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="text-capitalize font-monospace">
                                {{ str_replace('_', ' ', $log->table_name) }}
                            </td>
                            <td class="font-monospace text-primary">
                                #{{ $log->record_id }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                <i class="bi bi-clock-history fs-3 d-block mb-1 text-secondary"></i>
                                No recent activity audit trail recorded for this user.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Password Reset Modal -->
@can('resetPassword', $user)
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('users.reset-password', $user) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="resetPasswordModalLabel">
                        <i class="bi bi-key-fill text-primary me-2"></i>Reset Password: {{ $user->name }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted" style="font-size: 0.85rem;">
                        Enter a new password for <strong>{{ $user->name }}</strong> ({{ $user->email }}). The user will be required to use this new credential on next sign-in.
                    </p>

                    <div class="mb-3">
                        <label for="modal_password" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">New Password</label>
                        <input type="password" name="password" id="modal_password" class="form-control" required minlength="8" placeholder="Minimum 8 characters">
                    </div>

                    <div class="mb-3">
                        <label for="modal_password_confirmation" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="modal_password_confirmation" class="form-control" required minlength="8" placeholder="Re-enter new password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection
