@extends('layouts.app')

@section('title', 'Settings - Imprest Types')

@section('content')
@php
    $oldObjectCodes = old('object_codes', []);
    if (!is_array($oldObjectCodes)) {
        $oldObjectCodes = [];
    }
@endphp

<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item">Settings</li>
                    <li class="breadcrumb-item active" aria-current="page">Imprest Types</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-sliders text-primary me-2"></i>Settings &mdash; Imprest Types Configuration
            </h4>

        </div>
        
    </div>

    <!-- Error Alert -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <div class="d-flex gap-2">
                <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                <div>
                    <strong class="d-block mb-1">Please correct the following errors:</strong>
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

    <!-- Add New Imprest Type Card -->
    <div class="gov-card p-4 mb-4 border-start border-4 border-primary">
        <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-plus-lg fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-0">Add Imprest Type Item</h6>
                <small class="text-muted">For Recurrent: select Sub-Project, tick multiple Object Codes (e.g. 1001, 1002, 1003), and enter a Common Name (e.g. PE - Personal Emoluments)</small>
            </div>
        </div>

        <form action="{{ route('settings.imprest-types.store') }}" method="POST" id="imprestTypeSettingForm">
            @csrf
            <div class="row g-3 align-items-start">
                <!-- Category Dropdown (Recurrent / Capital / Line Ministry) -->
                <div class="col-md-3">
                    <label for="setting_category" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Imprest Type Category <span class="text-danger">*</span>
                    </label>
                    <select name="category" id="setting_category" class="form-select" required>
                        <option value="recurrent" {{ old('category', $activeTab === 'all' ? 'recurrent' : $activeTab) === 'recurrent' ? 'selected' : '' }}>Recurrent</option>
                        <option value="capital" {{ old('category', $activeTab) === 'capital' ? 'selected' : '' }}>Capital</option>
                        <option value="line_ministry" {{ old('category', $activeTab) === 'line_ministry' ? 'selected' : '' }}>Line Ministry</option>
                    </select>
                </div>

                <!-- Sub-Project Dropdown (Shown for Recurrent, Capital & Line Ministry) -->
                <div class="col-md-3" id="fieldSubProject">
                    <label for="setting_sub_project_id" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Sub-Project <span class="text-danger">*</span>
                    </label>
                    <select name="sub_project_id" id="setting_sub_project_id" class="form-select">
                        <option value="">-- Select Sub-Project --</option>
                        @foreach($subProjects as $sp)
                            <option value="{{ $sp->id }}"
                                    data-name="{{ $sp->name }}"
                                    data-code="{{ sprintf('%03d', (int)$sp->code) }}"
                                    {{ old('sub_project_id') == $sp->id ? 'selected' : '' }}>
                                {{ sprintf('%03d', (int)$sp->code) }} - {{ $sp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Multi-Select Object Codes Picker (Shown ONLY for Recurrent: e.g. 1001, 1002, 1003) -->
                <div class="col-md-3" id="fieldObjectCodes">
                    <label class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Object Codes (Multi-Select) <span class="text-danger">*</span>
                    </label>
                    <div class="dropdown w-100">
                        <button type="button"
                                class="form-select text-start d-flex justify-content-between align-items-center"
                                id="objectCodesDropdownBtn"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="outside"
                                aria-expanded="false">
                            <span id="objectCodesBtnText" class="text-truncate text-muted">-- Select Object Codes --</span>
                        </button>
                        <div class="dropdown-menu w-100 p-2 shadow-lg border" style="min-width: 320px;">
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                                <input type="text" id="objectCodeSearchInput" class="form-control" placeholder="Search code (e.g. 1001)...">
                                <button type="button" id="clearObjectCodesBtn" class="btn btn-outline-secondary" title="Clear all">Clear</button>
                            </div>
                            <div id="objectCodesChecklist" style="max-height: 230px; overflow-y: auto;">
                                @foreach($recurrentObjects as $obj)
                                    <label class="dropdown-item rounded d-flex align-items-center gap-2 py-1 px-2 object-code-option" style="cursor: pointer; font-size: 0.82rem;">
                                        <input type="checkbox"
                                               class="form-check-input mt-0 object-code-checkbox"
                                               name="object_codes[]"
                                               value="{{ $obj->object_code }}"
                                               {{ in_array($obj->object_code, $oldObjectCodes, true) ? 'checked' : '' }}>
                                        <span class="badge bg-primary-subtle text-primary border font-monospace">{{ $obj->object_code }}</span>
                                        <span class="text-dark text-truncate" title="{{ $obj->description }}">{{ $obj->description }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div id="selectedObjectCodesChips" class="d-flex flex-wrap gap-1 mt-2"></div>
                </div>

                <!-- Common Name / Display Name Input -->
                <div class="col-md-3" id="fieldName">
                    <label for="setting_name" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;" id="settingNameLabel">
                        Common Name <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           name="name"
                           id="setting_name"
                           class="form-control"
                           value="{{ old('name') }}"
                           placeholder="e.g. PE - Personal Emoluments">
                    <div class="form-text text-muted" id="settingNameHint" style="font-size: 0.72rem;">
                        Shown in Request Imprest dropdown (e.g. PE - Personal Emoluments).
                    </div>
                </div>

                <!-- Description / Notes (Optional) -->
                <div class="col-md-9">
                    <label for="setting_description" class="form-label fw-semibold text-dark" style="font-size: 0.82rem;">
                        Description / Notes <span class="text-muted fw-normal">(Optional)</span>
                    </label>
                    <input type="text"
                           name="description"
                           id="setting_description"
                           class="form-control form-control-sm"
                           value="{{ old('description') }}"
                           placeholder="Optional remarks or scope details...">
                </div>

                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold mt-md-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Imprest Type
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Category Filter Tabs -->
    <ul class="nav nav-pills mb-3 gap-2">
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === 'all' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('settings.imprest-types.index') }}">
                All Types <span class="badge {{ $activeTab === 'all' ? 'bg-light text-primary' : 'bg-secondary-subtle text-secondary' }} ms-1">{{ $counts['all'] }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === 'recurrent' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('settings.imprest-types.index', ['category' => 'recurrent']) }}">
                Recurrent <span class="badge {{ $activeTab === 'recurrent' ? 'bg-light text-primary' : 'bg-primary-subtle text-primary' }} ms-1">{{ $counts['recurrent'] }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === 'capital' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('settings.imprest-types.index', ['category' => 'capital']) }}">
                Capital <span class="badge {{ $activeTab === 'capital' ? 'bg-light text-primary' : 'bg-warning-subtle text-warning-emphasis' }} ms-1">{{ $counts['capital'] }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === 'line_ministry' ? 'active' : 'bg-white border text-dark' }}" href="{{ route('settings.imprest-types.index', ['category' => 'line_ministry']) }}">
                Line Ministry <span class="badge {{ $activeTab === 'line_ministry' ? 'bg-light text-primary' : 'bg-info-subtle text-info' }} ms-1">{{ $counts['line_ministry'] }}</span>
            </a>
        </li>
    </ul>

    <!-- Configured Imprest Types Table -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 130px;">Category</th>
                        <th>Sub-Project</th>
                        <th style="min-width: 190px;">Object Codes</th>
                        <th>Common Name (Shown in Request Imprest)</th>
                        <th class="text-center" style="width: 90px;">Status</th>
                        <th class="text-end" style="width: 130px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($settings as $item)
                        @php $codesList = $item->object_codes_list; @endphp
                        <tr>
                            <td>
                                <span class="badge {{ $item->category_badge_class }} px-2 py-1" style="font-size: 0.75rem;">
                                    {{ $item->category_label }}
                                </span>
                            </td>
                            <td>
                                @if($item->subProject)
                                    <span class="badge bg-info-subtle text-info border border-info-subtle font-monospace me-1">
                                        {{ sprintf('%03d', (int)$item->subProject->code) }}
                                    </span>
                                    <span class="text-dark small fw-semibold">{{ $item->subProject->name }}</span>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if(!empty($codesList))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($codesList as $code)
                                            <span class="badge bg-primary-subtle text-primary border font-monospace">
                                                {{ $code }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $item->name }}</div>
                                @if($item->description)
                                    <div class="text-muted small" style="font-size: 0.75rem;">{{ $item->description }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($item->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button"
                                            class="btn btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editSettingModal{{ $item->id }}"
                                            title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('settings.imprest-types.destroy', $item) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete Imprest Type {{ addslashes($item->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editSettingModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <form action="{{ route('settings.imprest-types.update', $item) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header bg-light">
                                            <h6 class="modal-title fw-bold">
                                                <i class="bi bi-pencil-square text-primary me-1"></i>Edit {{ $item->category_label }} Imprest Type
                                            </h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Common Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control" value="{{ $item->name }}" required>
                                            </div>
                                            @if($item->category === 'recurrent')
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Object Codes <span class="text-danger">*</span></label>
                                                    <div class="border rounded p-2" style="max-height: 180px; overflow-y: auto;">
                                                        @foreach($recurrentObjects as $obj)
                                                            <label class="d-flex align-items-center gap-2 py-1 px-1 mb-0 small" style="cursor: pointer;">
                                                                <input type="checkbox"
                                                                       class="form-check-input mt-0"
                                                                       name="object_codes[]"
                                                                       value="{{ $obj->object_code }}"
                                                                       {{ in_array($obj->object_code, $codesList, true) ? 'checked' : '' }}>
                                                                <span class="badge bg-primary-subtle text-primary border font-monospace">{{ $obj->object_code }}</span>
                                                                <span class="text-dark text-truncate">{{ $obj->description }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                            <div class="mb-3">
                                                <label class="form-label small fw-bold">Description</label>
                                                <textarea name="description" class="form-control" rows="2">{{ $item->description }}</textarea>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input type="hidden" name="is_active" value="0">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitch{{ $item->id }}" {{ $item->is_active ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold" for="activeSwitch{{ $item->id }}">Active (Available in Request Imprest)</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-sliders fs-1 d-block mb-2 text-secondary"></i>
                                <div>No Imprest Type settings configured yet.</div>
                                <small>Use the form above to add Recurrent (Sub-Project + Multiple Object Codes + Common Name), Capital (Sub-Project), or Line Ministry entries.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const categorySelect = document.getElementById('setting_category');
    const fieldSubProject = document.getElementById('fieldSubProject');
    const fieldObjectCodes = document.getElementById('fieldObjectCodes');
    const fieldName = document.getElementById('fieldName');
    const subProjectSelect = document.getElementById('setting_sub_project_id');
    const nameInput = document.getElementById('setting_name');
    const nameLabel = document.getElementById('settingNameLabel');
    const nameHint = document.getElementById('settingNameHint');

    const objectCodeCheckboxes = Array.from(document.querySelectorAll('.object-code-checkbox'));
    const objectCodesBtnText = document.getElementById('objectCodesBtnText');
    const selectedChipsContainer = document.getElementById('selectedObjectCodesChips');
    const searchInput = document.getElementById('objectCodeSearchInput');
    const clearBtn = document.getElementById('clearObjectCodesBtn');
    const settingForm = document.getElementById('imprestTypeSettingForm');

    function updateObjectCodeChips() {
        const selected = objectCodeCheckboxes.filter(cb => cb.checked).map(cb => cb.value);

        selectedChipsContainer.innerHTML = '';
        if (selected.length === 0) {
            objectCodesBtnText.textContent = '-- Select Object Codes --';
            objectCodesBtnText.classList.add('text-muted');
            objectCodesBtnText.classList.remove('text-dark', 'fw-semibold');
            return;
        }

        objectCodesBtnText.textContent = `${selected.length} selected (${selected.slice(0, 3).join(', ')}${selected.length > 3 ? '...' : ''})`;
        objectCodesBtnText.classList.remove('text-muted');
        objectCodesBtnText.classList.add('text-dark', 'fw-semibold');

        selected.forEach(code => {
            const chip = document.createElement('span');
            chip.className = 'badge bg-primary-subtle text-primary border border-primary-subtle font-monospace d-inline-flex align-items-center gap-1';
            chip.style.fontSize = '0.74rem';
            chip.innerHTML = `${code} <button type="button" class="btn-close" style="font-size: 0.5rem;" aria-label="Remove ${code}"></button>`;
            chip.querySelector('button').addEventListener('click', function () {
                const cb = objectCodeCheckboxes.find(c => c.value === code);
                if (cb) {
                    cb.checked = false;
                    updateObjectCodeChips();
                }
            });
            selectedChipsContainer.appendChild(chip);
        });
    }

    objectCodeCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateObjectCodeChips);
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            document.querySelectorAll('.object-code-option').forEach(opt => {
                const text = opt.textContent.toLowerCase();
                opt.classList.toggle('d-none', term !== '' && !text.includes(term));
            });
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            objectCodeCheckboxes.forEach(cb => cb.checked = false);
            updateObjectCodeChips();
        });
    }

    function syncFieldsByCategory() {
        const cat = categorySelect.value;

        if (cat === 'recurrent') {
            fieldSubProject.classList.remove('d-none');
            fieldObjectCodes.classList.remove('d-none');
            fieldName.className = 'col-md-3';
            subProjectSelect.required = true;
            nameInput.required = true;
            nameInput.placeholder = 'e.g. PE - Personal Emoluments';
            nameLabel.innerHTML = 'Common Name <span class="text-danger">*</span>';
            nameHint.textContent = 'Shown in Request Imprest dropdown (e.g. PE - Personal Emoluments).';
        } else if (cat === 'capital') {
            fieldSubProject.classList.remove('d-none');
            fieldObjectCodes.classList.add('d-none');
            fieldName.className = 'col-md-6';
            subProjectSelect.required = true;
            nameInput.required = false;
            nameInput.placeholder = 'Auto-filled from Sub-Project...';
            nameLabel.innerHTML = 'Display Name <span class="text-muted fw-normal">(Auto-filled)</span>';
            nameHint.textContent = 'Auto-filled from selected Sub-Project or customize if needed.';
        } else {
            // line_ministry (Sub-Project dependent, same as Capital)
            fieldSubProject.classList.remove('d-none');
            fieldObjectCodes.classList.add('d-none');
            fieldName.className = 'col-md-6';
            subProjectSelect.required = true;
            nameInput.required = false;
            nameInput.placeholder = 'Auto-filled from Sub-Project...';
            nameLabel.innerHTML = 'Line Ministry Display Name <span class="text-muted fw-normal">(Auto-filled)</span>';
            nameHint.textContent = 'Auto-filled from selected Sub-Project or customize if needed.';
        }
    }

    subProjectSelect.addEventListener('change', function () {
        if (categorySelect.value === 'capital' || categorySelect.value === 'line_ministry') {
            const opt = subProjectSelect.options[subProjectSelect.selectedIndex];
            const spName = opt ? opt.getAttribute('data-name') : '';
            if (spName) {
                nameInput.value = spName;
            }
        }
    });

    settingForm.addEventListener('submit', function (e) {
        if (categorySelect.value === 'recurrent') {
            const selectedCount = objectCodeCheckboxes.filter(cb => cb.checked).length;
            if (selectedCount === 0) {
                e.preventDefault();
                alert('Please select at least one Object Code (e.g. 1001, 1002, 1003) for Recurrent Imprest.');
            }
        }
    });

    categorySelect.addEventListener('change', syncFieldsByCategory);
    syncFieldsByCategory();
    updateObjectCodeChips();
});
</script>
@endsection
