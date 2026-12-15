<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Treasury Imprest Voucher - {{ $imprest->reference_no }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8fafc;
            color: #1e293b;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .voucher-box {
            max-width: 860px;
            margin: 2rem auto;
            background: #ffffff;
            border: 2px solid #0e2942;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .voucher-header {
            border-bottom: 2px double #0e2942;
            padding-bottom: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .emblem-placeholder {
            width: 60px;
            height: 60px;
            border: 2px solid #c69214;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #c69214;
            font-size: 1.75rem;
            margin: 0 auto 0.5rem;
        }

        .table-voucher th {
            background-color: #f1f5f9;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-color: #cbd5e1;
        }

        .table-voucher td {
            font-size: 0.85rem;
            border-color: #e2e8f0;
        }

        .sign-box {
            border: 1px dashed #94a3b8;
            padding: 0.85rem;
            min-height: 110px;
            border-radius: 6px;
            background: #f8fafc;
        }

        @media print {
            body {
                background: #ffffff !important;
            }
            .voucher-box {
                margin: 0 !important;
                border: 2px solid #000000 !important;
                box-shadow: none !important;
                padding: 1.5rem !important;
                max-width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mt-3 no-print" style="max-width: 860px; margin-left: auto; margin-right: auto;">
        <a href="{{ route('imprests.show', $imprest) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Imprest Details
        </a>
        <button onclick="window.print()" class="btn btn-sm btn-primary">
            <i class="bi bi-printer me-1"></i> Print / Save as PDF
        </button>
    </div>

    <div class="voucher-box">
        <!-- Header -->
        <div class="voucher-header text-center">
            <div class="emblem-placeholder">
                <i class="bi bi-bank2"></i>
            </div>
            <h5 class="fw-bold text-uppercase mb-1" style="color: #0e2942; letter-spacing: 1px;">
                Northern Provincial Council
            </h5>
            <h6 class="fw-bold text-muted mb-1" style="font-size: 0.9rem;">
                Chief Secretariat &bull; Provincial Treasury &amp; Finance Department
            </h6>
            <div class="badge bg-dark text-white text-uppercase px-3 py-1 font-monospace mt-1" style="font-size: 0.75rem;">
                Official Treasury Imprest Payment Order &bull; Form NPC-IMP-01
            </div>
        </div>

        <!-- Voucher Reference & Meta Bar -->
        <div class="row g-2 mb-3 pb-2 border-bottom" style="font-size: 0.82rem;">
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">VOUCHER NO:</span>
                <strong class="font-monospace text-primary fs-6">{{ $latestDistribution->payment_reference ?? 'IMP-PAY/PENDING' }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">REQUISITION REF:</span>
                <strong class="font-monospace text-dark">{{ $imprest->reference_no }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">DATE OF ISSUE:</span>
                <strong class="text-dark">{{ $latestDistribution?->released_at ? $latestDistribution->released_at->format('d F Y') : date('d F Y') }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">PAYMENT METHOD:</span>
                <strong class="text-dark">{{ $latestDistribution->payment_method ?? 'Electronic Fund Transfer (EFT)' }}</strong>
            </div>
        </div>

        <!-- Payee & Bank Account Particulars -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100" style="font-size: 0.82rem;">
                    <strong class="text-dark d-block mb-1 text-uppercase" style="font-size: 0.75rem;">Paying Authority / Institution</strong>
                    <div class="fw-bold text-dark fs-6">{{ $imprest->institution->name }}</div>
                    <div class="text-muted">Financial Head No: <span class="font-monospace fw-semibold">{{ $imprest->institution->head_no ?? $imprest->institution->vote_code }}</span></div>
                    <div class="text-muted">{{ $imprest->institution->address ?: 'Northern Province, Sri Lanka' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100" style="font-size: 0.82rem;">
                    <strong class="text-dark d-block mb-1 text-uppercase" style="font-size: 0.75rem;">Beneficiary Bank Account</strong>
                    <div class="fw-bold text-dark">{{ $latestDistribution->bank_name ?? ($imprest->institution->bank_name ?: "People's Bank") }}</div>
                    <div class="text-muted">Account Title: <strong>{{ $imprest->institution->bank_account_name ?: $imprest->institution->name }}</strong></div>
                    <div class="text-primary font-monospace fs-6 fw-bold">A/C: {{ $latestDistribution->account_number ?? ($imprest->institution->account_number ?: '7040001234') }}</div>
                </div>
            </div>
        </div>

        <!-- Budget Classification Table -->
        <table class="table table-bordered table-voucher mb-3">
            <thead>
                <tr>
                    <th>Budget Vote</th>
                    <th>Financial Head</th>
                    <th>Period</th>
                    <th class="text-end" style="width: 180px;">Disbursed Amount (LKR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        @if($imprest->items->isNotEmpty())
                            <strong>{{ $imprest->request_type_label }}</strong>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $imprest->items->pluck('item_name')->implode(', ') }}</div>
                        @elseif($imprest->vote)
                            <strong class="font-monospace">Vote {{ $imprest->vote->number }}</strong>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $imprest->vote->description }}</div>
                        @else
                            <strong>{{ $imprest->request_type_label }}</strong>
                        @endif
                    </td>
                    <td>
                        @if($imprest->institution->head_no ?? $imprest->institution->vote_code)
                            <strong class="font-monospace">Head {{ $imprest->institution->head_no ?? $imprest->institution->vote_code }}</strong>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $imprest->institution->name }}</div>
                        @else
                            <span class="text-muted">{{ $imprest->institution->name ?? '-' }}</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $imprest->month_name }}</strong>
                        <div class="text-muted" style="font-size: 0.75rem;">FY {{ $imprest->financialYear->year }}</div>
                    </td>
                    <td class="text-end fw-bold font-monospace fs-6">
                        LKR {{ number_format($latestDistribution->released_amount ?? $imprest->requested_amount, 2) }}
                    </td>
                </tr>
                <tr class="bg-light">
                    <td colspan="3" class="fw-bold text-end">TOTAL IMPREST DISBURSEMENT:</td>
                    <td class="text-end fw-bold font-monospace fs-5 text-success">
                        LKR {{ number_format($latestDistribution->released_amount ?? $imprest->requested_amount, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Purpose Note -->
        <div class="mb-4 p-2 bg-light rounded border" style="font-size: 0.8rem;">
            <strong>Purpose &amp; Authority:</strong> {{ $imprest->description ?: 'Operational & maintenance recurrent imprest advance.' }}
            @if($imprest->admin_remarks)
                <div class="mt-1 text-muted fst-italic">"{{ $imprest->admin_remarks }}"</div>
            @endif
        </div>

        <!-- 4-Tier Sign-off Box -->
        <div class="row g-2 mt-4 text-center" style="font-size: 0.75rem;">
            <!-- 1. Institute Requisitioner -->
            <div class="col-3">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark">1. Requisitioned By</strong>
                        <div class="fw-semibold text-primary mt-1">{{ $imprest->createdBy->name ?? 'Institute User' }}</div>
                    </div>
                    <div class="text-muted border-top pt-1 mt-2">
                        {{ $imprest->submitted_at ? \Carbon\Carbon::parse($imprest->submitted_at)->format('d/m/Y') : '-' }}<br>
                        <small>Institute User</small>
                    </div>
                </div>
            </div>

            <!-- 2. Institute Certifier -->
            <div class="col-3">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark">2. Certified By</strong>
                        <div class="fw-semibold text-primary mt-1">{{ $imprest->certifiedBy->name ?? 'Institute Admin' }}</div>
                    </div>
                    <div class="text-muted border-top pt-1 mt-2">
                        {{ $imprest->certified_at ? $imprest->certified_at->format('d/m/Y') : '-' }}<br>
                        <small>Institute Admin / Director</small>
                    </div>
                </div>
            </div>

            <!-- 3. Treasury Verifier -->
            <div class="col-3">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark">3. Availability Audited</strong>
                        <div class="fw-semibold text-primary mt-1">{{ $imprest->verifiedBy->name ?? 'Treasury User' }}</div>
                    </div>
                    <div class="text-muted border-top pt-1 mt-2">
                        {{ $imprest->verified_at ? $imprest->verified_at->format('d/m/Y') : '-' }}<br>
                        <small>Senior Budget Officer</small>
                    </div>
                </div>
            </div>

            <!-- 4. Treasury Admin Approver -->
            <div class="col-3">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark">4. Issued &amp; Settled</strong>
                        <div class="fw-semibold text-success mt-1">{{ $imprest->approvedBy->name ?? 'Treasury Admin' }}</div>
                    </div>
                    <div class="text-muted border-top pt-1 mt-2">
                        {{ $imprest->approved_at ? $imprest->approved_at->format('d/m/Y') : '-' }}<br>
                        <small>Provincial Treasury Secretary</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-2 border-top text-center text-muted" style="font-size: 0.68rem;">
            Generated electronically via Northern Provincial Council Treasury Management System (NPC-TMS) on {{ now()->format('d M Y, h:i A') }}.
            This document constitutes an official financial disbursement record under Financial Regulations of Northern Provincial Council.
        </div>
    </div>
</div>

</body>
</html>
