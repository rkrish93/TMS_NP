@extends('layouts.app')

@section('title', 'Profile - ' . $user->name)

@section('content')
@php
    $canSeeJurisdiction = Auth::user()->isSuperAdmin()
        || Auth::user()->isCentralTreasury()
        || Auth::user()->isInstituteAdmin();

    $nameParts = preg_split('/\s+/', trim($user->name));
    $initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . (isset($nameParts[1]) ? substr($nameParts[count($nameParts) - 1], 0, 1) : ''));
@endphp

<style>
    .profile-hero {
        background: linear-gradient(135deg, #0e2942 0%, #153c60 65%, #0b2035 100%);
        border-radius: 14px;
        border-bottom: 3px solid #c69214;
        color: #ffffff;
        position: relative;
        overflow: hidden;
    }
    .profile-hero::after {
        content: '';
        position: absolute;
        top: -70px;
        right: -70px;
        width: 240px;
        height: 240px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(198, 146, 20, 0.2) 0%, rgba(198, 146, 20, 0) 70%);
        pointer-events: none;
    }
    .profile-avatar {
        width: 72px;
        height: 72px;
        border-radius: 18px;
        background: linear-gradient(135deg, #eab949 0%, #b5830d 100%);
        color: #0e2942;
        font-size: 1.65rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        position: relative;
        flex-shrink: 0;
    }
    .profile-avatar .status-dot {
        position: absolute;
        bottom: -3px;
        right: -3px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 3px solid #0e2942;
    }
    .info-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 0.95rem;
        height: 100%;
        transition: border-color 0.15s ease;
    }
    .info-tile:hover {
        border-color: #cbd5e1;
    }
    .info-tile-label {
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        color: #64748b;
        margin-bottom: 0.2rem;
    }
    .info-tile-value {
        font-size: 0.88rem;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }
</style>

