@extends('layouts.app')

@section('title', 'Purchase Return Details - ' . $purchaseReturn->return_number)

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('returns') }}" class="text-decoration-none">Returns Hub</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('returns.purchases.index') }}" class="text-decoration-none">Purchase Returns</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $purchaseReturn->return_number }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <h2 class="h4 fw-bold mb-0 text-dark">
                    Purchase Return: {{ $purchaseReturn->return_number }}
                </h2>
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                    {{ ucfirst($purchaseReturn->status) }}
                </span>
            </div>
            <p class="text-muted small mb-0">Processed on {{ $purchaseReturn->return_date->format('M d, Y') }} by {{ $purchaseReturn->creator->name ?? 'Staff' }}</p>
        </div>
        <div class="d-flex gap-2">
            @if($remainingRefundable > 0)
            <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#recordRefundModal">
                <i class="bi bi-wallet2 me-1"></i> Receive Supplier Refund (৳{{ number_format($remainingRefundable, 2) }})
            </button>
            @endif
            <a href="{{ route('returns.purchases.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> All Purchase Returns
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <!-- Purchase Context Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                <div class="card-header bg-light border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-cart-check me-2 text-primary"></i>Purchase &amp; Supplier Linkage
                    </h5>
                    <a href="{{ route('purchases.show', $purchaseReturn->purchase_id) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-up-right me-1"></i> View Purchase
                    </a>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Original Purchase</span>
                            <span class="fw-bold fs-6 text-dark">{{ $purchaseReturn->purchase->purchase_number }}</span>
                            <small class="text-muted d-block">{{ $purchaseReturn->purchase->purchase_date->format('M d, Y') }}</small>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Supplier</span>
                            <span class="fw-bold fs-6 text-dark">{{ $purchaseReturn->supplier->company_name }}</span>
                            <small class="text-muted d-block">{{ $purchaseReturn->supplier->phone }}</small>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Notes / Reason</span>
                            <span class="fw-semibold text-dark">{{ $purchaseReturn->notes ?? 'Supplier Return' }}</span>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted small d-block">Staff / Buyer</span>
                            <span class="fw-semibold text-dark">{{ $purchaseReturn->creator->name ?? 'System' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Returned Items Table -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-box-seam me-2 text-primary"></i>Deducted Items &amp; Batches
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
                                    <th class="text-center">Free Qty</th>
                                    <th class="text-center">Unit Cost</th>
                                    <th class="text-end pe-4">Line Return Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($purchaseReturn->items as $item)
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
                                        <span class="fw-bold text-primary">{{ number_format($item->quantity, 1) }}</span>
                                        <small class="text-muted">{{ $item->unit->name }}</small>
                                    </td>
                                    <td class="text-center">
                                        @if($item->free_quantity > 0)
                                            <span class="badge bg-success-subtle text-success">{{ number_format($item->free_quantity, 1) }} Free</span>
                                        @else
                                            <span class="text-muted">0</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        ৳{{ number_format($item->unit_cost, 2) }}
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

        <!-- Financial Impact Summary -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white p-4">
                <h5 class="fw-bold mb-3 text-dark">
                    <i class="bi bi-wallet2 me-2 text-primary"></i>Financial Settlement
                </h5>

                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Total Return Value</span>
                        <span class="fw-bold fs-5 text-dark">৳{{ number_format($purchaseReturn->total_amount, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-light rounded-3 px-3 my-2">
                        <span class="fw-semibold text-info">Payable Reduced</span>
                        <span class="fw-bold text-info">-৳{{ number_format($purchaseReturn->due_adjusted, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-danger-subtle rounded-3 px-3">
                        <span class="fw-semibold text-danger">Supplier Refund Claim</span>
                        <span class="fw-bold text-danger fs-6">৳{{ number_format($purchaseReturn->refund_amount, 2) }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-muted">Refund Status</span>
                        <span class="badge {{ $purchaseReturn->refund_status === 'received' ? 'bg-success' : 'bg-warning' }} rounded-pill px-3 py-1">
                            {{ ucfirst($purchaseReturn->refund_status) }}
                        </span>
                    </li>
                </ul>

                <!-- Received Supplier Refunds List -->
                @if($purchaseReturn->refunds->isNotEmpty())
                <div class="pt-3 border-top">
                    <h6 class="fw-bold text-dark mb-3">Supplier Refunds Deposited</h6>
                    @foreach($purchaseReturn->refunds as $ref)
                    <div class="p-3 bg-light rounded-3 mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-success">৳{{ number_format($ref->amount, 2) }}</span>
                            <span class="badge bg-secondary-subtle text-secondary">{{ $ref->paymentMethod->name ?? 'Cash' }}</span>
                        </div>
                        <small class="text-muted d-block">
                            Account: {{ $ref->account->name ?? 'Default Account' }}
                        </small>
                        @if($ref->reference_number)
                            <small class="text-muted d-block">Ref: {{ $ref->reference_number }}</small>
                        @endif
                        <small class="text-muted d-block">Recorded on {{ $ref->refund_date->format('M d, Y') }}</small>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- Stock Movement Verification -->
            <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
                <h6 class="fw-bold text-muted small text-uppercase mb-3">Inventory Verification</h6>
                <div class="small text-muted">
                    <p class="mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i> Stock deducted from exact batch</p>
                    <p class="mb-1"><i class="bi bi-journal-text me-1"></i> Stock Ledger movement: <code>PURCHASE_RETURN</code></p>
                    <p class="mb-0"><i class="bi bi-clock me-1"></i> Recorded: {{ $purchaseReturn->created_at->format('M d, Y h:i A') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Record Supplier Refund -->
@if($remainingRefundable > 0)
<div class="modal fade" id="recordRefundModal" tabindex="-1" aria-labelledby="recordRefundModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('returns.purchases.refund', $purchaseReturn) }}" class="modal-content border-0 shadow rounded-4">
            @csrf
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold text-dark" id="recordRefundModalLabel">
                    <i class="bi bi-wallet2 text-success me-2"></i>Receive Supplier Refund
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info small mb-3">
                    Recording cash, bank deposit, or mobile payment received from <strong>{{ $purchaseReturn->supplier->company_name }}</strong> for this return.
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Refund Amount (৳) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" class="form-control form-control-lg fw-bold" step="0.01" min="0.01" max="{{ $remainingRefundable }}" value="{{ $remainingRefundable }}" required>
                    <small class="text-muted">Maximum receivable: ৳{{ number_format($remainingRefundable, 2) }}</small>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method_id" class="form-select bg-light" required>
                            @foreach($paymentMethods as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Deposit Account</label>
                        <select name="account_id" class="form-select bg-light">
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} (৳{{ number_format($acc->current_balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Reference / Slip Number</label>
                    <input type="text" name="reference_number" class="form-control bg-light" placeholder="e.g. Bank slip, Trx ID">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control bg-light" placeholder="Additional notes...">
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success px-4">
                    <i class="bi bi-check-circle me-1"></i> Save Refund
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
