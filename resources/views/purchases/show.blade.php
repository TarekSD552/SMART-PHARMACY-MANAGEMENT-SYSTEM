@extends('layouts.app')

@section('title', 'Purchase #' . $purchase->purchase_number)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}" class="text-decoration-none">Purchases</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $purchase->purchase_number }}</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">{{ $purchase->purchase_number }}</h1>
                
                <!-- Status Badge -->
                @php
                    $statVal = is_object($purchase->status) ? $purchase->status->value : $purchase->status;
                    $payVal = is_object($purchase->payment_status) ? $purchase->payment_status->value : $purchase->payment_status;
                @endphp
                @if($statVal === 'draft')
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Draft</span>
                @elseif(in_array($statVal, ['received', 'completed']))
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Stock Received</span>
                @elseif($statVal === 'pending')
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Pending</span>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">{{ ucfirst($statVal) }}</span>
                @endif

                <!-- Payment Status Badge -->
                @if($payVal === 'paid')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Fully Paid</span>
                @elseif($payVal === 'partially_paid')
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Partially Paid</span>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Unpaid</span>
                @endif

                @if($purchase->invoice_number)
                    <span class="badge bg-light text-dark border font-monospace">Challan / Inv: {{ $purchase->invoice_number }}</span>
                @endif

                @if($purchase->return_status === 'partially_returned')
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Partially Returned</span>
                @elseif($purchase->return_status === 'fully_returned')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Fully Returned</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Inbound procurement record, batch lots, stock movements, and financial settlement.</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('purchases.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i> Purchases List
            </a>

            <a href="{{ route('purchases.print', $purchase) }}" target="_blank" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i> Print Voucher
            </a>

            @if($purchase->isDraft())
                @if(auth()->user()->hasPermission('purchases.edit'))
                    <a href="{{ route('purchases.edit', $purchase) }}" class="btn btn-warning text-dark">
                        <i class="bi bi-pencil me-1"></i> Edit Draft
                    </a>
                @endif

                @if(auth()->user()->hasPermission('purchases.receive'))
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#receiveModal">
                        <i class="bi bi-box-seam me-1"></i> Receive Goods &amp; Update Stock
                    </button>
                @endif

                @if(auth()->user()->hasPermission('purchases.delete'))
                    <form action="{{ route('purchases.destroy', $purchase) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this draft purchase?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash me-1"></i> Delete
                        </button>
                    </form>
                @endif
            @elseif($purchase->isReceived())
                @if($purchase->canBeReturned())
                    @can('purchase-return.create')
                        <a href="{{ route('returns.purchases.create', ['purchase_id' => $purchase->id]) }}" class="btn btn-outline-danger">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Return to Supplier
                        </a>
                    @endcan
                @endif

                @if($purchase->due_amount > 0 && auth()->user()->hasPermission('suppliers.payment'))
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#paymentModal">
                        <i class="bi bi-cash me-1"></i> Make Payment (৳{{ number_format($purchase->due_amount, 2) }} Due)
                    </button>
                @endif
            @endif
        </div>
    </div>

    <!-- INVENTORY STATUS BANNER -->
    @if($purchase->isReceived())
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center justify-content-between p-3 mb-4 rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-success text-white rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="bi bi-check-lg fs-4"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-success-emphasis">Goods Received &amp; Stock Ledger Posted</h6>
                    <div class="small text-success-emphasis opacity-75">
                        Received into pharmacy stock by {{ $purchase->receiver->name ?? 'Authorized Staff' }}
                        @if($purchase->received_at)
                            on {{ $purchase->received_at->format('M d, Y h:i A') }}
                        @endif.
                        Stock ledger entries are active and traceable.
                    </div>
                </div>
            </div>
            <a href="{{ route('stock-movements.index') }}" class="btn btn-sm btn-outline-success">
                <i class="bi bi-journal-text me-1"></i> View Stock Ledger
            </a>
        </div>
    @else
        <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center justify-content-between p-3 mb-4 rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-warning text-dark rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="bi bi-clock-history fs-4"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-warning-emphasis">Draft Purchase (Inventory Not Altered)</h6>
                    <div class="small text-warning-emphasis opacity-75">
                        This purchase is currently in Draft state. Batches and stock ledger have NOT been modified. Click "Receive Goods" to post into sellable inventory.
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- OVERVIEW CARDS -->
    <div class="row g-3 mb-4">
        <!-- Supplier Card -->
        <div class="col-md-4">
            <div class="card-variant-d p-3 h-100">
                <div class="text-muted small fw-semibold text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">Supplier Profile</div>
                <h5 class="fw-bold mb-1 text-body">
                    <a href="{{ route('suppliers.show', $purchase->supplier) }}" class="text-decoration-none text-body">
                        {{ $purchase->supplier->company_name }}
                    </a>
                </h5>
                <div class="small text-muted font-monospace mb-2">{{ $purchase->supplier->supplier_code }}</div>
                <div class="small text-muted mb-1"><i class="bi bi-person me-1"></i> {{ $purchase->supplier->contact_person ?? 'No contact person' }}</div>
                <div class="small text-muted mb-1"><i class="bi bi-telephone me-1"></i> {{ $purchase->supplier->phone }}</div>
                <div class="small text-muted"><i class="bi bi-envelope me-1"></i> {{ $purchase->supplier->email ?? 'No email' }}</div>
            </div>
        </div>

        <!-- Procurement Details Card -->
        <div class="col-md-4">
            <div class="card-variant-d p-3 h-100">
                <div class="text-muted small fw-semibold text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">Invoice &amp; Audit Info</div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Purchase Date:</span>
                    <span class="fw-semibold text-body">{{ $purchase->purchase_date->format('M d, Y') }}</span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Supplier Invoice:</span>
                    <span class="font-monospace text-body">{{ $purchase->invoice_number ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Created By:</span>
                    <span class="text-body">{{ $purchase->creator->name ?? 'System' }}</span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Created At:</span>
                    <span class="text-body">{{ $purchase->created_at->format('M d, Y H:i') }}</span>
                </div>
                @if($purchase->received_at)
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Received At:</span>
                        <span class="text-success fw-semibold">{{ $purchase->received_at->format('M d, Y H:i') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Financial Summary Card -->
        <div class="col-md-4">
            <div class="card-variant-d p-3 h-100">
                <div class="text-muted small fw-semibold text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.05em;">Financial Balance</div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Subtotal:</span>
                    <span class="font-monospace text-body">${{ number_format($purchase->subtotal, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Discount / Tax / Freight:</span>
                    <span class="font-monospace text-body">
                        -${{ number_format($purchase->discount_amount, 2) }} / +${{ number_format($purchase->tax_amount, 2) }} / +${{ number_format($purchase->shipping_cost, 2) }}
                    </span>
                </div>
                <div class="d-flex justify-content-between py-1 border-top border-bottom my-1">
                    <span class="fw-bold text-body">Grand Total:</span>
                    <span class="fw-bold font-monospace fs-5 text-primary">${{ number_format($purchase->grand_total, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between small text-success">
                    <span>Paid Amount:</span>
                    <span class="font-monospace fw-semibold">${{ number_format($purchase->paid_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between small {{ $purchase->due_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                    <span>Outstanding Due:</span>
                    <span class="font-monospace">${{ number_format($purchase->due_amount, 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- MEDICINE ITEMS TABLE -->
    <div class="card-variant-d p-0 overflow-hidden mb-4">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-body d-flex align-items-center gap-2">
                <i class="bi bi-capsule text-primary"></i> Received Medicine Items &amp; Batch Traceability
            </h5>
            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1 font-monospace">
                {{ $purchase->items->count() }} {{ Str::plural('item', $purchase->items->count()) }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-3 py-3">Medicine</th>
                        <th class="py-3">Batch Number</th>
                        <th class="py-3 text-center">Expiry Date</th>
                        <th class="py-3">Unit</th>
                        <th class="py-3 text-end">Quantity</th>
                        <th class="py-3 text-end">Free Qty</th>
                        <th class="py-3 text-end">Base Qty</th>
                        <th class="py-3 text-end">Unit Cost</th>
                        <th class="py-3 text-end">Selling Price</th>
                        <th class="py-3 text-end">MRP</th>
                        <th class="py-3 text-end">Disc</th>
                        <th class="py-3 text-end">Tax</th>
                        <th class="pe-3 py-3 text-end">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchase->items as $item)
                        @php
                            $today = \Carbon\Carbon::today();
                            $expDate = \Carbon\Carbon::parse($item->expiry_date)->startOfDay();
                            $daysLeft = $today->diffInDays($expDate, false);
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold text-body">
                                    <a href="{{ route('medicines.show', $item->medicine) }}" class="text-decoration-none text-body">
                                        {{ $item->medicine->name }}
                                    </a>
                                </div>
                                <div class="small text-muted">
                                    {{ $item->medicine->generic->name ?? 'No Generic' }} • {{ $item->medicine->strength ?? '' }}
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary font-monospace px-2 py-1">
                                    {{ $item->batch_number }}
                                </span>
                                @if($item->batch_id)
                                    <span class="badge bg-success-subtle text-success small ms-1" title="Batch linked in DB">#{{ $item->batch_id }}</span>
                                @endif
                                @if($item->manufacturing_date)
                                    <div class="small text-muted font-monospace" style="font-size: 0.7rem;">Mfg: {{ $item->manufacturing_date->format('M Y') }}</div>
                                @endif
                            </td>
                            <td class="text-center font-monospace">
                                @if($daysLeft <= 0)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">
                                        <i class="bi bi-x-octagon me-1"></i>{{ $item->expiry_date->format('Y-m-d') }} (Expired)
                                    </span>
                                @elseif($daysLeft <= 90)
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1">
                                        <i class="bi bi-exclamation-triangle me-1"></i>{{ $item->expiry_date->format('Y-m-d') }} ({{ $daysLeft }}d)
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">
                                        <i class="bi bi-check2 me-1"></i>{{ $item->expiry_date->format('Y-m-d') }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $item->unit->name ?? 'Unit' }}</span>
                            </td>
                            <td class="text-end font-monospace fw-bold">{{ number_format($item->quantity, 2) }}</td>
                            <td class="text-end font-monospace text-muted">
                                @if($item->free_quantity > 0)
                                    <span class="badge bg-info-subtle text-info">+{{ number_format($item->free_quantity, 2) }}</span>
                                @else
                                    0.00
                                @endif
                            </td>
                            <td class="text-end font-monospace text-primary fw-semibold">
                                {{ number_format($item->base_quantity, 2) }}
                                <span class="small text-muted">{{ $item->medicine->baseUnit->name ?? '' }}</span>
                            </td>
                            <td class="text-end font-monospace">${{ number_format($item->unit_cost, 2) }}</td>
                            <td class="text-end font-monospace text-muted">${{ number_format($item->selling_price, 2) }}</td>
                            <td class="text-end font-monospace text-muted">{{ $item->mrp ? '$' . number_format($item->mrp, 2) : '—' }}</td>
                            <td class="text-end font-monospace text-muted">
                                @if($item->discount_amount > 0)
                                    <span class="text-danger">-${{ number_format($item->discount_amount, 2) }}</span>
                                @else
                                    $0.00
                                @endif
                            </td>
                            <td class="text-end font-monospace text-muted">${{ number_format($item->tax_amount, 2) }}</td>
                            <td class="pe-3 text-end font-monospace fw-bold text-body">${{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="4" class="ps-3 fw-bold text-end">Items Subtotal:</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($purchase->items->sum('quantity'), 2) }}</td>
                        <td class="text-end font-monospace">{{ number_format($purchase->items->sum('free_quantity'), 2) }}</td>
                        <td class="text-end font-monospace fw-bold text-primary">{{ number_format($purchase->items->sum('base_quantity'), 2) }}</td>
                        <td colspan="5"></td>
                        <td class="pe-3 text-end font-monospace fw-bold">${{ number_format($purchase->subtotal, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- PAYMENT HISTORY -->
    <div class="card-variant-d p-0 overflow-hidden mb-5">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-body d-flex align-items-center gap-2">
                <i class="bi bi-wallet2 text-success"></i> Payment History &amp; Settlements
            </h5>
            @if($purchase->isReceived() && $purchase->due_amount > 0 && auth()->user()->hasPermission('suppliers.payment'))
                <button type="button" class="btn btn-sm btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#paymentModal">
                    <i class="bi bi-plus-lg me-1"></i> Record Payment
                </button>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-3 py-3">Payment #</th>
                        <th class="py-3">Date</th>
                        <th class="py-3">Payment Method</th>
                        <th class="py-3">Paid From Account</th>
                        <th class="py-3">Reference / Slip</th>
                        <th class="py-3 text-end">Amount</th>
                        <th class="py-3">Processed By</th>
                        <th class="pe-3 py-3">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchase->payments as $pay)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">{{ $pay->payment_number }}</td>
                            <td>{{ $pay->payment_date->format('M d, Y h:i A') }}</td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary font-monospace">
                                    {{ $pay->paymentMethod->name ?? 'Method' }}
                                </span>
                            </td>
                            <td>{{ $pay->account->name ?? 'General Drawer' }}</td>
                            <td class="font-monospace text-muted">{{ $pay->reference_no ?? '—' }}</td>
                            <td class="text-end font-monospace fw-bold text-success">${{ number_format($pay->amount, 2) }}</td>
                            <td>{{ $pay->payer->name ?? 'System' }}</td>
                            <td class="pe-3 text-muted small">{{ $pay->notes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-cash-stack fs-4 d-block mb-1 opacity-50"></i>
                                No disbursements recorded for this purchase yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- RECEIVE CONFIRMATION MODAL (For Draft Purchases) -->
@if($purchase->isDraft())
<div class="modal fade" id="receiveModal" tabindex="-1" aria-labelledby="receiveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <form action="{{ route('purchases.receive', $purchase) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="receiveModalLabel">
                        <i class="bi bi-box-seam me-2 text-success"></i>Receive Purchase Goods
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 shadow-sm small mb-3">
                        <i class="bi bi-info-circle me-1"></i> This action will atomically update inventory batches, log stock movements in the ledger, and create the supplier payable of <strong>${{ number_format($purchase->grand_total, 2) }}</strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Optional Initial Payment ($)</label>
                        <input type="number" step="0.01" min="0" max="{{ $purchase->grand_total }}" name="amount" class="form-control font-monospace" placeholder="0.00" value="0.00">
                        <div class="form-text" style="font-size: 0.75rem;">Leave 0.00 to mark fully due, or enter amount to disburse now.</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Method</label>
                            <select name="payment_method_id" class="form-select form-select-sm">
                                @foreach($paymentMethods as $pm)
                                    <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">From Account</label>
                            <select name="account_id" class="form-select form-select-sm">
                                <option value="">Select Account...</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} (${{ number_format($acc->current_balance, 2) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Reference #</label>
                        <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="Check, TRx, or voucher #">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i> Confirm &amp; Receive
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- MAKE PAYMENT MODAL (For Received Purchases with outstanding due) -->
@if($purchase->isReceived() && $purchase->due_amount > 0)
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <form action="{{ route('supplier-payments.store') }}" method="POST">
                @csrf
                <input type="hidden" name="supplier_id" value="{{ $purchase->supplier_id }}">
                <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="paymentModalLabel">
                        <i class="bi bi-cash me-2 text-primary"></i>Record Supplier Payment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-between p-2 mb-3 bg-light rounded-2 font-monospace">
                        <span class="text-muted">Outstanding Due:</span>
                        <span class="fw-bold text-danger">${{ number_format($purchase->due_amount, 2) }}</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Amount to Pay ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" max="{{ $purchase->due_amount }}" name="amount" class="form-control font-monospace" value="{{ number_format($purchase->due_amount, 2, '.', '') }}" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method_id" class="form-select form-select-sm" required>
                                @foreach($paymentMethods as $pm)
                                    <option value="{{ $pm->id }}">{{ $pm->name }} ({{ ucfirst($pm->type) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Disbursed From Account</label>
                            <select name="account_id" class="form-select form-select-sm">
                                <option value="">Select Account...</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} (${{ number_format($acc->current_balance, 2) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" name="payment_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Transaction Reference / Voucher #</label>
                        <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="Check #, TRx ID, Slip #">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Settlement notes...">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i> Disburse Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
