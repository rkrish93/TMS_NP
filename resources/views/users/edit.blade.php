@extends('layouts.app')

@section('title', 'Edit User - ' . $user->name)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('users.index') }}" class="text-decoration-none">Users</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('users.show', $user) }}" class="text-decoration-none">{{ $user->name }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-pencil-square text-primary me-2"></i>Edit User: {{ $user->name }}
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Modify user profile parameters, role-based authorization, and account accessibility
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-eye me-1"></i> View Profile
            </a>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Directory
            </a>
        </div>
    </div>

    <!-- Error Summary Card -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                <div>
                    <strong class="d-block mb-1">Please correct the following errors before submitting:</strong>
                    <ul class="mb-0 ps-3" style="font-size: 0.85rem;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Edit Form -->
    <form action="{{ route('users.update', $user) }}" method="POST" id="editUserForm">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- Left Column: Personal Identity & Contact -->
            <div class="col-lg-7">
                <!-- Card 1: Official Identity -->
                <div class="gov-card p-4 mb-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-person-badge fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Personal &amp; Official Identity</h6>
                            <small class="text-muted">Civil identity and contact credentials</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Full Name -->
                        <div class="col-12">
                            <label for="name" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Full Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                                <input type="text"
                                       class="form-control @error('name') is-invalid @enderror"
                                       id="name"
                                       name="name"
                                       value="{{ old('name', $user->name) }}"
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- NIC Number -->
                        <div class="col-md-6">
                            <label for="nic" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                NIC Number <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-card-text"></i></span>
                                <input type="text"
                                       class="form-control text-uppercase @error('nic') is-invalid @enderror"
                                       id="nic"
                                       name="nic"
                                       value="{{ old('nic', $user->nic) }}"
                                       required>
                                @error('nic')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Designation -->
                        <div class="col-md-6">
                            <label for="designation" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Official Designation <span class="text-muted fw-normal">(Optional)</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-briefcase"></i></span>
                                <select class="form-select @error('designation') is-invalid @enderror"
                                        id="designation"
                                        name="designation">
                                    <option value="">-- Select Designation (Optional) --</option>
                                    @php
                                        $allDesignations = $designations ?? \App\Models\User::designations();
                                    @endphp
                                    @if($user->designation && !in_array($user->designation, $allDesignations, true))
                                        <option value="{{ $user->designation }}" {{ old('designation', $user->designation) === $user->designation ? 'selected' : '' }}>
                                            {{ $user->designation }}
                                        </option>
                                    @endif
                                    @foreach($allDesignations as $desig)
                                        <option value="{{ $desig }}" {{ old('designation', $user->designation) === $desig ? 'selected' : '' }}>
                                            {{ $desig }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('designation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Official Email -->
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Email Address <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope-at"></i></span>
                                <input type="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       id="email"
                                       name="email"
                                       value="{{ old('email', $user->email) }}"
                                       required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Mobile Number -->
                        <div class="col-md-6">
                            <label for="mobile_number" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Official Mobile Number <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-telephone"></i></span>
                                <input type="text"
                                       class="form-control @error('mobile_number') is-invalid @enderror"
                                       id="mobile_number"
                                       name="mobile_number"
                                       value="{{ old('mobile_number', $user->mobile_number) }}"
                                       required>
                                @error('mobile_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Password (Optional update) -->
                <div class="gov-card p-4">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-key-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Change Password (Optional)</h6>
                            <small class="text-muted">Leave blank if you do not want to alter the current password</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                New Password
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-lock-fill"></i></span>
                                <input type="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       id="password"
                                       name="password"
                                       placeholder="Leave blank to keep unchanged">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Confirm New Password
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-shield-lock"></i></span>
                                <input type="password"
                                       class="form-control"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       placeholder="Re-enter new password">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Institutional Assignment & Role -->
            <div class="col-lg-5">
                <div class="gov-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
                        <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-shield-check fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Role &amp; Institutional Assignment</h6>
                            <small class="text-muted">User Level &amp; Role-based access control (RBAC)</small>
                        </div>
                    </div>

                    <div class="row g-3 flex-grow-1">
                        <!-- User Level -->
                        <div class="col-12">
                            <label class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                User Level <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex gap-3 mt-1">
                                <div class="form-check form-check-inline p-2 border rounded flex-fill {{ old('user_level', $user->user_level) === 'npc_treasury' ? 'border-primary bg-primary-subtle' : 'bg-light' }}"
                                     id="radioContainerTreasury"
                                     style="cursor: pointer;"
                                     onclick="selectUserLevel('npc_treasury')">
                                    <input class="form-check-input"
                                           type="radio"
                                           name="user_level"
                                           id="levelTreasury"
                                           value="npc_treasury"
                                           {{ old('user_level', $user->user_level) === 'npc_treasury' ? 'checked' : '' }}
                                           onchange="handleUserLevelChange()">
                                    <label class="form-check-label fw-semibold text-dark ms-1" for="levelTreasury" style="cursor: pointer;">
                                        <i class="bi bi-bank text-primary me-1"></i>NPC Treasury
                                    </label>
                                </div>

                                <div class="form-check form-check-inline p-2 border rounded flex-fill {{ old('user_level', $user->user_level) === 'provincial_institution' ? 'border-primary bg-primary-subtle' : 'bg-light' }}"
                                     id="radioContainerInstitution"
                                     style="cursor: pointer;"
                                     onclick="selectUserLevel('provincial_institution')">
                                    <input class="form-check-input"
                                           type="radio"
                                           name="user_level"
                                           id="levelInstitution"
                                           value="provincial_institution"
                                           {{ old('user_level', $user->user_level) === 'provincial_institution' ? 'checked' : '' }}
                                           onchange="handleUserLevelChange()">
                                    <label class="form-check-label fw-semibold text-dark ms-1" for="levelInstitution" style="cursor: pointer;">
                                        <i class="bi bi-building text-warning me-1"></i>Provincial Institution
                                    </label>
                                </div>
                            </div>
                            @error('user_level')
                                <div class="text-danger mt-1" style="font-size: 0.78rem;">{{ $message }}</div>
                            @enderror
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                                Select whether the user belongs to the central Provincial Treasury or an external provincial department.
                            </small>
                        </div>

                        <!-- NPC Treasury Auto-Assignment Notice -->
                        <div class="col-12" id="treasuryNoticeBox">
                            <label class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Assigned Institution <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.68rem;">Auto-Assigned</span>
                            </label>
                            <div class="input-group mb-2">
                                <span class="input-group-text bg-primary-subtle text-primary border-primary-subtle"><i class="bi bi-bank2"></i></span>
                                <input type="text"
                                       class="form-control bg-light fw-semibold text-dark border-primary-subtle"
                                       value="{{ ($treasuryInstitution->head_no ?? '315') ? 'Head ' . ($treasuryInstitution->head_no ?? '315') . ' - ' : '' }}{{ $treasuryInstitution->name ?? 'Northern Provincial Council Treasury' }}"
                                       readonly>
                            </div>
                            <div class="alert alert-info py-2 px-3 border-info-subtle mb-0" style="font-size: 0.78rem;">
                                <i class="bi bi-info-circle-fill me-1 text-primary"></i>
                                <strong>Auto-Assigned:</strong> Selecting <strong>NPC Treasury</strong> automatically assigns this user to <strong>{{ $treasuryInstitution->name ?? 'Northern Provincial Council Treasury' }}</strong>.
                            </div>
                        </div>

                        <!-- Institution Field (Dynamically displayed ONLY when Provincial Institution is selected) -->
                        <div class="col-12" id="institutionFieldWrapper" style="display: none;">
                            <label for="institution_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Provincial Institution <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-buildings"></i></span>
                                <select name="institution_id"
                                        id="institution_id"
                                        class="form-select @error('institution_id') is-invalid @enderror">
                                    <option value="">-- Select Provincial Institution --</option>
                                    @foreach($institutions as $inst)
                                        <option value="{{ $inst->id }}" {{ old('institution_id', $user->institution_id) == $inst->id ? 'selected' : '' }}>
                                            {{ $inst->head_no ? 'Head ' . $inst->head_no . ' - ' : '' }}{{ $inst->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('institution_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                The user's transactions and fund access will be strictly restricted to this institution.
                            </small>
                        </div>

                        <!-- System Role -->
                        <div class="col-12">
                            <label for="role" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                System Role (RBAC) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-shield-lock-fill"></i></span>
                                <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
                                    @foreach($assignableRoles as $r)
                                        <option value="{{ $r }}" {{ old('role', $user->roles->first()?->name) === $r ? 'selected' : '' }}>{{ $r }}</option>
                                    @endforeach
                                </select>
                                @error('role')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            @if(Auth::id() === $user->id && !Auth::user()->isSuperAdmin())
                                <small class="text-warning d-block mt-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-lock me-1"></i>You cannot modify your own assigned role privileges.
                                </small>
                            @endif
                        </div>

                        <!-- Account Status -->
                        <div class="col-12">
                            <label class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                                Account Status
                            </label>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="is_active"
                                       name="is_active"
                                       value="1"
                                       {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                                       {{ Auth::id() === $user->id ? 'disabled' : '' }}>
                                <label class="form-check-label fw-semibold text-dark ms-1" for="is_active" style="font-size: 0.85rem;">
                                    Active for system access
                                </label>
                                @if(Auth::id() === $user->id)
                                    <input type="hidden" name="is_active" value="1">
                                    <div class="text-muted" style="font-size: 0.72rem;">You cannot deactivate your currently logged-in account.</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="pt-4 mt-3 border-top d-flex gap-2 justify-content-end">
                        <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    const isSuperAdmin = @json(Auth::user()->isSuperAdmin());
    const assignableRoles = @json($assignableRoles);
    const treasuryRoles = @json($treasuryRoles);
    const institutionRoles = @json($institutionRoles);
    let selectedRole = "{{ old('role', $user->roles->first()?->name ?? '') }}";
    const userOriginalRole = "{{ $user->roles->first()?->name ?? '' }}";

    function selectUserLevel(level) {
        const radio = level === 'npc_treasury' ? document.getElementById('levelTreasury') : document.getElementById('levelInstitution');
        if (radio) {
            radio.checked = true;
            handleUserLevelChange();
        }
    }

    function updateRoleOptions(isTreasury) {
        const roleSelect = document.getElementById('role');
        if (!roleSelect) return;

        const currentVal = roleSelect.value || selectedRole;
        let targetRoles;

        if (isSuperAdmin) {
            const instOnly = ['Institution Administrator', 'Institution Officer', 'Institution Admin', 'Institution User'];
            if (isTreasury) {
                targetRoles = assignableRoles.filter(r => !instOnly.includes(r));
            } else {
                const treasuryOnly = ['Super Admin', 'Super Administrator', 'Treasury Admin', 'Treasury Administrator', 'Treasury User', 'Treasury Officer', 'Treasury Finance Officer', 'Provincial Treasury Admin', 'Budget Officer', 'Approver'];
                targetRoles = assignableRoles.filter(r => !treasuryOnly.includes(r));
            }
        } else {
            const baseRoles = isTreasury ? treasuryRoles : institutionRoles;
            targetRoles = baseRoles.filter(r => assignableRoles.includes(r));
        }

        // If user already has a special role (e.g. Super Admin or Auditor) and it matches current value, preserve it
        if (userOriginalRole && !targetRoles.includes(userOriginalRole) && currentVal === userOriginalRole) {
            targetRoles.unshift(userOriginalRole);
        }

        // Rebuild options with filtered roles
        roleSelect.innerHTML = '<option value="">-- Select Authorized Role --</option>';

        let matched = false;
        targetRoles.forEach(roleName => {
            const opt = document.createElement('option');
            opt.value = roleName;
            opt.textContent = roleName;
            if (roleName === currentVal) {
                opt.selected = true;
                matched = true;
            }
            roleSelect.appendChild(opt);
        });

        if (matched) {
            selectedRole = currentVal;
            roleSelect.value = currentVal;
        } else {
            selectedRole = '';
            roleSelect.value = '';
        }
    }

    function handleUserLevelChange() {
        const treasuryRadio = document.getElementById('levelTreasury');
        const institutionRadio = document.getElementById('levelInstitution');
        const isTreasury = treasuryRadio ? treasuryRadio.checked : false;

        const institutionWrapper = document.getElementById('institutionFieldWrapper');
        const institutionSelect = document.getElementById('institution_id');
        const treasuryNotice = document.getElementById('treasuryNoticeBox');
        const containerTreasury = document.getElementById('radioContainerTreasury');
        const containerInstitution = document.getElementById('radioContainerInstitution');

        // Dynamic visual highlighting
        if (containerTreasury && containerInstitution) {
            if (isTreasury) {
                containerTreasury.classList.add('border-primary', 'bg-primary-subtle');
                containerTreasury.classList.remove('bg-light');
                containerInstitution.classList.remove('border-primary', 'bg-primary-subtle');
                containerInstitution.classList.add('bg-light');
            } else {
                containerInstitution.classList.add('border-primary', 'bg-primary-subtle');
                containerInstitution.classList.remove('bg-light');
                containerTreasury.classList.remove('border-primary', 'bg-primary-subtle');
                containerTreasury.classList.add('bg-light');
            }
        }

        // Toggle dropdown vs treasury notice
        if (isTreasury) {
            if (institutionWrapper) institutionWrapper.style.display = 'none';
            if (institutionSelect) institutionSelect.removeAttribute('required');
            if (treasuryNotice) treasuryNotice.style.display = 'block';
        } else {
            if (institutionWrapper) institutionWrapper.style.display = 'block';
            if (institutionSelect) institutionSelect.setAttribute('required', 'required');
            if (treasuryNotice) treasuryNotice.style.display = 'none';
        }

        // Filter system roles dropdown
        updateRoleOptions(isTreasury);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const roleSelect = document.getElementById('role');
        if (roleSelect) {
            roleSelect.addEventListener('change', function() {
                selectedRole = this.value;
            });
        }
        handleUserLevelChange();
    });
</script>
@endsection
