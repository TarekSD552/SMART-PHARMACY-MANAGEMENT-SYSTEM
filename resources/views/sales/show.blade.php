@extends('layouts.app')

@section('title', 'Sale Invoice ' . $sale->invoice_number)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('sales.index') }}" class="text-decoration-none">Sales</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $sale->invoice_number }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Sale Invoice #{{ $sale->invoice_number }}</h1>
                @php
                    $sStatus = $sale->status?->value ?? (string) $sale->status;
                    $pStatus = $sale->payment_status?->value ?? (string) $sale->payment_status;
                @endphp
                <span class="badge {{ $sStatus === 'completed' ? 'bg-success' : ($sStatus === 'held' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                    {{ ucfirst($sStatus) }}
                </span>
                <span class="badge {{ $pStatus === 'paid' ? 'bg-success-subtle text-success' : ($pStatus === 'partially_paid' ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') }}">
                    {{ ucfirst(str_replace('_', ' ', $pStatus)) }}
                </span>
                @if($sale->return_status === 'partially_returned')
                    <span class="badge bg-warning-subtle text-warning">Partially Returned</span>
                @elseif($sale->return_status === 'fully_returned' || $sStatus === 'returned')
                    <span class="badge bg-danger-subtle text-danger">Fully Returned</span>
                @endif
            </div>
            <div class="text-muted small mt-1">
                Sale Date: <strong class="text-body">{{ $sale->sale_date ? $sale->sale_date->format('d M Y, h:i A') : 'N/A' }}</strong>
                &bull; Cashier: <strong class="text-body">{{ $sale->cashier->name ?? 'System' }}</strong>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($sale->canBeReturned())
                @can('sales-return.create')
                <a href="{{ route('returns.sales.create', ['sale_id' => $sale->id]) }}" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Create Return
                </a>
                @endcan
            @endif
            <a href="{{ route('sales.invoice.thermal', $sale) }}?reprint=1" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Thermal Receipt (80mm)
            </a>
            <a href="{{ route('sales.invoice.a4', $sale) }}?reprint=1" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-file-earmark-text me-1"></i> A4 Invoice
            </a>
            <a href="{{ route('pos.index') }}" class="btn btn-pharmacy-primary btn-sm">
                <i class="bi bi-calculator me-1"></i> New POS Sale
            </a>
        </div>
    </div>

    <div class="row g-3">
        <!-- LEFT COLUMN: ITEMS & BATCH ALLOCATION -->
        <div class="col-lg-8">
            <!-- SALE LINE ITEMS TABLE -->
            <div class="card shadow-sm border-0 rounded-3 mb-3">
                <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                    <span class="fw-semibold text-body">
                        <i class="bi bi-capsule me-1 text-primary"></i> Dispensed Medicines ({{ $sale->items->count() }} line items)
                    </span>
                    <span class="text-muted small">Batch Traceability Preserved</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-muted text-uppercase" style="letter-spacing: 0.03em;">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Medicine / Generic</th>
                                    <th>Batch / Expiry</th>
                                    <th>Unit</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end">Discount</th>
                                    <th class="text-end">Tax</th>
                                    <th class="text-end pe-3">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sale->items as $index => $item)
                                    <tr>
                                        <td class="ps-3 small text-muted">{{ $index + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold text-body small">
                                                <a href="{{ route('medicines.show', $item->medicine_id) }}" class="text-decoration-none text-body">
                                                    {{ $item->medicine->name ?? 'Medicine' }}
                                                </a>
                                            </div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                {{ $item->medicine->generic->name ?? '' }} &bull; SKU: {{ $item->medicine->sku ?? '' }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="badge bg-light text-dark border font-monospace">
                                                {{ $item->batch->batch_number ?? 'Auto FEFO' }}
                                            </div>
                                            @if($item->batch)
                                                <div class="text-muted" style="font-size: 0.72rem;">
                                                    Exp: {{ $item->batch->expiry_date->format('M Y') }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="small">{{ $item->unit->name ?? 'Unit' }}</td>
                                        <td class="text-end fw-semibold small">{{ number_format($item->quantity, 2) }}</td>
                                        <td class="text-end small">৳{{ number_format($item->unit_price, 2) }}</td>
                                        <td class="text-end small text-success">
                                            @if($item->discount_amount > 0)
                                                -৳{{ number_format($item->discount_amount, 2) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-end small text-muted">
                                            @if($item->tax_amount > 0)
                                                +৳{{ number_format($item->tax_amount, 2) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 fw-bold text-body">
                                            ৳{{ number_format($item->subtotal, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PAYMENT TENDERS HISTORY (Requirement 39 & 40) -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                    <span class="fw-semibold text-body">
                        <i class="bi bi-wallet2 me-1 text-primary"></i> Payment Tender History ({{ $sale->payments->count() }} payments)
                    </span>
                    <span class="badge bg-light text-dark border">Total Paid: ৳{{ number_format($sale->paid_amount, 2) }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light small text-muted text-uppercase">
                                <tr>
                                    <th class="ps-3">Date / Time</th>
                                    <th>Payment Method</th>
                                    <th>Account Inflow</th>
                                    <th>Reference / Txn ID</th>
                                    <th>Collected By</th>
                                    <th class="text-end pe-3">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sale->payments as $payment)
                                    <tr>
                                        <td class="ps-3 small text-muted">
                                            {{ $payment->payment_date ? $payment->payment_date->format('d M Y, h:i A') : 'N/A' }}
                                        </td>
                                        <td class="fw-medium small text-body">
                                            {{ $payment->paymentMethod->name ?? 'Method' }}
                                        </td>
                                        <td class="small text-muted">
                                            {{ $payment->account->name ?? 'Default Vault' }}
                                        </td>
                                        <td class="small font-monospace">
                                            {{ $payment->transaction_reference ?: '—' }}
                                        </td>
                                        <td class="small text-muted">
                                            {{ $payment->receiver->name ?? 'Staff' }}
                                        </td>
                                        <td class="text-end pe-3 fw-bold text-success">
                                            ৳{{ number_format($payment->amount, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted small">
                                            No payment records logged for this invoice yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: FINANCIAL SUMMARY & CUSTOMER CONTEXT -->
        <div class="col-lg-4 d-flex flex-column gap-3">
            <!-- FINANCIAL SUMMARY CARD -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-transparent py-2 px-3 border-bottom">
                    <span class="fw-semibold text-body">
                        <i class="bi bi-receipt-cutoff me-1 text-primary"></i> Invoice Financials
                    </span>
                </div>
                <div class="card-body p-3 d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Items Subtotal:</span>
                        <span class="fw-medium text-body">৳{{ number_format($sale->subtotal, 2) }}</span>
                    </div>

                    <div class="d-flex justify-content-between text-muted small">
                        <span>Order Discount:</span>
                        <span class="text-success">-৳{{ number_format($sale->discount_amount, 2) }}</span>
                    </div>

                    <div class="d-flex justify-content-between text-muted small">
                        <span>Tax / VAT:</span>
                        <span class="text-body">+৳{{ number_format($sale->tax_amount, 2) }}</span>
                    </div>

                    <!-- GRAND TOTAL -->
                    <div class="p-3 rounded-3 bg-primary text-white shadow-sm mt-1">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="text-white-50 text-uppercase fw-semibold" style="letter-spacing: 0.05em; font-size: 0.8rem;">Grand Total</span>
                            <span class="h3 fw-bold mb-0">৳{{ number_format($sale->grand_total, 2) }}</span>
                        </div>
                    </div>

                    <!-- TENDER DETAILS -->
                    <div class="d-flex justify-content-between text-muted small mt-2">
                        <span>Total Paid Tendered:</span>
                        <span class="fw-bold text-success">৳{{ number_format($sale->paid_amount, 2) }}</span>
                    </div>

                    <div class="d-flex justify-content-between text-muted small">
                        <span>Change Returned:</span>
                        <span class="fw-medium text-body">৳{{ number_format($sale->change_amount, 2) }}</span>
                    </div>

                    <div class="d-flex justify-content-between text-muted small border-top pt-2">
                        <span>Customer Due / Receivable:</span>
                        <span class="fw-bold {{ $sale->due_amount > 0 ? 'text-danger fs-6' : 'text-muted' }}">
                            ৳{{ number_format($sale->due_amount, 2) }}
                        </span>
                    </div>

                    @if(auth()->user()->isSuperAdmin() || auth()->user()->hasRole('manager'))
                        <div class="d-flex justify-content-between text-muted small border-top pt-2 mt-1">
                            <span>Gross Margin / Profit:</span>
                            <span class="fw-bold text-primary">৳{{ number_format($sale->total_profit, 2) }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- CUSTOMER DETAILS CARD -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                    <span class="fw-semibold text-body">
                        <i class="bi bi-person-circle me-1 text-primary"></i> Customer Context
                    </span>
                    @if($sale->customer)
                        <a href="{{ route('customers.show', $sale->customer) }}" class="btn btn-link btn-sm p-0 text-decoration-none">
                            View Profile &rarr;
                        </a>
                    @endif
                </div>
                <div class="card-body p-3">
                    @if($sale->customer)
                        <div class="fw-bold text-body fs-6 mb-1">{{ $sale->customer->name }}</div>
                        <div class="text-muted small mb-1"><i class="bi bi-telephone me-1"></i> {{ $sale->customer->phone }}</div>
                        <div class="text-muted small mb-2"><i class="bi bi-upc me-1"></i> {{ $sale->customer->customer_code }}</div>

                        <div class="p-2 rounded bg-body-tertiary border mt-2">
                            <div class="d-flex justify-content-between small text-muted">
                                <span>Outstanding Due:</span>
                                <span class="fw-bold text-danger">৳{{ number_format($sale->customer->outstanding_due, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mt-1">
                                <span>Credit Limit:</span>
                                <span class="fw-medium text-body">৳{{ number_format($sale->customer->credit_limit, 2) }}</span>
                            </div>
                        </div>

                        @if($sale->due_amount > 0)
                            <a href="{{ route('customer-payments.create', ['customer_id' => $sale->customer_id, 'sale_id' => $sale->id]) }}" class="btn btn-outline-danger btn-sm w-100 mt-2">
                                <i class="bi bi-cash me-1"></i> Collect Invoice Due
                            </a>
                        @endif
                    @else
                        <div class="text-center py-3 text-muted">
                            <i class="bi bi-person-slash fs-2 opacity-50 mb-1"></i>
                            <div class="fw-medium">Walk-in Customer</div>
                            <p class="small text-muted mb-0">Cash sale with immediate settlement</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- ORDER NOTES / AUDIT METADATA -->
            @if($sale->notes)
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-body p-3">
                        <label class="form-label small fw-semibold text-muted mb-1">Order Notes</label>
                        <p class="small text-body mb-0 font-monospace">{{ $sale->notes }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
