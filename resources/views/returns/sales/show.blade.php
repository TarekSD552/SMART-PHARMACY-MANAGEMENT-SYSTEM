@extends('layouts.app')

@section('title', 'Sales Return Details - ' . $salesReturn->return_number)

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('returns') }}" class="text-decoration-none">Returns Hub</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('returns.sales.index') }}" class="text-decoration-none">Sales Returns</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $salesReturn->return_number }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <h2 class="h4 fw-bold mb-0 text-dark">
                    Sales Return: {{ $salesReturn->return_number }}
                </h2>
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                    {{ ucfirst($salesReturn->status) }}
                </span>
            </div>
            <p class="text-muted small mb-0">Processed on {{ $salesReturn->return_date->format('M d, Y h:i A') }} by {{ $salesReturn->creator->name ?? 'Staff' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('returns.sales.print', $salesReturn) }}" target="_blank" class="btn btn-outline-danger shadow-sm">
                <i class="bi bi-printer me-1"></i> Print Receipt
            </a>
            <a href="{{ route('returns.sales.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> All Returns
            </a>
        </div>
    </div>

    <!-- Overview Cards -->
    <div class="row g-4 mb-4">
        <!-- Return & Sale Context -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-header bg-light border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-receipt me-2 text-danger"></i>Transaction Linkage
                    </h5>
                    <a href="{{ route('sales.show', $salesReturn->sale_id) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-up-right me-1"></i> View Original Sale
                    </a>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Original Invoice</span>
                            <span class="fw-bold fs-6 text-dark">{{ $salesReturn->sale->invoice_number }}</span>
                            <small class="text-muted d-block">{{ $salesReturn->sale->sale_date->format('M d, Y') }}</small>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Customer</span>
                            <span class="fw-bold fs-6 text-dark">{{ $salesReturn->customer->name ?? 'Walk-in Customer' }}</span>
                            @if($salesReturn->customer)
                                <small class="text-muted d-block">{{ $salesReturn->customer->phone }}</small>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Return Reason</span>
                            <span class="fw-semibold text-danger">{{ $salesReturn->reason }}</span>
                            @if($salesReturn->notes)
                                <small class="text-muted d-block">{{ $salesReturn->notes }}</small>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Cashier / Staff</span>
                            <span class="fw-semibold text-dark">{{ $salesReturn->creator->name ?? 'System' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Returned Items Table -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-box-seam me-2 text-danger"></i>Returned Medicines &amp; Dispositions
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-muted text-uppercase">
                                <tr>
                                    <th class="ps-4">Medicine</th>
                                    <th>Batch / Expiry</th>
                                    <th class="text-center">Returned Qty</th>
                                    <th class="text-center">Unit Price</th>
                                    <th class="text-center">Disposition</th>
                                    <th class="text-end pe-4">Refund Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($salesReturn->items as $item)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">{{ $item->medicine->name }}</div>
                                        <small class="text-muted">{{ $item->medicine->generic_name }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $item->batch->batch_number ?? 'N/A' }}</span>
                                        <small class="text-muted d-block">Exp: {{ $item->batch?->expiry_date?->format('Y-m-d') ?? 'N/A' }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-danger">{{ number_format($item->return_quantity, 2) }}</span>
                                        <small class="text-muted">{{ $item->unit->name }}</small>
                                    </td>
                                    <td class="text-center">
                                        ৳{{ number_format($item->unit_price, 2) }}
                                    </td>
                                    <td class="text-center">
                                        @if($item->disposition === 'restock')
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                                <i class="bi bi-arrow-repeat me-1"></i> Restocked
                                            </span>
                                        @elseif($item->disposition === 'damaged')
                                            <span class="badge bg-warning-subtle text-warning rounded-pill px-2 py-1">
                                                <i class="bi bi-exclamation-triangle me-1"></i> Damaged
                                            </span>
                                        @elseif($item->disposition === 'expired')
                                            <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1">
                                                <i class="bi bi-calendar-x me-1"></i> Expired Waste
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">
                                                {{ ucfirst($item->disposition) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4 fw-bold text-dark">
                                        ৳{{ number_format($item->subtotal, 2) }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Summary & Refund Information -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white p-4">
                <h5 class="fw-bold mb-3 text-dark">
                    <i class="bi bi-cash-stack me-2 text-success"></i>Settlement Breakdown
                </h5>

                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Return Subtotal</span>
                        <span class="fw-semibold">৳{{ number_format($salesReturn->subtotal, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Tax Refund</span>
                        <span class="text-success fw-semibold">+৳{{ number_format($salesReturn->tax_refund, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2 border-top">
                        <span class="fw-bold">Total Return Value</span>
                        <span class="fw-bold fs-5 text-dark">৳{{ number_format($salesReturn->total_refund_amount, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-light rounded-3 px-3 my-2">
                        <span class="fw-semibold text-primary">Due Adjusted</span>
                        <span class="fw-bold text-primary">-৳{{ number_format($salesReturn->due_adjusted, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-danger-subtle rounded-3 px-3">
                        <span class="fw-semibold text-danger">Cash/Digital Refund</span>
                        <span class="fw-bold text-danger fs-6">৳{{ number_format($salesReturn->refunded_amount, 2) }}</span>
                    </li>
                </ul>

                <!-- Refund Transactions -->
                @if($salesReturn->refunds->isNotEmpty())
                <div class="pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-3">Refund Disbursed</h6>
                    @foreach($salesReturn->refunds as $ref)
                    <div class="p-3 bg-light rounded-3 mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-dark">৳{{ number_format($ref->amount, 2) }}</span>
                            <span class="badge bg-secondary-subtle text-secondary">{{ $ref->paymentMethod->name ?? 'Cash' }}</span>
                        </div>
                        <small class="text-muted d-block">
                            Account: {{ $ref->account->name ?? 'Cash Account' }}
                        </small>
                        @if($ref->reference_number)
                            <small class="text-muted d-block">Ref: {{ $ref->reference_number }}</small>
                        @endif
                        <small class="text-muted d-block">Disbursed by {{ $ref->processor->name ?? 'Staff' }} on {{ $ref->refund_date->format('M d, Y h:i A') }}</small>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- Audit Card -->
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                <h6 class="fw-bold text-muted small text-uppercase mb-3">Audit Information</h6>
                <div class="small text-muted">
                    <p class="mb-1"><i class="bi bi-clock me-1"></i> Recorded: {{ $salesReturn->created_at->format('M d, Y h:i A') }}</p>
                    <p class="mb-1"><i class="bi bi-person me-1"></i> Initiated By: {{ $salesReturn->creator->name ?? 'System' }}</p>
                    <p class="mb-0"><i class="bi bi-shield-check me-1"></i> Verified &amp; Restocked</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
