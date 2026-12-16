@extends('layouts.app')

@section('title', 'Imprest Management - Northern Provincial Treasury')

@section('content')
<div class="container-fluid px-0">
    <!-- Header & Action Bar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-cash-stack text-warning me-2"></i>Imprest Management & Advances
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official 4-stage electronic workflow: Request &rarr; Institute Certification &rarr; Treasury Availability Check &rarr; Treasury Issuance
            </span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($user->canRequestImprest())
                <a href="{{ route('imprests.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> New Imprest Request
                </a>
            @endif
            @if(!$isTreasury)
                <a href="{{ route('imprests.received') }}" class="btn btn-outline-success btn-sm fw-semibold">
                    <i class="bi bi-wallet2 me-1"></i> Received Imprests
                </a>
            @else
                <a href="{{ route('imprests.ready-to-release') }}" class="btn btn-outline-primary btn-sm fw-semibold">
                    <i class="bi bi-send-check me-1"></i> Ready to Release List
                    @if((($readyToReleaseCount ?? 0) + ($pendingReleaseApprovalCount ?? 0)) > 0)
                        <span class="badge bg-primary text-white ms-1">{{ ($readyToReleaseCount ?? 0) + ($pendingReleaseApprovalCount ?? 0) }}</span>
                    @endif
                </a>
            @endif
        </div>
    </div>

    <!-- 4-Step Process Banner -->
    <div class="gov-card p-3 mb-4 bg-light border-primary-subtle border">
        <div class="row g-2 text-center text-md-start align-items-center">
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-circle bg-warning text-dark p-2" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; font-weight: bold;">1</span>
                    <div style="line-height: 1.2;">
                        <strong class="d-block text-dark" style="font-size: 0.82rem;">Institute User</strong>
                        <small class="text-muted" style="font-size: 0.72rem;">Submit Imprest Request</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-circle bg-info text-white p-2" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; font-weight: bold;">2</span>
                    <div style="line-height: 1.2;">
                        <strong class="d-block text-dark" style="font-size: 0.82rem;">Institute Admin</strong>
                        <small class="text-muted" style="font-size: 0.72rem;">Certify &amp; Forward to Treasury</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-circle bg-primary text-white p-2" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; font-weight: bold;">3</span>
                    <div style="line-height: 1.2;">
                        <strong class="d-block text-dark" style="font-size: 0.82rem;">Treasury User</strong>
                        <small class="text-muted" style="font-size: 0.72rem;">Check Availability &amp; Verify</small>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-circle bg-success text-white p-2" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; font-weight: bold;">4</span>
                    <div style="line-height: 1.2;">
                        <strong class="d-block text-dark" style="font-size: 0.82rem;">Treasury Admin</strong>
                        <small class="text-muted" style="font-size: 0.72rem;">Issue Imprest &amp; Settlement</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- Stage 1 Metric -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">PENDING CERTIFICATION</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $pendingCertificationCount }}</h3>
                    </div>
                    <div class="rounded-circle bg-warning-subtle text-warning p-3">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Stage 1: Awaiting Institute Admin
                </div>
            </div>
        </div>

        <!-- Stage 2 Metric -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">AT TREASURY CHECK</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $atTreasuryCheckCount }}</h3>
                    </div>
                    <div class="rounded-circle bg-info-subtle text-info p-3">
                        <i class="bi bi-calculator fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Stage 2: Pending Availability Audit
                </div>
            </div>
        </div>

        <!-- Stage 3 Metric -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">READY FOR ISSUANCE</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ $readyForIssueCount }}</h3>
                    </div>
                    <div class="rounded-circle bg-primary-subtle text-primary p-3">
                        <i class="bi bi-shield-check fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Stage 3: Verified for Admin Issue
                </div>
            </div>
        </div>

        <!-- Stage 4 Metric -->
        <div class="col-sm-6 col-xl-3">
            <div class="gov-card p-3 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted fw-semibold" style="font-size: 0.75rem;">TOTAL ISSUED IMPRESTS</div>
                        <h4 class="fw-bold text-success mb-0 mt-1">LKR {{ number_format($totalIssuedAmount, 2) }}</h4>
                    </div>
                    <div class="rounded-circle bg-success-subtle text-success p-3">
                        <i class="bi bi-check2-all fs-4"></i>
                    </div>
                </div>
                <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    Stage 4: {{ $issuedCount }} Imprests Disbursed
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="gov-card p-3 mb-4">
        <form method="GET" action="{{ route('imprests.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6 col-xl-{{ $isTreasury ? '2' : '3' }}">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">SEARCH</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="Ref, Purpose, Institution..." 
                           value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-6 col-xl-2">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">WORKFLOW STATUS</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>1. Pending Institute Certification</option>
                    <option value="certified" {{ request('status') === 'certified' ? 'selected' : '' }}>2. Certified (At Treasury)</option>
                    <option value="verified" {{ request('status') === 'verified' ? 'selected' : '' }}>3. Verified (Pending Admin Approval)</option>
                    <option value="ready_to_release" {{ request('status') === 'ready_to_release' ? 'selected' : '' }}>4. Approved (Ready to Release)</option>
                    <option value="pending_release_approval" {{ request('status') === 'pending_release_approval' ? 'selected' : '' }}>5. Pending Release Approval</option>
                    <option value="released" {{ request('status') === 'released' ? 'selected' : '' }}>6. Released (Pending Institute Receipt)</option>
                    <option value="issued" {{ request('status') === 'issued' ? 'selected' : '' }}>7. Received by Institute</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            @if($isTreasury)
                <div class="col-md-6 col-xl-2">
                    <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">INSTITUTION</label>
                    <select name="institution_id" class="form-select form-select-sm">
                        <option value="">All Institutions</option>
                        @foreach($institutions as $inst)
                            <option value="{{ $inst->id }}" {{ request('institution_id') == $inst->id ? 'selected' : '' }}>
                                {{ ($inst->head_no ?? $inst->vote_code) ? ($inst->head_no ?? $inst->vote_code) . ' - ' : '' }}{{ $inst->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="col-md-6 col-xl-{{ $isTreasury ? '2' : '3' }}">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">IMPREST CATEGORY (SUB-PROJECT)</label>
                <select name="sub_project_id" class="form-select form-select-sm">
                    <option value="">-- Select Sub-Project --</option>
                    @foreach($subProjects as $sp)
                        <option value="{{ $sp->id }}" {{ request('sub_project_id') == $sp->id ? 'selected' : '' }}>
                            {{ is_numeric($sp->code) ? sprintf('%03d', (int)$sp->code) : $sp->code }} - {{ $sp->name }}
                        </option>
                    @endforeach
                    <option value="line_ministry" {{ request('sub_project_id') === 'line_ministry' ? 'selected' : '' }}>
                        Line Ministry
                    </option>
                </select>
            </div>

            <div class="col-6 col-md-4 col-xl-1" style="min-width: 130px;">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">FROM DATE</label>
                <input type="date"
                       name="from_date"
                       class="form-control form-control-sm"
                       value="{{ request('from_date') }}"
                       title="Imprest Requested From Date">
            </div>

            <div class="col-6 col-md-4 col-xl-1" style="min-width: 130px;">
                <label class="form-label fw-semibold text-muted" style="font-size: 0.72rem;">TO DATE</label>
                <input type="date"
                       name="to_date"
                       class="form-control form-control-sm"
                       value="{{ request('to_date') }}"
                       title="Imprest Requested To Date">
            </div>

            <div class="col-12 col-md-4 col-xl d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <a href="{{ route('imprests.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Requests Table -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width: 140px;">Reference No</th>
                        <th>Institution &amp; Purpose</th>
                        <th>Imprest Category / Sub-Project</th>
                        <th>Month &amp; Date</th>
                        <th class="text-end">Requested Amount</th>
                        <th class="text-center">Workflow Stage</th>
                        <th class="text-end" style="min-width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr>
                            <!-- Reference No -->
                            <td>
                                <a href="{{ route('imprests.show', $req) }}" class="fw-bold font-monospace text-decoration-none text-primary" style="font-size: 0.82rem;">
                                    {{ $req->reference_no }}
                                </a>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    {{ $req->created_at ? $req->created_at->format('d M Y') : '' }}
                                </div>
                            </td>

                            <!-- Institution & Purpose -->
                            <td>
                                <div class="fw-semibold text-dark" style="font-size: 0.85rem;">
                                    <span class="badge bg-light text-dark border me-1">{{ $req->institution->head_no ?? $req->institution->vote_code }}</span>
                                    {{ $req->institution->name }}
                                </div>
                                <div class="text-muted text-truncate" style="max-width: 280px; font-size: 0.78rem;" title="{{ $req->description }}">
                                    {{ $req->description ?: 'Operational & field expenses imprest' }}
                                </div>
                            </td>

                            <!-- Imprest Category / Sub-Project -->
                            <td>
                                @php
                                    $recurrentItemLabels = collect();
                                    if ($req->request_type === 'recurrent' && $req->items->isNotEmpty()) {
                                        $recurrentItemLabels = $req->items->map(function ($it) {
                                            $raw = trim((string) ($it->item_name ?: ($it->setting?->name ?? '')));
                                            if ($raw === '') {
                                                return null;
                                            }
                                            if (preg_match('/^PE\b/i', $raw) || stripos($raw, 'personal emolument') !== false) {
                                                return 'PE';
                                            }
                                            if (preg_match('/^ORE\b/i', $raw) || stripos($raw, 'other recurrent') !== false) {
                                                return 'ORE';
                                            }
                                            if (stripos($raw, 'maint') !== false) {
                                                return 'Maint';
                                            }
                                            return \Illuminate\Support\Str::limit($raw, 22);
                                        })->filter()->unique()->values();
                                    }

                                    $itemSubProjects = $req->items
                                        ->map(fn($it) => $it->subProject ?? $it->setting?->subProject)
                                        ->filter()
                                        ->unique('id');
                                @endphp
                                @if($req->request_type)
                                    <span class="badge {{ $req->request_type_badge_class }} px-2 py-1" style="font-size: 0.74rem;">
                                        {{ $req->request_type_label }}
                                    </span>
                                    @if($req->request_type === 'recurrent' && $recurrentItemLabels->isNotEmpty())
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"
                                                  style="font-size: 0.68rem;"
                                                  title="{{ $req->items->pluck('item_name')->filter()->implode(', ') }}">
                                                {{ $recurrentItemLabels->implode(' / ') }}
                                            </span>
                                        </div>
                                    @elseif($itemSubProjects->isNotEmpty())
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            @foreach($itemSubProjects as $isp)
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">
                                                    {{ is_numeric($isp->code) ? sprintf('%03d', (int)$isp->code) : $isp->code }} - {{ \Illuminate\Support\Str::limit($isp->name, 22) }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @elseif($req->items->isNotEmpty())
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            {{ $req->items->count() }} {{ \Illuminate\Support\Str::plural('item', $req->items->count()) }}
                                        </div>
                                    @endif
                                @elseif($req->vote)
                                    @if($req->vote->subProject)
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.72rem;">
                                            {{ is_numeric($req->vote->subProject->code) ? sprintf('%03d', (int)$req->vote->subProject->code) : $req->vote->subProject->code }} - {{ \Illuminate\Support\Str::limit($req->vote->subProject->name, 22) }}
                                        </span>
                                    @endif
                                    <div class="mt-1">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.72rem;">
                                            Vote {{ $req->vote->number }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>

                            <!-- Month & Submitted Date -->
                            <td>
                                <span class="badge bg-light text-dark border fw-medium" style="font-size: 0.75rem;">
                                    {{ $req->month_name }}
                                </span>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    FY {{ $req->financialYear->year }}
                                </div>
                            </td>

                            <!-- Requested Amount -->
                            <td class="text-end">
                                <div class="fw-bold text-dark font-monospace" style="font-size: 0.88rem;">
                                    LKR {{ number_format($req->requested_amount, 2) }}
                                </div>
                                @if($req->isIssued())
                                    <div class="text-success font-monospace" style="font-size: 0.75rem;">
                                        <i class="bi bi-check-circle me-1"></i>Issued: {{ number_format($req->total_released_amount ?: $req->effective_approved_amount, 2) }}
                                    </div>
                                @elseif($req->approved_amount !== null)
                                    <div class="text-success font-monospace" style="font-size: 0.72rem;">
                                        Approved: {{ number_format($req->approved_amount, 2) }}
                                    </div>
                                @elseif($req->recommended_amount)
                                    <div class="text-primary font-monospace" style="font-size: 0.72rem;">
                                        Rec: {{ number_format($req->recommended_amount, 2) }}
                                    </div>
                                @endif
                            </td>

                            <!-- Workflow Stage Badge -->
                            <td class="text-center">
                                <span class="badge {{ $req->status_badge_class }} px-2 py-1" style="font-size: 0.75rem;">
                                    @if($req->isSubmitted())
                                        <i class="bi bi-hourglass-split me-1"></i>Stage 1: Pending Certification
                                    @elseif($req->isCertified())
                                        <i class="bi bi-forward-fill me-1"></i>Stage 2: At Treasury
                                    @elseif($req->isVerified())
                                        <i class="bi bi-check-circle me-1"></i>Stage 3: Verified
                                    @elseif($req->isReadyToRelease())
                                        <i class="bi bi-list-check me-1"></i>Stage 4: Ready to Release
                                    @elseif($req->isPendingReleaseApproval())
                                        <i class="bi bi-credit-card-2-front me-1"></i>Stage 5: Pending Release Approval
                                    @elseif($req->isReleasedPendingReceipt())
                                        <i class="bi bi-receipt-cutoff me-1"></i>Stage 6: Pending Institute Receipt
                                    @elseif($req->isIssued())
                                        <i class="bi bi-cash-coin me-1"></i>Received by Institute
                                    @elseif($req->isRejected())
                                        <i class="bi bi-x-circle me-1"></i>Rejected
                                    @else
                                        {{ $req->status_label }}
                                    @endif
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('imprests.show', $req) }}" 
                                       class="btn btn-outline-primary" 
                                       title="View Full Workflow & Details">
                                        <i class="bi bi-eye"></i> Details
                                    </a>

                                    @if($req->isCertifiedOrBeyond() && !$user->isTreasuryAdmin())
                                        <a href="{{ route('imprests.print', $req) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-dark"
                                           title="Print / Save Certified Imprest Request as PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>
                                    @endif

                                    @if($req->isSubmitted() && $user->canCertifyImprest() && (int) $user->institution_id === (int) $req->institution_id)
                                        <a href="{{ route('imprests.show', $req) }}#certify-section" 
                                           class="btn btn-sm btn-outline-info" 
                                           title="Certify & Forward to Treasury">
                                            <i class="bi bi-pencil-check"></i> Certify
                                        </a>
                                    @elseif($req->isCertified() && $user->canVerifyImprest())
                                        <a href="{{ route('imprests.show', $req) }}#verify-section" 
                                           class="btn btn-sm btn-outline-warning" 
                                           title="Check Availability & Verify">
                                            <i class="bi bi-calculator"></i> Check
                                        </a>
                                    @elseif($req->isVerified() && $user->isTreasuryAdmin())
                                        <a href="{{ route('imprests.show', $req) }}#approve-release-section" 
                                           class="btn btn-sm btn-outline-success" 
                                           title="Approve & Add to Ready to Release List">
                                            <i class="bi bi-check2-square"></i> Approve
                                        </a>
                                    @elseif($req->isReadyToRelease() && $user->canVerifyImprest())
                                        <a href="{{ route('imprests.ready-to-release', ['tab' => 'ready']) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="Enter Cheque Details & Submit for Release Approval">
                                            <i class="bi bi-send-check"></i> Release
                                        </a>
                                    @elseif($req->isPendingReleaseApproval() && $user->isTreasuryAdmin())
                                        <a href="{{ route('imprests.show', $req) }}#final-release-section" 
                                           class="btn btn-sm btn-success text-white" 
                                           title="Approve Final Release">
                                            <i class="bi bi-patch-check"></i> Approve Release
                                        </a>
                                    @elseif($req->isReleasedPendingReceipt() && $user->canRequestImprest() && (int) $user->institution_id === (int) $req->institution_id)
                                        <a href="{{ route('imprests.show', $req) }}#acknowledge-receipt-section" 
                                           class="btn btn-sm btn-success text-white" 
                                           title="Enter Receipt Number & Received Date">
                                            <i class="bi bi-receipt"></i> Receive
                                        </a>
                                    @elseif($req->isIssued())
                                        <a href="{{ route('imprests.voucher', $req) }}" 
                                           target="_blank"
                                           class="btn btn-sm btn-outline-secondary" 
                                           title="Print Official Treasury Voucher">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-cash-stack fs-1 d-block mb-2 text-secondary"></i>
                                <div>No imprest requests found matching the criteria.</div>
                                @if($user->canRequestImprest())
                                    <a href="{{ route('imprests.create') }}" class="btn btn-primary btn-sm mt-3">
                                        <i class="bi bi-plus-circle me-1"></i> Create First Imprest Request
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3 pt-3 border-top">
            @if($requests->hasPages())
                {{ $requests->links() }}
            @else
                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.82rem;">
                    <span>Showing <strong class="text-dark">{{ $requests->total() }}</strong> of <strong class="text-dark">{{ $requests->total() }}</strong> imprest records</span>
                    <span class="badge bg-light text-muted border">Page 1 of 1</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
