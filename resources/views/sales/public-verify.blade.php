<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Invoice Verification - {{ $sale->invoice_number }}</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8fafc;
            color: #1e293b;
            font-family: system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .verify-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            max-width: 520px;
            width: 100%;
            overflow: hidden;
        }
        .badge-verified {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            padding: 8px 16px;
            border-radius: 9999px;
            font-weight: 600;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
    </style>
</head>
<body>
    <div class="verify-card">
        <!-- HEADER -->
        <div class="p-4 text-center border-bottom bg-light">
            <div class="mb-3">
                <span class="badge-verified">
                    <i class="bi bi-patch-check-fill fs-5"></i>
                    Authentic Verified Invoice
                </span>
            </div>
            <h4 class="fw-bold mb-1">{{ $pharmacyName }}</h4>
            <div class="text-muted small font-monospace">Receipt #{{ $sale->invoice_number }}</div>
        </div>

        <!-- DETAILS -->
        <div class="p-4">
            <div class="row g-3 mb-4">
                <div class="col-6">
                    <div class="text-muted small">Issuance Date</div>
                    <div class="fw-bold">{{ $sale->sale_date ? $sale->sale_date->format('d M Y, h:i A') : $sale->created_at->format('d M Y') }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Payment Status</div>
                    <div>
                        @if($sale->payment_status === 'paid')
                            <span class="badge bg-success-subtle text-success">Fully Paid</span>
                        @elseif($sale->payment_status === 'partial')
                            <span class="badge bg-warning-subtle text-warning">Partial Due</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">Unpaid</span>
                        @endif
                    </div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Item Count</div>
                    <div class="fw-bold">{{ $sale->items->count() }} Med Prescriptions</div>
                </div>
                <div class="col-6">
                    <div class="text-muted small">Payment Tender</div>
                    <div class="fw-bold text-uppercase">{{ $sale->payment_method ?? 'Cash' }}</div>
                </div>
            </div>

            <!-- TOTAL SUMMARY BOX -->
            <div class="p-3 rounded-3 bg-body-tertiary border text-center mb-4">
                <div class="text-muted small fw-semibold">Total Invoice Amount</div>
                <div class="h2 fw-bold text-primary mb-0 font-monospace">৳{{ number_format($sale->grand_total, 2) }}</div>
            </div>

            <div class="alert alert-info py-2 px-3 small mb-0 text-center">
                <i class="bi bi-shield-check me-1"></i> Digitally validated directly by the pharmacy ledger system.
            </div>
        </div>

        <!-- FOOTER -->
        <div class="p-3 bg-light border-top text-center text-muted small">
            Smart Pharmacy Management System &bull; Public Verification Portal
        </div>
    </div>
</body>
</html>
