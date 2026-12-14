@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 text-muted small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Budget Classification Masters</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="bi bi-diagram-3 me-2 text-primary"></i>Budget Classification Masters
            </h3>
            <p class="text-muted small mb-0">
                Manage and configure official 7-Segment Accounting Structure Classifications (Programme, Project, Sub-Project, Object Code) from Provincial Budget.
            </p>
        </div>
        <div class="d-flex gap-2 mt-2 mt-md-0">
            <a href="{{ route('budget-votes.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>View All Budget Votes
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-primary-subtle text-primary me-3">
                            <i class="bi bi-diagram-2 fs-4"></i>
                        </div>
                        <div>
                            <span class="text-muted small text-uppercase fw-semibold">Programmes</span>
                            <h4 class="mb-0 fw-bold text-dark">{{ $programmes->count() }} Classifications</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-success-subtle text-success me-3">
                            <i class="bi bi-folder2-open fs-4"></i>
                        </div>
                        <div>
                            <span class="text-muted small text-uppercase fw-semibold">Projects</span>
                            <h4 class="mb-0 fw-bold text-dark">{{ $projects->count() }} Classifications</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-info-subtle text-info me-3">
                            <i class="bi bi-list-nested fs-4"></i>
                        </div>
                        <div>
                            <span class="text-muted small text-uppercase fw-semibold">Sub-Projects</span>
                            <h4 class="mb-0 fw-bold text-dark">{{ $subProjects->count() }} Classifications</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="rounded-3 p-3 bg-warning-subtle text-warning me-3">
                            <i class="bi bi-hash fs-4"></i>
                        </div>
                        <div>
                            <span class="text-muted small text-uppercase fw-semibold">Object Codes</span>
                            <h4 class="mb-0 fw-bold text-dark">{{ $objectCodes->count() }} Classifications</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white border-bottom p-2">
            <ul class="nav nav-pills" id="classificationTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link fw-semibold px-4 py-2 {{ $activeTab == 'programmes' ? 'active' : '' }}" 
                       id="programmes-tab" 
                       data-bs-toggle="pill" 
                       href="#programmesPane" 
                       role="tab" 
                       aria-controls="programmesPane" 
                       aria-selected="{{ $activeTab == 'programmes' ? 'true' : 'false' }}">
                        <i class="bi bi-diagram-2 me-2"></i>1. Programmes ({{ $programmes->count() }})
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link fw-semibold px-4 py-2 {{ $activeTab == 'projects' ? 'active' : '' }}" 
                       id="projects-tab" 
                       data-bs-toggle="pill" 
                       href="#projectsPane" 
                       role="tab" 
                       aria-controls="projectsPane" 
                       aria-selected="{{ $activeTab == 'projects' ? 'true' : 'false' }}">
                        <i class="bi bi-folder2-open me-2"></i>2. Projects ({{ $projects->count() }})
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link fw-semibold px-4 py-2 {{ $activeTab == 'sub_projects' ? 'active' : '' }}" 
                       id="sub_projects-tab" 
                       data-bs-toggle="pill" 
                       href="#subProjectsPane" 
                       role="tab" 
                       aria-controls="subProjectsPane" 
                       aria-selected="{{ $activeTab == 'sub_projects' ? 'true' : 'false' }}">
                        <i class="bi bi-list-nested me-2"></i>3. Sub-Projects ({{ $subProjects->count() }})
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link fw-semibold px-4 py-2 {{ $activeTab == 'object_codes' ? 'active' : '' }}" 
                       id="object_codes-tab" 
                       data-bs-toggle="pill" 
                       href="#objectCodesPane" 
                       role="tab" 
                       aria-controls="objectCodesPane" 
                       aria-selected="{{ $activeTab == 'object_codes' ? 'true' : 'false' }}">
                        <i class="bi bi-hash me-2"></i>4. Object Codes ({{ $objectCodes->count() }})
                    </a>
                </li>
            </ul>
        </div>

        <div class="tab-content" id="classificationTabsContent">
            <!-- ===================== TAB 1: PROGRAMMES ===================== -->
            <div class="tab-pane fade {{ $activeTab == 'programmes' ? 'show active' : '' }}" id="programmesPane" role="tabpanel" aria-labelledby="programmes-tab">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-diagram-2 me-2 text-primary"></i>Programme Classifications (2-Digit Segment)</h6>
                        <small class="text-muted">Standard Programme functions mapped across 32 provincial institutions.</small>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addProgrammeModal">
                        <i class="bi bi-plus-circle me-1"></i>Add New Programme
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4" style="width: 100px;">Code</th>
                                <th style="min-width: 250px;">Programme Descriptive Name</th>
                                <th style="min-width: 300px;">Description / Scope</th>
                                <th class="text-center" style="width: 130px;">Assigned Votes</th>
                                <th class="text-end" style="width: 200px;">Total 2026 Budget</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th class="text-center" style="width: 175px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($programmes as $prog)
                                @php
                                    $pStat = $programmeStats->get($prog->code);
                                    $vCount = $pStat ? $pStat->vote_count : 0;
                                    $budget = $pStat ? (float)$pStat->total_budget : 0.0;
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <span class="font-monospace fw-bold fs-6 text-primary bg-primary-subtle px-2 py-1 rounded border border-primary-subtle">
                                            {{ $prog->formatted_code }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $prog->name }}</div>
                                        <div class="text-muted small">Code: {{ $prog->code }}</div>
                                    </td>
                                    <td>
                                        <div class="text-secondary small">{{ $prog->description ?: 'No scope details specified.' }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-dark border">
                                            {{ number_format($vCount) }} votes
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold fs-6 text-success">
                                            Rs. {{ number_format($budget, 2) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($prog->is_active)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-muted border">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editProgrammeModal{{ $prog->id }}">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </button>
                                            @if(Auth::user()->isSuperAdmin())
                                                <form action="{{ route('budget-classifications.programmes.destroy', $prog) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Delete Programme {{ $prog->formatted_code }} ({{ addslashes($prog->name) }})?{{ $vCount > 0 ? ' Note: ' . $vCount . ' assigned vote(s) will be preserved.' : '' }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Programme (Super Admin Only)">
                                                        <i class="bi bi-trash me-1"></i>Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Programme Modal -->
                                <div class="modal fade" id="editProgrammeModal{{ $prog->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('budget-classifications.programmes.update', $prog) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header bg-light">
                                                    <h6 class="modal-title fw-bold">
                                                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Programme {{ $prog->formatted_code }}
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Programme Code</label>
                                                        <input type="text" class="form-control font-monospace bg-light" value="{{ $prog->formatted_code }}" disabled>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Descriptive Title / Name <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ $prog->name }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Scope / Functional Description</label>
                                                        <textarea name="description" class="form-control" rows="3">{{ $prog->description }}</textarea>
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeProg{{ $prog->id }}" {{ $prog->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-semibold" for="activeProg{{ $prog->id }}">Status Active</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>No programme classifications configured.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===================== TAB 2: PROJECTS ===================== -->
            <div class="tab-pane fade {{ $activeTab == 'projects' ? 'show active' : '' }}" id="projectsPane" role="tabpanel" aria-labelledby="projects-tab">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-folder2-open me-2 text-success"></i>Project Classifications (2-Digit Segment)</h6>
                        <small class="text-muted">Standard Project groupings (Codes 01 through 08) defining operational divisions.</small>
                    </div>
                    <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                        <i class="bi bi-plus-circle me-1"></i>Add New Project
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4" style="width: 100px;">Code</th>
                                <th style="min-width: 250px;">Project Descriptive Name</th>
                                <th style="min-width: 300px;">Description / Scope</th>
                                <th class="text-center" style="width: 130px;">Assigned Votes</th>
                                <th class="text-end" style="width: 200px;">Total 2026 Budget</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th class="text-center" style="width: 175px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($projects as $proj)
                                @php
                                    $prStat = $projectStats->get($proj->code);
                                    $prCount = $prStat ? $prStat->vote_count : 0;
                                    $prBudget = $prStat ? (float)$prStat->total_budget : 0.0;
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <span class="font-monospace fw-bold fs-6 text-success bg-success-subtle px-2 py-1 rounded border border-success-subtle">
                                            {{ $proj->formatted_code }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $proj->name }}</div>
                                        <div class="text-muted small">Code: {{ $proj->code }}</div>
                                    </td>
                                    <td>
                                        <div class="text-secondary small">{{ $proj->description ?: 'No scope details specified.' }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-dark border">
                                            {{ number_format($prCount) }} votes
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold fs-6 text-success">
                                            Rs. {{ number_format($prBudget, 2) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($proj->is_active)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-muted border">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#editProjectModal{{ $proj->id }}">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </button>
                                            @if(Auth::user()->isSuperAdmin())
                                                <form action="{{ route('budget-classifications.projects.destroy', $proj) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Delete Project {{ $proj->formatted_code }} ({{ addslashes($proj->name) }})?{{ $prCount > 0 ? ' Note: ' . $prCount . ' assigned vote(s) will be preserved.' : '' }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Project (Super Admin Only)">
                                                        <i class="bi bi-trash me-1"></i>Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Project Modal -->
                                <div class="modal fade" id="editProjectModal{{ $proj->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('budget-classifications.projects.update', $proj) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header bg-light">
                                                    <h6 class="modal-title fw-bold">
                                                        <i class="bi bi-pencil-square me-2 text-success"></i>Edit Project {{ $proj->formatted_code }}
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Project Code</label>
                                                        <input type="text" class="form-control font-monospace bg-light" value="{{ $proj->formatted_code }}" disabled>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Descriptive Title / Name <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ $proj->name }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Scope / Functional Description</label>
                                                        <textarea name="description" class="form-control" rows="3">{{ $proj->description }}</textarea>
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeProj{{ $proj->id }}" {{ $proj->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-semibold" for="activeProj{{ $proj->id }}">Status Active</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success btn-sm fw-semibold">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>No project classifications configured.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===================== TAB 3: SUB-PROJECTS ===================== -->
            <div class="tab-pane fade {{ $activeTab == 'sub_projects' ? 'show active' : '' }}" id="subProjectsPane" role="tabpanel" aria-labelledby="sub_projects-tab">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-list-nested me-2 text-info"></i>Sub-Project Classifications (3-Digit Segment)</h6>
                        <small class="text-muted">Standard Sub-Project classifications (Codes 1, 2, 3, 8, 9, 10, 11, 12, etc.)</small>
                    </div>
                    <button type="button" class="btn btn-info btn-sm text-white fw-semibold" data-bs-toggle="modal" data-bs-target="#addSubProjectModal">
                        <i class="bi bi-plus-circle me-1"></i>Add New Sub-Project
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4" style="width: 100px;">Code</th>
                                <th style="min-width: 250px;">Sub-Project Descriptive Name</th>
                                <th style="min-width: 300px;">Description / Scope</th>
                                <th class="text-center" style="width: 130px;">Assigned Votes</th>
                                <th class="text-end" style="width: 200px;">Total 2026 Budget</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th class="text-center" style="width: 175px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subProjects as $sp)
                                @php
                                    $spStat = $subProjectStats->get($sp->code);
                                    $spCount = $spStat ? $spStat->vote_count : 0;
                                    $spBudget = $spStat ? (float)$spStat->total_budget : 0.0;
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <span class="font-monospace fw-bold fs-6 text-info bg-info-subtle px-2 py-1 rounded border border-info-subtle">
                                            {{ sprintf('%03d', (int)$sp->code) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $sp->name }}</div>
                                        <div class="text-muted small">Code: {{ $sp->code }}</div>
                                    </td>
                                    <td>
                                        <div class="text-secondary small">{{ $sp->description ?: 'No scope details specified.' }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-dark border">
                                            {{ number_format($spCount) }} votes
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold fs-6 text-success">
                                            Rs. {{ number_format($spBudget, 2) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($sp->is_active)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-muted border">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#editSubProjectModal{{ $sp->id }}">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </button>
                                            @if(Auth::user()->isSuperAdmin())
                                                <form action="{{ route('budget-classifications.sub-projects.destroy', $sp) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Delete Sub-Project {{ sprintf('%03d', (int)$sp->code) }} ({{ addslashes($sp->name) }})?{{ $spCount > 0 ? ' Note: ' . $spCount . ' assigned vote(s) will be preserved.' : '' }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Sub-Project (Super Admin Only)">
                                                        <i class="bi bi-trash me-1"></i>Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Sub-Project Modal -->
                                <div class="modal fade" id="editSubProjectModal{{ $sp->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('budget-classifications.sub-projects.update', $sp) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header bg-light">
                                                    <h6 class="modal-title fw-bold">
                                                        <i class="bi bi-pencil-square me-2 text-info"></i>Edit Sub-Project {{ sprintf('%03d', (int)$sp->code) }}
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Sub-Project Code</label>
                                                        <input type="text" class="form-control font-monospace bg-light" value="{{ sprintf('%03d', (int)$sp->code) }}" disabled>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Descriptive Title / Name <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ $sp->name }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Scope / Functional Description</label>
                                                        <textarea name="description" class="form-control" rows="3">{{ $sp->description }}</textarea>
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSp{{ $sp->id }}" {{ $sp->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-semibold" for="activeSp{{ $sp->id }}">Status Active</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-info btn-sm text-white fw-semibold">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>No sub-project classifications configured.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ===================== TAB 4: OBJECT CODES ===================== -->
            <div class="tab-pane fade {{ $activeTab == 'object_codes' ? 'show active' : '' }}" id="objectCodesPane" role="tabpanel" aria-labelledby="object_codes-tab">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-hash me-2 text-warning"></i>Object Code Classifications (4-Digit Segment)</h6>
                        <small class="text-muted">Official Object Codes stored in <code>object_code</code> table (Recurrent &lt; 2000, Capital &ge; 2000).</small>
                    </div>
                    <button type="button" class="btn btn-warning btn-sm text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#addObjectCodeModal">
                        <i class="bi bi-plus-circle me-1"></i>Add New Object Code
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4" style="width: 110px;">Code</th>
                                <th style="min-width: 280px;">Object Code Description</th>
                                <th class="text-center" style="width: 130px;">Category</th>
                                <th class="text-center" style="width: 130px;">Assigned Votes</th>
                                <th class="text-end" style="width: 200px;">Total 2026 Budget</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th class="text-center" style="width: 175px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($objectCodes as $oc)
                                @php
                                    $ocStat = $objectCodeStats->get($oc->code);
                                    $ocCount = $ocStat ? $ocStat->vote_count : 0;
                                    $ocBudget = $ocStat ? (float)$ocStat->total_budget : 0.0;
                                    $isCapital = is_numeric($oc->code) && (int)$oc->code >= 2000;
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <span class="font-monospace fw-bold fs-6 text-warning-emphasis bg-warning-subtle px-2 py-1 rounded border border-warning-subtle">
                                            {{ $oc->code }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $oc->description }}</div>
                                        <div class="text-muted small">Object Code: {{ $oc->code }}</div>
                                    </td>
                                    <td class="text-center">
                                        @if($isCapital)
                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle">Capital</span>
                                        @else
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Recurrent</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-dark border">
                                            {{ number_format($ocCount) }} votes
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <span class="fw-bold fs-6 text-success">
                                            Rs. {{ number_format($ocBudget, 2) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($oc->is_active)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-muted border">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-warning text-dark" data-bs-toggle="modal" data-bs-target="#editObjectCodeModal{{ $oc->id }}">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </button>
                                            @if(Auth::user()->isSuperAdmin())
                                                <form action="{{ route('budget-classifications.object-codes.destroy', $oc) }}"
                                                      method="POST"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Delete Object Code {{ $oc->code }} ({{ addslashes($oc->description) }})?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Object Code (Super Admin Only)">
                                                        <i class="bi bi-trash me-1"></i>Delete
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Object Code Modal -->
                                <div class="modal fade" id="editObjectCodeModal{{ $oc->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow">
                                            <form action="{{ route('budget-classifications.object-codes.update', $oc) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header bg-light">
                                                    <h6 class="modal-title fw-bold">
                                                        <i class="bi bi-pencil-square me-2 text-warning"></i>Edit Object Code {{ $oc->code }}
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Object Code</label>
                                                        <input type="text" class="form-control font-monospace bg-light" value="{{ $oc->code }}" disabled>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small text-muted fw-bold">Object Code Description <span class="text-danger">*</span></label>
                                                        <input type="text" name="description" class="form-control" value="{{ $oc->description }}" required>
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeOc{{ $oc->id }}" {{ $oc->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-semibold" for="activeOc{{ $oc->id }}">Status Active</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-warning btn-sm text-dark fw-semibold">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>No object codes configured.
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

<!-- ===================== ADD PROGRAMME MODAL ===================== -->
<div class="modal fade" id="addProgrammeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('budget-classifications.programmes.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle me-2"></i>Add New Programme Classification
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Programme Code (e.g. 3, 8, 9, 10, 40) <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control font-monospace" placeholder="e.g. 12" required>
                        <div class="form-text small text-muted">Matches the 2-digit PROGRAMME segment in vote codes.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Descriptive Title / Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Provincial Forestry & Green Conservation" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Scope / Functional Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Explain the functional scope and institutional coverage..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Save Programme</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===================== ADD PROJECT MODAL ===================== -->
<div class="modal fade" id="addProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('budget-classifications.projects.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle me-2"></i>Add New Project Classification
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Project Code (e.g. 1, 2, 3... 8) <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control font-monospace" placeholder="e.g. 9" required>
                        <div class="form-text small text-muted">Matches the 2-digit PROJECT segment in vote codes.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Descriptive Title / Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Environmental Sustainable Infrastructure" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Scope / Functional Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Explain the operational role of this project division..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold">Save Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===================== ADD SUB-PROJECT MODAL ===================== -->
<div class="modal fade" id="addSubProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('budget-classifications.sub-projects.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-info text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle me-2"></i>Add New Sub-Project Classification
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Sub-Project Code (e.g. 1, 2, 3, 8, 9, 10, 11, 12) <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control font-monospace" placeholder="e.g. 13" required>
                        <div class="form-text small text-muted">Matches the 3-digit SUB_PROJECT segment in vote codes.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Descriptive Title / Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Special Disaster Recovery & Relief" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Scope / Functional Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Explain the financial purpose and sub-project scope..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info btn-sm text-white fw-semibold">Save Sub-Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ===================== ADD OBJECT CODE MODAL ===================== -->
<div class="modal fade" id="addObjectCodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('budget-classifications.object-codes.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-warning text-dark">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle me-2"></i>Add New Object Code Classification
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Object Code (e.g. 1001, 1201, 2001) <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control font-monospace" placeholder="e.g. 1409" required>
                        <div class="form-text small text-muted">Matches the 4-digit OBJECT segment in vote codes (&lt;2000: Recurrent, &ge;2000: Capital).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Object Code Description <span class="text-danger">*</span></label>
                        <input type="text" name="description" class="form-control" placeholder="e.g. Salaries and Wages, Fuel and Lubricants..." required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm text-dark fw-semibold">Save Object Code</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