<div class="container-fluid px-0">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0" style="font-size: 0.8rem;">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
            @if(Auth::user()->canAccessMenu('view-users'))
                <li class="breadcrumb-item"><a href="{{ route('users.index') }}" class="text-decoration-none">User Management</a></li>
            @endif
            <li class="breadcrumb-item active" aria-current="page">{{ $user->name }}</li>
        </ol>
    </nav>

    <!-- Executive Profile Hero Banner -->
    <div class="profile-hero p-4 mb-4 shadow-sm">
        <div class="row align-items-center g-3" style="position: relative; z-index: 1;">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3">
                    <div class="profile-avatar">
                        {{ $initials }}
                        <span class="status-dot {{ $user->is_active ? 'bg-success' : 'bg-secondary' }}"
                              title="{{ $user->is_active ? 'Active Account' : 'Inactive Account' }}"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h4 class="fw-bold text-white mb-0">{{ $user->name }}</h4>
                            @if($user->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.7rem;">
                                    <i class="bi bi-check-circle-fill me-1"></i>Active
                                </span>
                            @else
                                <span class="badge bg-secondary px-2 py-1" style="font-size: 0.7rem;">
                                    <i class="bi bi-slash-circle me-1"></i>Inactive
                                </span>
                            @endif
                        </div>

                        <div class="text-white text-opacity-75 mb-2" style="font-size: 0.86rem;">
                            {{ $user->designation ?: 'Government Officer' }}
                            @if($user->institution)
                                &bull; <span class="text-warning fw-medium">{{ $user->institution->name }}</span>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 0.76rem;">
                            <span class="badge bg-warning text-dark fw-semibold px-2 py-1">
                                <i class="bi bi-shield-fill-check me-1"></i>{{ $user->role_name }}
                            </span>
                            <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 font-monospace px-2 py-1">
                                <i class="bi bi-card-text me-1 text-warning"></i>NIC: {{ $user->nic ?: 'Pending' }}
                            </span>
                            <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 px-2 py-1">
                                <i class="bi bi-envelope me-1 text-warning"></i>{{ $user->email }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 text-lg-end">
                <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                    @can('update', $user)
                        <a href="{{ route('users.edit', $user) }}" class="btn btn-warning text-dark btn-sm fw-semibold px-3 shadow-sm">
                            <i class="bi bi-pencil-square me-1"></i> Edit Profile
                        </a>
                    @endcan

                    @can('resetPassword', $user)
                        <button type="button" class="btn btn-light text-dark btn-sm fw-semibold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                            <i class="bi bi-key-fill me-1 text-primary"></i> Reset Password
                        </button>
                    @endcan

                    @can('toggleStatus', $user)
                        <form action="{{ route('users.toggle-status', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirm {{ $user->is_active ? 'deactivating' : 'activating' }} {{ addslashes($user->name) }}?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm fw-semibold px-3 {{ $user->is_active ? 'btn-outline-warning' : 'btn-success' }}">
                                <i class="bi {{ $user->is_active ? 'bi-person-dash' : 'bi-person-check' }} me-1"></i>
                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    @endcan

                    @if(Auth::user()->canAccessMenu('view-users'))
                        <a href="{{ route('users.index') }}" class="btn btn-outline-light btn-sm px-3">
                            <i class="bi bi-arrow-left me-1"></i> Directory
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Main Profile Content Grid -->
    <div class="row g-4 mb-4">
        <!-- Personal & Account Information Card -->
        <div class="{{ $canSeeJurisdiction ? 'col-lg-7' : 'col-12' }}">
            <div class="gov-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-person-vcard-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Official Profile Credentials</h6>
                            <small class="text-muted">Personal identity, contact details, and system access</small>
                        </div>
                    </div>
                    <span class="badge {{ $user->user_level_badge_class }} px-2 py-1" style="font-size: 0.74rem;">
                        <i class="bi {{ $user->user_level === 'npc_treasury' ? 'bi-bank' : 'bi-building' }} me-1"></i>{{ $user->user_level_label }}
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-person me-1"></i>Full Name</div>
                            <div class="info-tile-value">{{ $user->name }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-card-text me-1"></i>NIC Number</div>
                            <div class="info-tile-value font-monospace text-primary">{{ $user->nic ?: 'Not specified' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-briefcase me-1"></i>Designation</div>
                            <div class="info-tile-value">{{ $user->designation ?: 'Government Officer' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-shield-lock me-1"></i>System Role</div>
                            <div class="info-tile-value">
                                <span class="badge {{ $user->role_badge_class }} px-2 py-1" style="font-size: 0.76rem;">
                                    {{ $user->role_name }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-envelope-at me-1"></i>Official Email</div>
                            <div class="info-tile-value">
                                <a href="mailto:{{ $user->email }}" class="text-decoration-none text-primary">
                                    {{ $user->email }}
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-telephone me-1"></i>Mobile Phone</div>
                            <div class="info-tile-value">
                                @if($user->mobile_number)
                                    <a href="tel:{{ $user->mobile_number }}" class="text-decoration-none text-dark">
                                        {{ $user->mobile_number }}
                                    </a>
                                @else
                                    <span class="text-muted fw-normal">Not specified</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-calendar-check me-1"></i>Registered On</div>
                            <div class="info-tile-value text-muted fw-medium">
                                {{ $user->created_at ? $user->created_at->format('d M Y, h:i A') : 'System Initial Setup' }}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-tile-label"><i class="bi bi-activity me-1"></i>Audit Activities</div>
                            <div class="info-tile-value text-info">
                                {{ $auditLogs->count() }} Recorded Action(s)
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Assigned Institution Card (Visible to Institution Admin, Treasury & Super Admin; hidden from Institution User) --}}
        @if($canSeeJurisdiction)
        <div class="col-lg-5">
            <div class="gov-card p-4 h-100 d-flex flex-column">
                <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div class="rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="bi bi-bank2 fs-5"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Institutional Jurisdiction</h6>
                        <small class="text-muted">Assigned entity, settlement bank, and access scope</small>
                    </div>
                </div>

                @if($user->institution)
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-bold text-dark fs-6">{{ $user->institution->name }}</div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace mt-1">
                                    Head {{ $user->institution->financial_head_no }}
                                </span>
                            </div>
                            @if($user->user_level === 'npc_treasury')
                                <span class="badge bg-primary text-white">Central Treasury</span>
                            @else
                                <span class="badge {{ $user->institution->type_badge_class }}">{{ $user->institution->type_label }}</span>
                            @endif
                        </div>

                        <div class="d-flex flex-column gap-2 mt-3 pt-2 border-top" style="font-size: 0.8rem;">
                            @if($user->institution->postal_address)
                                <div class="d-flex align-items-start gap-2 text-muted">
                                    <i class="bi bi-geo-alt-fill text-danger mt-1"></i>
                                    <span>{{ $user->institution->postal_address }}</span>
                                </div>
                            @endif
                            @if($user->institution->bank_name)
                                <div class="d-flex align-items-start gap-2 text-muted">
                                    <i class="bi bi-bank text-warning mt-1"></i>
                                    <div>
                                        <strong class="text-dark">{{ $user->institution->bank_name }}</strong>
                                        @if($user->institution->branch_name)
                                            &mdash; {{ $user->institution->branch_name }}
                                        @endif
                                        @if($user->institution->account_number)
                                            <div class="font-monospace text-primary small">A/C: {{ $user->institution->account_number }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            @if($user->institution->email)
                                <div class="d-flex align-items-center gap-2 text-muted">
                                    <i class="bi bi-envelope text-primary"></i>
                                    <span>{{ $user->institution->email }}</span>
                                </div>
                            @endif
                            @if($user->institution->phone_number)
                                <div class="d-flex align-items-center gap-2 text-muted">
                                    <i class="bi bi-telephone text-success"></i>
                                    <span>{{ $user->institution->phone_number }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($user->user_level === 'npc_treasury')
                        <div class="alert alert-primary py-2 px-3 border-primary-subtle mb-0 mt-auto" style="font-size: 0.79rem;">
                            <i class="bi bi-shield-lock-fill text-primary me-1"></i>
                            <strong>Provincial Jurisdiction:</strong> Operates with central treasury scope under <strong>{{ $user->institution->name }}</strong> across provincial allocations, imprest verifications, and approvals.
                        </div>
                    @else
                        <div class="alert alert-info py-2 px-3 border-info-subtle mb-0 mt-auto" style="font-size: 0.79rem;">
                            <i class="bi bi-shield-check text-primary me-1"></i>
                            <strong>Institutional Scope:</strong> Authorized to manage, certify, and review imprest requests and allocations specifically for <strong>{{ $user->institution->name }}</strong>.
                        </div>
                    @endif
                @else
                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <strong class="fs-6 text-dark d-block">Northern Provincial Council Treasury</strong>
                        <span class="badge bg-primary font-monospace mt-1">Central Provincial Administration</span>
                        <div class="text-muted mt-2" style="font-size: 0.8rem;">
                            Provincial Treasury, Kaithady, Jaffna, Northern Province
                        </div>
                    </div>

                    <div class="alert alert-primary py-2 px-3 border-primary-subtle mb-0 mt-auto" style="font-size: 0.79rem;">
                        <i class="bi bi-shield-lock-fill text-primary me-1"></i>
                        <strong>Provincial Jurisdiction:</strong> User operates with central treasury scope across provincial allocations, imprest verifications, and approvals.
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>

    <!-- Recent Activity Audit Trail -->
    <div class="gov-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-3 bg-secondary-subtle text-secondary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                    <i class="bi bi-clock-history fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-0">Recent Activity Trail</h6>
                    <small class="text-muted">Latest recorded actions performed by {{ $user->name }}</small>
                </div>
            </div>
            <span class="badge bg-light text-dark border px-3 py-1" style="font-size: 0.76rem;">
                Showing last {{ $auditLogs->count() }} action(s)
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.82rem;">
                <thead class="table-light text-muted text-uppercase" style="font-size: 0.7rem;">
                    <tr>
                        <th style="min-width: 175px;">Timestamp</th>
                        <th style="min-width: 190px;">Action Performed</th>
                        <th style="min-width: 160px;">Module / Resource</th>
                        <th class="text-end" style="width: 110px;">Record ID</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $log)
                        <tr>
                            <td class="font-monospace text-muted">
                                {{ $log->performed_at ? $log->performed_at->format('d M Y, h:i A') : '-' }}
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">
                                    {{ str_replace('_', ' ', $log->action) }}
                                </span>
                            </td>
                            <td class="text-capitalize text-dark fw-medium">
                                {{ str_replace('_', ' ', $log->table_name) }}
                            </td>
                            <td class="text-end font-monospace fw-semibold text-secondary">
                                #{{ $log->record_id }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                <i class="bi bi-clock-history fs-3 d-block mb-1 text-secondary opacity-50"></i>
                                No recent activity recorded for this account.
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
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('users.reset-password', $user) }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h6 class="modal-title fw-bold" id="resetPasswordModalLabel">
                        <i class="bi bi-key-fill text-primary me-2"></i>Reset Password &mdash; {{ $user->name }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted small mb-3">
                        Enter a new password for <strong>{{ $user->name }}</strong> ({{ $user->email }}).
                    </p>

                    <div class="mb-3">
                        <label for="modal_password" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">New Password</label>
                        <input type="password" name="password" id="modal_password" class="form-control" required minlength="8" placeholder="Minimum 8 characters">
                    </div>

                    <div class="mb-0">
                        <label for="modal_password_confirmation" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">Confirm New Password</label>
                        <input type="password" name="password_confirmation" id="modal_password_confirmation" class="form-control" required minlength="8" placeholder="Re-enter new password">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">
                        <i class="bi bi-check-circle me-1"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection
