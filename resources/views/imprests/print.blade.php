<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certified Imprest Request - {{ $imprest->reference_no }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8fafc;
            color: #1e293b;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .print-sheet {
            max-width: 860px;
            margin: 1.5rem auto 2.5rem;
            background: #ffffff;
            border: 2px solid #0e2942;
            padding: 2.25rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .sheet-header {
            border-bottom: 2px double #0e2942;
            padding-bottom: 1.15rem;
            margin-bottom: 1.35rem;
        }

        .emblem-badge {
            width: 56px;
            height: 56px;
            border: 2px solid #c69214;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #c69214;
            font-size: 1.6rem;
            margin: 0 auto 0.5rem;
        }

        .table-official th {
            background-color: #f1f5f9;
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-color: #cbd5e1;
            color: #334155;
        }

        .table-official td {
            font-size: 0.84rem;
            border-color: #e2e8f0;
            vertical-align: middle;
        }

        .sign-box {
            border: 1px dashed #94a3b8;
            padding: 0.9rem 1rem;
            min-height: 128px;
            border-radius: 6px;
            background: #f8fafc;
        }

        .signature-line {
            border-top: 1px solid #64748b;
            margin-top: 1.5rem;
            padding-top: 0.35rem;
        }

        @page {
            size: A4;
            margin: 12mm;
        }

        @media print {
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-sheet {
                margin: 0 !important;
                border: 2px solid #000000 !important;
                box-shadow: none !important;
                padding: 1.25rem !important;
                max-width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
@php
    $instHeadNo = $imprest->institution->head_no ?? $imprest->institution->vote_code;
@endphp

<div class="container">
    <!-- Action Toolbar (Hidden when printing / saving PDF) -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 no-print" style="max-width: 860px; margin-left: auto; margin-right: auto;">
        <a href="{{ route('imprests.show', $imprest) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Imprest Details
        </a>
        <div class="d-flex align-items-center gap-2">
            <small class="text-muted d-none d-md-inline">Choose <strong>Save as PDF</strong> in the print dialog to export PDF</small>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-primary fw-semibold">
                <i class="bi bi-printer me-1"></i> Print / Save as PDF
            </button>
        </div>
    </div>

    <div class="print-sheet">
        <!-- Official Header -->
        <div class="sheet-header text-center">
            {{-- <div class="emblem-badge">
                <i class="bi bi-bank2"></i>
            </div> --}}
            <h5 class="fw-bold text-uppercase mb-1" style="color: #0e2942; letter-spacing: 1px;">
                Northern Provincial Council
            </h5>
            <h6 class="fw-bold text-muted mb-1" style="font-size: 0.9rem;">
                {{ $imprest->institution->name }}@if($instHeadNo) &bull; Financial Head {{ $instHeadNo }}@endif
            </h6>
            <div class="badge bg-dark text-white text-uppercase px-3 py-1 font-monospace mt-1" style="font-size: 0.74rem;">
                Certified Institution Imprest Request &bull; Form NPC-IMP-REQ
            </div>
        </div>

        <!-- Reference & Period Meta Bar -->
        <div class="row g-2 mb-3 pb-2 border-bottom" style="font-size: 0.82rem;">
            <div class="col-6 col-md-3">
                <span class="text-muted d-block" style="font-size: 0.72rem;">REQUISITION REF:</span>
                <strong class="font-monospace text-primary">{{ $imprest->reference_no }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block" style="font-size: 0.72rem;">REQUEST TYPE:</span>
                <strong class="text-dark">{{ $imprest->request_type_label }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block" style="font-size: 0.72rem;">IMPREST PERIOD:</span>
                <strong class="text-dark">{{ $imprest->month_name }} &bull; FY {{ $imprest->financialYear->year }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block" style="font-size: 0.72rem;">WORKFLOW STATUS:</span>
                <strong class="text-success">{{ $imprest->status_label }}</strong>
            </div>
        </div>

        <!-- Institution & Settlement Bank Particulars -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100" style="font-size: 0.82rem;">
                    <strong class="text-dark d-block mb-1 text-uppercase" style="font-size: 0.72rem;">Requesting Institution</strong>
                    <div class="fw-bold text-dark fs-6">{{ $imprest->institution->name }}</div>
                    @if($instHeadNo)
                        <div class="text-muted">Financial Head: <span class="font-monospace fw-semibold text-dark">Head {{ $instHeadNo }}</span></div>
                    @endif
                    <div class="text-muted">{{ $imprest->institution->address ?: 'Northern Province, Sri Lanka' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100" style="font-size: 0.82rem;">
                    <strong class="text-dark d-block mb-1 text-uppercase" style="font-size: 0.72rem;">Settlement Bank Account</strong>
                    <div class="fw-bold text-dark">{{ $imprest->institution->bank_name ?: 'Bank of Ceylon' }}</div>
                    <div class="text-muted">Account Title: <strong>{{ $imprest->institution->bank_account_name ?: $imprest->institution->name }}</strong></div>
                    <div class="text-primary font-monospace fw-bold">A/C: {{ $imprest->institution->account_number ?: 'Pending Bank Details' }}</div>
                </div>
            </div>
        </div>

        <!-- Requested Imprest Items Table -->
        <div class="mb-2 d-flex justify-content-between align-items-center">
            <strong class="text-uppercase text-dark" style="font-size: 0.78rem; letter-spacing: 0.5px;">
                Requested Imprest Breakdown ({{ $imprest->request_type_label }})
            </strong>
            @if($imprest->items->isNotEmpty())
                <span class="text-muted small font-monospace">{{ $imprest->items->count() }} {{ \Illuminate\Support\Str::plural('Item', $imprest->items->count()) }}</span>
            @endif
        </div>

        @if($imprest->items->isNotEmpty())
            <table class="table table-bordered table-official mb-3">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 40px;">#</th>
                        <th>Imprest Item</th>
                        <th class="text-end" style="width: 170px;">Allocation Balance (LKR)</th>
                        <th class="text-end" style="width: 170px;">Requested Amount (LKR)</th>
                        <th style="width: 190px;">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($imprest->items as $idx => $item)
                        <tr>
                            <td class="text-center text-muted fw-semibold">{{ $idx + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $item->item_name }}</td>
                            <td class="text-end font-monospace text-primary">
                                LKR {{ number_format($item->available_balance, 2) }}
                            </td>
                            <td class="text-end font-monospace fw-bold text-dark">
                                LKR {{ number_format($item->requested_amount, 2) }}
                            </td>
                            <td class="text-muted small">{{ $item->remarks ?: '-' }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-light">
                        <td colspan="3" class="fw-bold text-end text-dark">TOTAL REQUESTED IMPREST AMOUNT:</td>
                        <td class="text-end fw-bold font-monospace fs-6 text-success">
                            LKR {{ number_format($imprest->requested_amount, 2) }}
                        </td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        @else
            <table class="table table-bordered table-official mb-3">
                <thead>
                    <tr>
                        <th>Budget Vote</th>
                        <th>Financial Head</th>
                        <th>Period</th>
                        <th class="text-end" style="width: 185px;">Requested Amount (LKR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            @if($imprest->vote)
                                <strong class="font-monospace">Vote {{ $imprest->vote->number }}</strong>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $imprest->vote->description }}</div>
                            @else
                                <strong>{{ $imprest->request_type_label }}</strong>
                            @endif
                        </td>
                        <td>
                            @if($instHeadNo)
                                <strong class="font-monospace">Head {{ $instHeadNo }}</strong>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $imprest->institution->name }}</div>
                            @else
                                <span class="text-muted">{{ $imprest->institution->name }}</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $imprest->month_name }}</strong>
                            <div class="text-muted" style="font-size: 0.75rem;">FY {{ $imprest->financialYear->year }}</div>
                        </td>
                        <td class="text-end fw-bold font-monospace fs-6 text-success">
                            LKR {{ number_format($imprest->requested_amount, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        @endif

        <!-- Purpose & Certification Remarks -->
        <div class="mb-3 p-3 bg-light rounded border" style="font-size: 0.8rem;">
            <div>
                <strong>Purpose &amp; Justification:</strong>
                {{ $imprest->description ?: 'Operational & institutional imprest expenditure.' }}
            </div>
            @if($imprest->certifier_remarks)
                <div class="mt-2 pt-2 border-top">
                    <strong>Administrative Certification Remarks:</strong>
                    <span class="fst-italic text-dark">"{{ $imprest->certifier_remarks }}"</span>
                </div>
            @endif
        </div>

        <!-- Certification Statement -->
        <div class="mb-3 px-3 py-2 border-start border-4 border-primary bg-light" style="font-size: 0.76rem; color: #334155;">
            <strong>Institutional Certification:</strong>
            It is hereby certified that the requested imprest amounts listed above are accurate, within approved allocations for
            Financial Year {{ $imprest->financialYear->year }}, and required for authorized official expenditure of
            <strong>{{ $imprest->institution->name }}</strong>.
        </div>

        <!-- Sign-Off Blocks (Stage 1 Requisition & Stage 2 Certification) -->
        <div class="row g-3 mt-2" style="font-size: 0.78rem;">
            <div class="col-6">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark text-uppercase" style="font-size: 0.72rem;">1. Prepared &amp; Requested By</strong>
                        <div class="fw-bold text-primary mt-1">{{ $imprest->createdBy->name ?? 'Institution User' }}</div>
                        <div class="text-muted" style="font-size: 0.73rem;">{{ $imprest->createdBy->designation ?? 'Institution User' }}</div>
                    </div>
                    <div class="signature-line text-muted d-flex justify-content-between" style="font-size: 0.72rem;">
                        <span>Signature</span>
                        <span>Date: {{ $imprest->submitted_at ? \Carbon\Carbon::parse($imprest->submitted_at)->format('d/m/Y') : ($imprest->created_at ? $imprest->created_at->format('d/m/Y') : '-') }}</span>
                    </div>
                </div>
            </div>

            <div class="col-6">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark text-uppercase" style="font-size: 0.72rem;">2. Certified &amp; Forwarded By</strong>
                        <div class="fw-bold text-success mt-1">{{ $imprest->certifiedBy->name ?? 'Institution Admin' }}</div>
                        <div class="text-muted" style="font-size: 0.73rem;">{{ $imprest->certifiedBy->designation ?? 'Institution Admin / Head of Institution' }}</div>
                    </div>
                    <div class="signature-line text-muted d-flex justify-content-between" style="font-size: 0.72rem;">
                        <span>Signature &amp; Official Stamp</span>
                        <span>Date: {{ $imprest->certified_at ? $imprest->certified_at->format('d/m/Y') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-2 border-top text-center text-muted" style="font-size: 0.68rem;">
            Generated electronically via Northern Provincial Council Treasury Management Information System (NPC-TMIS) on {{ now()->format('d M Y, h:i A') }}.
            Certified institutional imprest requisition for submission to the Northern Provincial Treasury.
        </div>
    </div>
</div>

</body>
</html>
