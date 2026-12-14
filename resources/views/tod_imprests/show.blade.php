@extends('layouts.app')

@section('title', 'Received Imprest from TOD - ' . $receipt->reference_no)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Breadcrumb & Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1" style="font-size: 0.8rem;">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tod-imprests.index') }}" class="text-decoration-none">Received Imprest from TOD</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $receipt->reference_no }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-bank2 text-primary me-2"></i>{{ $receipt->reference_no }}
                </h4>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 font-monospace" style="font-size: 0.8rem;">
                    Received from TOD
                </span>
            </div>
            <div class="text-muted mt-1" style="font-size: 0.85rem;">
                Receipt Number: <strong class="font-monospace">{{ $receipt->receipt_number ?: '-' }}</strong>
                &bull; Received Date: <strong>{{ $receipt->received_at ? $receipt->received_at->format('d F Y') : '-' }}</strong>
                @if($receipt->financialYear)
                    &bull; <strong>FY {{ $receipt->financialYear->year }}</strong>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('tod-imprests.receipts.voucher', $receipt) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Print Receipt Voucher
            </a>
            @if(!Auth::user()->isRestrictedToInstitution() && Auth::user()->isCentralTreasury())
                <a href="{{ route('tod-imprests.edit', $receipt) }}" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>
            @endif
            <a href="{{ route('tod-imprests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to List
            </a>
        </div>
    </div>

    <!-- Summary Highlight Card -->
    <div class="gov-card p-4 mb-4 border-start border-4 border-success">
        <div class="row g-3 align-items-center">
            <div class="col-md-4 border-end">
                <span class="text-muted fw-semibold d-block" style="font-size: 0.72rem;">TOTAL RECEIVED AMOUNT FROM TOD</span>
                <h3 class="fw-bold text-success mb-0 font-monospace">LKR {{ number_format($receipt->received_amount, 2) }}</h3>
                <small class="text-muted" style="font-size: 0.72rem;">Credited on {{ $receipt->received_at ? $receipt->received_at->format('d M Y') : '-' }}</small>
            </div>

            <div class="col-md-4 border-end">
                <span class="text-muted fw-semibold d-block" style="font-size: 0.72rem;">REFERENCE &amp; RECEIPT NUMBER</span>
                <div class="fw-bold font-monospace text-primary mt-1">{{ $receipt->reference_no }}</div>
                <small class="text-muted font-monospace" style="font-size: 0.78rem;">Receipt No: {{ $receipt->receipt_number ?: '-' }}</small>
            </div>

            <div class="col-md-4">
                <span class="text-muted fw-semibold d-block mb-1" style="font-size: 0.72rem;">IMPREST TYPES INCLUDED</span>
                @php $typeCount = $receipt->items->isNotEmpty() ? $receipt->items->count() : 1; @endphp
                <div class="fw-bold text-dark fs-5">{{ $typeCount }} {{ \Illuminate\Support\Str::plural('Imprest Type', $typeCount) }}</div>
                <small class="text-muted" style="font-size: 0.74rem;">Breakdown listed below</small>
            </div>
        </div>
    </div>

    <!-- Imprest Breakdown by Type -->
    <div class="gov-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-layers-fill fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-dark mb-0">Imprest Types &amp; Amounts Breakdown</h6>
                    <small class="text-muted">Itemized imprest components received under {{ $receipt->reference_no }}</small>
                </div>
            </div>
            <span class="badge bg-light text-dark border font-monospace">
                {{ $typeCount }} {{ \Illuminate\Support\Str::plural('Line', $typeCount) }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table gov-table mb-0 align-middle" style="font-size: 0.86rem;">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Type of Imprest</th>
                        <th>Sub-Type</th>
                        <th class="text-end" style="width: 220px;">Received Amount (LKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @if($receipt->items->isNotEmpty())
                        @foreach($receipt->items as $idx => $item)
                            <tr>
                                <td class="text-muted fw-semibold">{{ $idx + 1 }}</td>
                                <td>
                                    @if($item->imprestType)
                                        <span class="badge {{ $item->imprestType->category_badge_class }} px-2 py-1">
                                            {{ $item->imprestType->name }} ({{ $item->imprestType->code }})
                                        </span>
                                    @else
                                        <span class="text-muted">Unclassified</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->imprestSubType)
                                        <span class="badge bg-light text-dark border px-2 py-1 font-monospace">
                                            <i class="bi bi-tag me-1"></i>{{ $item->imprestSubType->name }} ({{ $item->imprestSubType->code }})
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace fw-bold text-dark">
                                    LKR {{ number_format($item->amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td class="text-muted fw-semibold">1</td>
                            <td>
                                @if($receipt->imprestType)
                                    <span class="badge {{ $receipt->imprestType->category_badge_class }} px-2 py-1">
                                        {{ $receipt->imprestType->name }} ({{ $receipt->imprestType->code }})
                                    </span>
                                @else
                                    <span class="text-muted">Unclassified</span>
                                @endif
                            </td>
                            <td>
                                @if($receipt->imprestSubType)
                                    <span class="badge bg-light text-dark border px-2 py-1 font-monospace">
                                        <i class="bi bi-tag me-1"></i>{{ $receipt->imprestSubType->name }} ({{ $receipt->imprestSubType->code }})
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-dark">
                                LKR {{ number_format($receipt->received_amount, 2) }}
                            </td>
                        </tr>
                    @endif
                </tbody>
                <tfoot class="table-light border-top">
                    <tr>
                        <td colspan="3" class="text-end fw-bold text-dark text-uppercase">Total Received Imprest:</td>
                        <td class="text-end font-monospace fw-bold text-success fs-5">
                            LKR {{ number_format($receipt->received_amount, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Metadata Card -->
    <div class="gov-card p-4">
        <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-receipt fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-0">Remittance Metadata</h6>
                <small class="text-muted">Official National General Treasury (TOD) remittance record</small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-borderless mb-0" style="font-size: 0.88rem;">
                <tbody>
                    <tr>
                        <td class="text-muted fw-semibold" style="width: 210px;">Reference Number:</td>
                        <td class="font-monospace fw-bold text-primary">{{ $receipt->reference_no }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Receipt Number:</td>
                        <td class="font-monospace fw-bold text-dark">{{ $receipt->receipt_number ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Received Date:</td>
                        <td class="fw-semibold text-dark">{{ $receipt->received_at ? $receipt->received_at->format('d F Y') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Financial Year:</td>
                        <td class="text-dark">{{ $receipt->financialYear ? 'FY ' . $receipt->financialYear->year : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Remitting Authority:</td>
                        <td class="fw-semibold text-dark">Department of Treasury Operations (TOD) &bull; General Treasury, Colombo</td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-semibold">Recorded By:</td>
                        <td class="text-muted">
                            {{ $receipt->receivedBy->name ?? 'Treasury Officer' }}
                            &bull; {{ $receipt->created_at ? $receipt->created_at->format('d M Y, h:i A') : '' }}
                        </td>
                    </tr>
                    @if($receipt->remarks)
                        <tr>
                            <td class="text-muted fw-semibold">Remarks / Notes:</td>
                            <td class="text-dark bg-light p-2 rounded">{{ $receipt->remarks }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
