@extends('layouts.app')

@section('title', 'Create Purchase Return')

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
                    <li class="breadcrumb-item active" aria-current="page">Create Return</li>
                </ol>
            </nav>
            <h2 class="h4 fw-bold mb-0 text-dark">
                <i class="bi bi-truck-flatbed text-primary me-2"></i>Create Supplier Purchase Return
            </h2>
            <p class="text-muted small mb-0">Select an authentic received purchase to return medicines, deduct exact batch stock, and adjust payables</p>
        </div>
        <div>
            <a href="{{ route('returns.purchases.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Returns
            </a>
        </div>
    </div>

    <!-- Purchase Search / Selection Card -->
    @if(!$purchase)
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center bg-white">
                <div class="avatar-lg bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                    <i class="bi bi-cart-check fs-2"></i>
                </div>
                <h4 class="fw-bold mb-2">Find Received Purchase</h4>
                <p class="text-muted small mb-4">Supplier returns must be linked to an authentic goods receipt to ensure exact batch deduction.</p>

                <form method="GET" action="{{ route('returns.purchases.create') }}" class="d-flex gap-2">
                    <input type="text" name="purchase_number" class="form-control form-control-lg bg-light" placeholder="e.g. PUR-20260925-00001" required autofocus>
                    <button type="submit" class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-search me-1"></i> Lookup
                    </button>
                </form>

                <div class="mt-4 pt-3 border-top text-start">
                    <span class="small fw-bold text-muted text-uppercase d-block mb-2">Or select from recent purchases:</span>
                    <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-card-list me-1"></i> Browse Purchases List
                    </a>
                </div>
            </div>
        </div>
    </div>
    @else

    <form method="POST" action="{{ route('returns.purchases.store') }}" id="purchaseReturnForm">
        @csrf
        <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

        <!-- Original Purchase Header Context Card -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
            <div class="card-header bg-light border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary rounded-pill px-3 py-2 fs-6">
                        <i class="bi bi-cart-check me-1"></i> {{ $purchase->purchase_number }}
                    </span>
                    <span class="text-muted small">Date: {{ $purchase->purchase_date->format('M d, Y') }}</span>
                    @if($purchase->invoice_number)
                        <span class="badge bg-light text-dark border">Inv: {{ $purchase->invoice_number }}</span>
                    @endif
                </div>
                <div>
                    <a href="{{ route('returns.purchases.create') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-repeat me-1"></i> Change Purchase
                    </a>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <span class="text-muted small d-block">Supplier</span>
                        <strong class="text-dark fs-6">{{ $purchase->supplier->company_name }}</strong>
                        <small class="text-muted d-block">{{ $purchase->supplier->phone }} | Due: ৳{{ number_format($purchase->supplier->outstanding_due, 2) }}</small>
                    </div>
                    <div class="col-md-2">
                        <span class="text-muted small d-block">Purchase Total</span>
                        <span class="fw-bold text-dark fs-6">৳{{ number_format($purchase->grand_total, 2) }}</span>
                    </div>
                    <div class="col-md-2">
                        <span class="text-muted small d-block">Amount Paid</span>
                        <span class="fw-bold text-success fs-6">৳{{ number_format($purchase->paid_amount, 2) }}</span>
                    </div>
                    <div class="col-md-2">
                        <span class="text-muted small d-block">Outstanding Due</span>
                        <span class="fw-bold fs-6 {{ $purchase->due_amount > 0 ? 'text-danger' : 'text-muted' }}">
                            ৳{{ number_format($purchase->due_amount, 2) }}
                        </span>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted small d-block">Received By</span>
                        <span class="fw-semibold text-dark">{{ $purchase->receiver->name ?? $purchase->creator->name ?? 'Staff' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items Table Card -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-box-seam me-2 text-primary"></i>Items &amp; Available Batch Stock
                </h5>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnReturnAllPurchases">
                    <i class="bi bi-check2-all me-1"></i> Return Maximum Available
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="purchaseReturnTable">
                        <thead class="table-light small text-muted text-uppercase">
                            <tr>
                                <th class="ps-4" style="width: 28%;">Medicine / Exact Batch</th>
                                <th class="text-center" style="width: 10%;">Purchased Qty</th>
                                <th class="text-center" style="width: 10%;">Already Returned</th>
                                <th class="text-center" style="width: 12%;">Current Batch Stock</th>
                                <th class="text-center" style="width: 13%;">Return Qty (Paid)</th>
                                <th class="text-center" style="width: 13%;">Return Qty (Free)</th>
                                <th class="text-end pe-4" style="width: 14%;">Return Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($returnableData['items'] as $index => $item)
                            <tr class="item-row {{ $item['effective_returnable'] <= 0 && $item['remaining_returnable_free'] <= 0 ? 'opacity-50 table-light' : '' }}" data-index="{{ $index }}">
                                <td class="ps-4">
                                    <input type="hidden" name="items[{{ $index }}][purchase_item_id]" value="{{ $item['purchase_item_id'] }}">
                                    <div class="fw-bold text-dark">{{ $item['medicine_name'] }}</div>
                                    <small class="text-muted d-block">{{ $item['generic_name'] }}</small>
                                    <div class="d-flex align-items-center gap-1 mt-1">
                                        <span class="badge bg-secondary-subtle text-secondary small">Batch: {{ $item['batch_number'] }}</span>
                                        <span class="badge bg-light text-muted border small">Exp: {{ $item['expiry_date'] }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="fw-semibold">{{ number_format($item['purchased_quantity'], 1) }}</span>
                                    <small class="text-muted d-block">{{ $item['unit_name'] }}</small>
                                    @if($item['free_quantity'] > 0)
                                        <small class="badge bg-success-subtle text-success d-block">+{{ number_format($item['free_quantity'], 1) }} Free</small>
                                    @endif
                                </td>
                                <td class="text-center text-muted">
                                    {{ number_format($item['already_returned'], 1) }}
                                    @if($item['already_returned_free'] > 0)
                                        <small class="text-muted d-block">({{ number_format($item['already_returned_free'], 1) }} Free)</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $item['current_batch_stock'] > 0 ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger' }} fs-6 px-2 py-1">
                                        {{ number_format($item['current_batch_stock'], 1) }} Base
                                    </span>
                                    @if($item['effective_returnable'] < $item['remaining_returnable_paid'])
                                        <small class="text-danger d-block fw-semibold" style="font-size: 10px;">Stock depleted elsewhere</small>
                                    @endif
                                </td>
                                <td>
                                    <input type="number" 
                                           name="items[{{ $index }}][quantity]" 
                                           class="form-control text-center fw-bold return-paid-qty-input" 
                                           step="0.01" 
                                           min="0" 
                                           max="{{ $item['effective_returnable'] }}" 
                                           value="0"
                                           data-unit-cost="{{ $item['unit_cost'] }}"
                                           data-purchased-qty="{{ $item['purchased_quantity'] }}"
                                           data-discount="{{ $item['discount_amount'] }}"
                                           data-tax="{{ $item['tax_amount'] }}"
                                           {{ $item['effective_returnable'] <= 0 ? 'disabled' : '' }}>
                                    <small class="text-muted d-block text-center mt-1">Max: {{ $item['effective_returnable'] }}</small>
                                </td>
                                <td>
                                    <input type="number" 
                                           name="items[{{ $index }}][free_quantity]" 
                                           class="form-control text-center return-free-qty-input" 
                                           step="0.01" 
                                           min="0" 
                                           max="{{ $item['remaining_returnable_free'] }}" 
                                           value="0"
                                           {{ $item['remaining_returnable_free'] <= 0 ? 'disabled' : '' }}>
                                    <small class="text-muted d-block text-center mt-1">Max: {{ $item['remaining_returnable_free'] }} Free</small>
                                </td>
                                <td class="text-end pe-4">
                                    <span class="fw-bold text-dark line-value-display">৳0.00</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Settlement & Refund Card -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="bi bi-chat-left-text me-2 text-primary"></i>Return Details
                    </h5>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes / Return Challan #</label>
                        <textarea name="notes" class="form-control bg-light" rows="3" placeholder="Enter return challan number or reason for return to supplier..."></textarea>
                    </div>

                    <!-- Immediate Supplier Refund Option -->
                    <div class="p-3 bg-light rounded-3 mt-3">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="refund_received" value="1" id="chkSupplierRefund">
                            <label class="form-check-label fw-bold text-dark" for="chkSupplierRefund">
                                Supplier Refund Money Received Immediately
                            </label>
                        </div>
                        <small class="text-muted d-block mb-3">If supplier provided cash or bank credit right now for the excess balance.</small>

                        <div id="supplierRefundTender" style="display: none;">
                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Payment Method</label>
                                    <select name="payment_method_id" class="form-select bg-white">
                                        @foreach($paymentMethods as $m)
                                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Deposit Account</label>
                                    <select name="account_id" class="form-select bg-white">
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }} (৳{{ number_format($acc->current_balance, 2) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Ref / Slip #</label>
                                    <input type="text" name="reference_number" class="form-control bg-white" placeholder="Check/Trx #">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Notes</label>
                                    <input type="text" name="refund_notes" class="form-control bg-white" placeholder="Received at counter">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="bi bi-calculator me-2 text-primary"></i>Financial Impact Summary
                    </h5>

                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Total Return Value</span>
                            <span class="fw-bold fs-5 text-dark" id="displayTotalReturnValue">৳0.00</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-light rounded-3 px-3 my-2">
                            <div>
                                <span class="fw-bold text-primary">1. Supplier Payable Reduction</span>
                                <small class="text-muted d-block">Offsets what pharmacy owes on this purchase</small>
                            </div>
                            <span class="fw-bold text-primary fs-6" id="displayDueReduction">৳0.00</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-danger-subtle rounded-3 px-3">
                            <div>
                                <span class="fw-bold text-danger">2. Supplier Refund Receivable</span>
                                <small class="text-muted d-block">Amount supplier owes pharmacy (credit/cash)</small>
                            </div>
                            <span class="fw-bold text-danger fs-5" id="displaySupplierRefund">৳0.00</span>
                        </li>
                    </ul>

                    <div class="mt-auto pt-3">
                        <button type="submit" class="btn btn-primary btn-lg w-100 shadow-sm" id="btnSubmitPurchaseReturn" disabled>
                            <i class="bi bi-check-circle me-1"></i> Finalize Purchase Return
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const purchaseDue = {{ $purchase ? (float)$purchase->due_amount : 0 }};
    const paidInputs = document.querySelectorAll('.return-paid-qty-input');
    const freeInputs = document.querySelectorAll('.return-free-qty-input');
    const btnAll = document.getElementById('btnReturnAllPurchases');
    const btnSubmit = document.getElementById('btnSubmitPurchaseReturn');
    const chkRefund = document.getElementById('chkSupplierRefund');
    const refundTender = document.getElementById('supplierRefundTender');

    function calculatePurchaseReturn() {
        let totalReturnVal = 0;
        let totalItemsReturning = 0;

        paidInputs.forEach(input => {
            const row = input.closest('tr');
            const qty = parseFloat(input.value) || 0;
            const purchasedQty = parseFloat(input.dataset.purchasedQty) || 1;
            const unitCost = parseFloat(input.dataset.unitCost) || 0;
            const discount = parseFloat(input.dataset.discount) || 0;
            const tax = parseFloat(input.dataset.tax) || 0;

            if (qty > 0) {
                totalItemsReturning += qty;
                const ratio = qty / purchasedQty;
                const lineCost = qty * unitCost;
                const lineDisc = ratio * discount;
                const lineTax = ratio * tax;
                const lineNet = lineCost - lineDisc + lineTax;

                totalReturnVal += lineNet;
                row.querySelector('.line-value-display').textContent = '৳' + lineNet.toFixed(2);
            } else {
                row.querySelector('.line-value-display').textContent = '৳0.00';
            }
        });

        freeInputs.forEach(input => {
            const freeQty = parseFloat(input.value) || 0;
            if (freeQty > 0) {
                totalItemsReturning += freeQty;
            }
        });

        totalReturnVal = Math.max(0, totalReturnVal);

        let dueReduction = 0;
        let refundReceivable = 0;

        if (purchaseDue > 0) {
            dueReduction = Math.min(purchaseDue, totalReturnVal);
            refundReceivable = Math.max(0, totalReturnVal - dueReduction);
        } else {
            dueReduction = 0;
            refundReceivable = totalReturnVal;
        }

        document.getElementById('displayTotalReturnValue').textContent = '৳' + totalReturnVal.toFixed(2);
        document.getElementById('displayDueReduction').textContent = '-৳' + dueReduction.toFixed(2);
        document.getElementById('displaySupplierRefund').textContent = '৳' + refundReceivable.toFixed(2);

        if (totalItemsReturning > 0 && btnSubmit) {
            btnSubmit.removeAttribute('disabled');
        } else if (btnSubmit) {
            btnSubmit.setAttribute('disabled', 'disabled');
        }
    }

    paidInputs.forEach(input => {
        input.addEventListener('input', function () {
            const max = parseFloat(this.getAttribute('max')) || 0;
            let val = parseFloat(this.value) || 0;
            if (val > max) {
                this.value = max;
            } else if (val < 0) {
                this.value = 0;
            }
            calculatePurchaseReturn();
        });
    });

    freeInputs.forEach(input => {
        input.addEventListener('input', function () {
            const max = parseFloat(this.getAttribute('max')) || 0;
            let val = parseFloat(this.value) || 0;
            if (val > max) {
                this.value = max;
            } else if (val < 0) {
                this.value = 0;
            }
            calculatePurchaseReturn();
        });
    });

    if (btnAll) {
        btnAll.addEventListener('click', function () {
            paidInputs.forEach(input => {
                const max = parseFloat(input.getAttribute('max')) || 0;
                input.value = max;
            });
            freeInputs.forEach(input => {
                const max = parseFloat(input.getAttribute('max')) || 0;
                input.value = max;
            });
            calculatePurchaseReturn();
        });
    }

    if (chkRefund) {
        chkRefund.addEventListener('change', function () {
            refundTender.style.display = this.checked ? 'block' : 'none';
        });
    }

    calculatePurchaseReturn();
});
</script>
@endpush
@endsection
