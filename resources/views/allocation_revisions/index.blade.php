@extends('layouts.app')

@section('title', 'Allocation Revisions')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-pencil-square text-secondary me-2"></i>Allocation Revisions Ledger
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Official budget revisions, adjustments, and financial amendments record
            </span>
        </div>
        <a href="{{ route('allocation-revisions.create') }}" class="btn btn-secondary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Allocation Revision
        </a>
    </div>

    <!-- Data Table -->
    <div class="gov-card p-3">
        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Parent Allocation Reference</th>
                        <th>Revised Date</th>
                        <th>Adjustment Reason</th>
                        <th>Description</th>
                        <th class="text-end">Revised Amount (LKR)</th>
                        <th>Audited By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($revisions as $rev)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <strong class="text-primary">{{ $rev->budgetAllocation->reference_no ?? 'BA/Ref' }}</strong>
                            </td>
                            <td>{{ \Carbon\Carbon::parse($rev->revised_at)->format('d M Y') }}</td>
                            <td>{{ $rev->reason ?? 'Official Revision' }}</td>
                            <td>
                                <small class="text-muted">{{ $rev->description ?? '-' }}</small>
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($rev->revised_amount, 2) }}
                            </td>
                            <td>
                                <small class="text-muted">{{ $rev->createdBy->name ?? 'System' }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No revisions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3 pt-3 border-top">
            {{ $revisions->links() }}
        </div>
    </div>
</div>
@endsection

