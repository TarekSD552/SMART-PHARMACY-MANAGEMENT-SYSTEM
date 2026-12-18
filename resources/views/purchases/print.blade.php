<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Voucher #{{ $purchase->purchase_number }} — Smart Pharmacy</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #212529;
            background: #fff;
            font-size: 13px;
        }
        .voucher-box {
            max-width: 900px;
            margin: 20px auto;
            padding: 30px;
            border: 1px solid #dee2e6;
            background: #fff;
        }
        @media print {
            body { margin: 0; padding: 0; background: #fff; }
            .voucher-box { border: none; padding: 0; margin: 0; width: 100%; max-width: 100%; }
            .no-print { display: none !important; }
        }
        .table-bordered th, .table-bordered td { border-color: #dee2e6 !important; }
    </style>
</head>
<body>
    <div class="container my-3 no-print">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Purchase
            </a>
            <button onclick="window.print()" class="btn btn-sm btn-primary">
                <i class="bi bi-printer"></i> Print Voucher
            </button>
        </div>
    </div>

    <div class="voucher-box shadow-sm">
        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1 text-primary">Smart Pharmacy &amp; Dispensary Central</h3>
                <div class="text-muted small">Medical District, Commercial Zone • Lic #RX-LIC-2026-9921A</div>
                <div class="text-muted small">Phone: +1 (555) 019-8800 • Email: contact@smartpharmacy.test</div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold text-uppercase mb-1">Goods Receipt Voucher</h4>
                <div class="font-monospace fw-bold fs-6">{{ $purchase->purchase_number }}</div>
                <div class="badge bg-secondary font-monospace">{{ strtoupper(is_object($purchase->status) ? $purchase->status->value : $purchase->status) }}</div>
            </div>
        </div>

        <!-- INFO GRID -->
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="p-2 border rounded-2 bg-light">
                    <div class="text-muted small fw-semibold text-uppercase">Supplier Vendor:</div>
                    <div class="fw-bold fs-6">{{ $purchase->supplier->company_name }}</div>
                    <div class="small text-muted font-monospace">Code: {{ $purchase->supplier->supplier_code }}</div>
                    <div class="small">Contact: {{ $purchase->supplier->contact_person ?? '—' }} | {{ $purchase->supplier->phone }}</div>
                    <div class="small">{{ $purchase->supplier->address ?? '' }}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-2 border rounded-2 bg-light">
                    <div class="text-muted small fw-semibold text-uppercase">Procurement Info:</div>
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span class="text-muted">Purchase Date:</span>
                        <span class="fw-semibold">{{ $purchase->purchase_date->format('M d, Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span class="text-muted">Supplier Challan / Inv:</span>
                        <span class="font-monospace">{{ $purchase->invoice_number ?? 'N/A' }}</span>
                    </div>
                    <div class="d-flex justify-content-between small py-1">
                        <span class="text-muted">Recorded By:</span>
                        <span>{{ $purchase->creator->name ?? 'System' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ITEMS TABLE -->
        <table class="table table-bordered table-sm align-middle mb-4">
            <thead class="table-light text-uppercase small">
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 30%;">Medicine Description</th>
                    <th style="width: 15%;">Batch #</th>
                    <th style="width: 12%;">Expiry</th>
                    <th style="width: 8%;" class="text-center">Unit</th>
                    <th style="width: 8%;" class="text-end">Qty</th>
                    <th style="width: 6%;" class="text-end">Free</th>
                    <th style="width: 8%;" class="text-end">Cost</th>
                    <th style="width: 8%;" class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchase->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-bold">{{ $item->medicine->name }}</div>
                            <div class="small text-muted">{{ $item->medicine->generic->name ?? '' }} ({{ $item->medicine->strength ?? '' }})</div>
                        </td>
                        <td class="font-monospace">{{ $item->batch_number }}</td>
                        <td class="font-monospace">{{ $item->expiry_date->format('Y-m-d') }}</td>
                        <td class="text-center">{{ $item->unit->name ?? 'Unit' }}</td>
                        <td class="text-end font-monospace">{{ number_format($item->quantity, 2) }}</td>
                        <td class="text-end font-monospace">{{ $item->free_quantity > 0 ? '+' . number_format($item->free_quantity, 2) : '—' }}</td>
                        <td class="text-end font-monospace">${{ number_format($item->unit_cost, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">${{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- TOTALS & SIGNATURES -->
        <div class="row">
            <div class="col-7">
                @if($purchase->notes)
                    <div class="p-2 border rounded-2 mb-3 bg-light">
                        <strong class="small text-muted text-uppercase d-block mb-1">Notes / Remarks:</strong>
                        <div class="small">{{ $purchase->notes }}</div>
                    </div>
                @endif

                <div class="row mt-5 pt-4 text-center">
                    <div class="col-6">
                        <div class="border-top pt-2 small text-muted">Received By (Store Keeper)</div>
                    </div>
                    <div class="col-6">
                        <div class="border-top pt-2 small text-muted">Authorized Pharmacist / Manager</div>
                    </div>
                </div>
            </div>

            <div class="col-5">
                <table class="table table-sm table-bordered">
                    <tr>
                        <td class="text-muted">Subtotal:</td>
                        <td class="text-end font-monospace">${{ number_format($purchase->subtotal, 2) }}</td>
                    </tr>
                    @if($purchase->discount_amount > 0)
                        <tr>
                            <td class="text-muted">Discount:</td>
                            <td class="text-end font-monospace text-danger">-${{ number_format($purchase->discount_amount, 2) }}</td>
                        </tr>
                    @endif
                    @if($purchase->tax_amount > 0)
                        <tr>
                            <td class="text-muted">Tax:</td>
                            <td class="text-end font-monospace">+${{ number_format($purchase->tax_amount, 2) }}</td>
                        </tr>
                    @endif
                    @if($purchase->shipping_cost > 0)
                        <tr>
                            <td class="text-muted">Shipping:</td>
                            <td class="text-end font-monospace">+${{ number_format($purchase->shipping_cost, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="table-light">
                        <td class="fw-bold">Grand Total:</td>
                        <td class="text-end font-monospace fw-bold fs-6">${{ number_format($purchase->grand_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-success">Paid Amount:</td>
                        <td class="text-end font-monospace text-success fw-bold">${{ number_format($purchase->paid_amount, 2) }}</td>
                    </tr>
                    <tr class="{{ $purchase->due_amount > 0 ? 'table-danger' : '' }}">
                        <td class="fw-bold">Payable Due:</td>
                        <td class="text-end font-monospace fw-bold text-danger">${{ number_format($purchase->due_amount, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
