@extends('layouts.app')

@section('title', 'Allocation Distribution Details - ' . $allocationDistribution->reference_no)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('allocation-distributions.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h4 class="fw-bold text-dark mb-0">Distribution Warrant: {{ $allocationDistribution->reference_no }}</h4>
                <span class="badge {{ $allocationDistribution->status === 'approved' ? 'bg-success' : 'bg-warning text-dark' }}">
                    {{ ucfirst(str_replace('_', ' ', $allocationDistribution->status)) }}
                </span>
            </div>
            <span class="text-muted" style="font-size: 0.85rem;">
                Issued to: <strong>{{ $allocationDistribution->institution->name ?? 'N/A' }}</strong>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('allocation-distributions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list me-1"></i> Back to Distributions
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Details Column -->
        <div class="col-lg-8">
            <div class="gov-card p-4 mb-4">
                <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">
                    <i class="bi bi-info-circle me-1 text-primary"></i> Warrant Particulars
                </h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Institution</label>
                        <div class="fw-bold text-dark">{{ $allocationDistribution->institution->name ?? 'N/A' }}</div>
                        <small class="text-muted">Head: {{ $allocationDistribution->institution->head_no ?? 'N/A' }}</small>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Financial Year</label>
                        <div class="fw-bold text-dark">{{ $allocationDistribution->financialYear->year ?? 'N/A' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Budget Vote</label>
                        <div class="fw-bold text-dark">{{ $allocationDistribution->vote->number ?? 'N/A' }} - {{ $allocationDistribution->vote->name ?? '' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Financial Head</label>
                        <div class="fw-bold text-dark">{{ $allocationDistribution->financialHead->code ?? 'N/A' }} - {{ $allocationDistribution->financialHead->name ?? '' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Allocated Amount</label>
                        <div class="fs-5 fw-bold text-success font-monospace">LKR {{ number_format($allocationDistribution->amount, 2) }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Distribution Date</label>
                        <div class="fw-bold text-dark">{{ $allocationDistribution->distributed_at ?? 'N/A' }}</div>
                    </div>
                    @if($allocationDistribution->description)
                    <div class="col-12">
                        <label class="text-muted small">Description / Purpose</label>
                        <div class="text-dark bg-light p-2 rounded">{{ $allocationDistribution->description }}</div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Meta Column -->
        <div class="col-lg-4">
            <div class="gov-card p-4">
                <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">
                    <i class="bi bi-shield-check me-1 text-success"></i> Authorization Audit
                </h6>
                <div class="mb-3">
                    <label class="text-muted small">Created By</label>
                    <div class="fw-semibold text-dark">{{ $allocationDistribution->createdBy->name ?? 'Central Treasury' }}</div>
                </div>
                @if($allocationDistribution->approvedBy)
                <div class="mb-3">
                    <label class="text-muted small">Approved By</label>
                    <div class="fw-semibold text-dark">{{ $allocationDistribution->approvedBy->name }}</div>
                    <small class="text-muted">{{ $allocationDistribution->approved_at }}</small>
                </div>
                @endif
                <div class="border-top pt-3">
                    <label class="text-muted small">Reference Number</label>
                    <div class="font-monospace fw-bold text-primary">{{ $allocationDistribution->reference_no }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
