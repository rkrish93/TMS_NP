<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official TOD Imprest Receipt Voucher - {{ $receipt->reference_no }}</title>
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
        <a href="{{ route('tod-imprests.show', $receipt->imprestRequest) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to TOD Requisition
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
                Northern Provincial Council &bull; Sri Lanka
            </h5>
            <h6 class="fw-bold text-muted mb-1" style="font-size: 0.9rem;">
                Chief Secretariat &bull; Provincial Treasury &amp; Finance Department
            </h6>
            <div class="badge bg-primary text-white text-uppercase px-3 py-1 font-monospace mt-1" style="font-size: 0.75rem;">
                Official TOD Imprest Receipt Acknowledgment &bull; Form NPC-TOD-REC-01
            </div>
        </div>

        <!-- Meta Bar -->
        <div class="row g-2 mb-3 pb-2 border-bottom" style="font-size: 0.82rem;">
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">RECEIPT REF:</span>
                <strong class="font-monospace text-primary fs-6">{{ $receipt->reference_no }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">TOD REQUISITION REF:</span>
                <strong class="font-monospace text-dark">{{ $receipt->imprestRequest->reference_no }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">DATE RECEIVED:</span>
                <strong class="text-dark">{{ $receipt->received_at ? $receipt->received_at->format('d F Y') : date('d F Y') }}</strong>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted d-block">REMITTANCE METHOD:</span>
                <strong class="text-dark">{{ $receipt->receipt_method ?: 'CBSL RTGS Transfer' }}</strong>
            </div>
        </div>

        <!-- Remitting Authority & Receiving Treasury Account -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100" style="font-size: 0.82rem;">
                    <strong class="text-dark d-block mb-1 text-uppercase" style="font-size: 0.75rem;">Remitting Authority</strong>
                    <div class="fw-bold text-dark fs-6">Department of Treasury Operations (TOD)</div>
                    <div class="text-muted">General Treasury &bull; Ministry of Finance</div>
                    <div class="text-muted">The Secretariat, Colombo 01, Sri Lanka</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded bg-light border h-100" style="font-size: 0.82rem;">
                    <strong class="text-dark d-block mb-1 text-uppercase" style="font-size: 0.75rem;">Beneficiary Provincial Account</strong>
                    <div class="fw-bold text-dark">{{ $receipt->bank_name ?: 'Bank of Ceylon - Provincial Treasury' }}</div>
                    <div class="text-muted">Account Title: <strong>Chief Secretary - Northern Province</strong></div>
                    <div class="text-primary font-monospace fs-6 fw-bold">A/C: {{ $receipt->account_number ?: '7040001234' }}</div>
                </div>
            </div>
        </div>

        <!-- Particulars of Inflow -->
        <table class="table table-bordered table-voucher mb-3">
            <thead>
                <tr>
                    <th>Budget Vote</th>
                    <th>Financial Head</th>
                    <th>Period</th>
                    <th class="text-end" style="width: 190px;">Remitted Amount (LKR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong class="font-monospace">Vote {{ $receipt->imprestRequest->vote->number }}</strong>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $receipt->imprestRequest->vote->description }}</div>
                    </td>
                    <td>
                        <strong class="font-monospace">Head {{ $receipt->imprestRequest->financialHead->code }}</strong>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $receipt->imprestRequest->financialHead->description }}</div>
                    </td>
                    <td>
                        <strong>{{ $receipt->imprestRequest->month_name }}</strong>
                        <div class="text-muted" style="font-size: 0.75rem;">FY {{ $receipt->imprestRequest->financialYear->year }}</div>
                    </td>
                    <td class="text-end fw-bold font-monospace fs-5 text-success">
                        LKR {{ number_format($receipt->received_amount, 2) }}
                    </td>
                </tr>
                <tr class="bg-light" style="font-size: 0.82rem;">
                    <td colspan="3" class="text-end fw-semibold">Total Requisitioned from TOD:</td>
                    <td class="text-end font-monospace fw-bold">LKR {{ number_format($receipt->imprestRequest->requested_amount, 2) }}</td>
                </tr>
                <tr class="bg-light" style="font-size: 0.82rem;">
                    <td colspan="3" class="text-end fw-semibold text-muted">Cumulative Remittances Received to Date:</td>
                    <td class="text-end font-monospace fw-bold text-success">LKR {{ number_format($receipt->imprestRequest->total_received_amount, 2) }}</td>
                </tr>
                <tr class="bg-light" style="font-size: 0.82rem;">
                    <td colspan="3" class="text-end fw-bold">Balance Remaining Due from TOD:</td>
                    <td class="text-end font-monospace fw-bold {{ $receipt->imprestRequest->balance_due > 0 ? 'text-warning' : 'text-muted' }}">
                        LKR {{ number_format($receipt->imprestRequest->balance_due, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        @if($receipt->remarks)
            <div class="mb-4 p-2 bg-light rounded border" style="font-size: 0.8rem;">
                <strong>Remittance Notes:</strong> {{ $receipt->remarks }}
            </div>
        @endif

        <!-- Sign-off Certification -->
        <div class="row g-3 mt-4 text-center" style="font-size: 0.75rem;">
            <div class="col-4">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark">Recorded By</strong>
                        <div class="fw-semibold text-primary mt-1">{{ $receipt->receivedBy->name ?? 'Treasury User' }}</div>
                    </div>
                    <div class="text-muted border-top pt-1 mt-2">
                        {{ $receipt->received_at ? $receipt->received_at->format('d/m/Y') : date('d/m/Y') }}<br>
                        <small>Senior Budget Officer</small>
                    </div>
                </div>
            </div>

            <div class="col-4">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark">Reconciled By</strong>
                        <div class="fw-semibold text-primary mt-1">S. Thirukumaran</div>
                    </div>
                    <div class="text-muted border-top pt-1 mt-2">
                        {{ date('d/m/Y') }}<br>
                        <small>Chief Accounting Officer</small>
                    </div>
                </div>
            </div>

            <div class="col-4">
                <div class="sign-box d-flex flex-column justify-content-between">
                    <div>
                        <strong class="d-block text-dark">Authorized &amp; Certified</strong>
                        <div class="fw-semibold text-success mt-1">K. Sivalingam</div>
                    </div>
                    <div class="text-muted border-top pt-1 mt-2">
                        {{ date('d/m/Y') }}<br>
                        <small>Secretary to Provincial Treasury</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-2 border-top text-center text-muted" style="font-size: 0.68rem;">
            Generated electronically via Northern Provincial Council Treasury Management System (NPC-TMS) on {{ now()->format('d M Y, h:i A') }}.
            This document confirms central government treasury inflow under Financial Regulations of Northern Provincial Council.
        </div>
    </div>
</div>

</body>
</html>
