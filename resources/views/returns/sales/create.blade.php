@extends('layouts.app')

@section('title', 'Create Sales Return')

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
                    <li class="breadcrumb-item active" aria-current="page">Create Return</li>
                </ol>
            </nav>
            <h2 class="h4 fw-bold mb-0 text-dark">
                <i class="bi bi-person-x text-danger me-2"></i>Create Customer Sales Return
            </h2>
            <p class="text-muted small mb-0">Select an original completed invoice to return medicines, restore stock, and settle refunds</p>
        </div>
        <div>
            <a href="{{ route('returns.sales.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Returns
            </a>
        </div>
    </div>

    <!-- Invoice Search / Selection Card -->
    @if(!$sale)
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                <div class="avatar-lg bg-danger-subtle text-danger rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                    <i class="bi bi-receipt fs-2"></i>
                </div>
                <h4 class="fw-bold mb-2">Find Original Sales Invoice</h4>
                <p class="text-muted small mb-4">Returns must always be linked to an authentic completed sale to maintain audit integrity.</p>

                <form method="GET" action="{{ route('returns.sales.create') }}" class="d-flex gap-2">
                    <input type="text" name="invoice_number" class="form-control form-control-lg bg-light" placeholder="e.g. INV-20260925-00001" required autofocus>
                    <button type="submit" class="btn btn-danger btn-lg px-4">
                        <i class="bi bi-search me-1"></i> Lookup
                    </button>
                </form>

                <div class="mt-4 pt-3 border-top text-start">
                    <span class="small fw-bold text-muted text-uppercase d-block mb-2">Or select from recent sales:</span>
                    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-card-list me-1"></i> Browse Sales List
                    </a>
                </div>
            </div>
        </div>
    </div>
    @else

    <form method="POST" action="{{ route('returns.sales.store') }}" id="salesReturnForm">
        @csrf
        <input type="hidden" name="sale_id" value="{{ $sale->id }}">

        <!-- Original Sale Header Context Card -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
            <div class="card-header bg-light border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-danger rounded-pill px-3 py-2 fs-6">
                        <i class="bi bi-receipt me-1"></i> {{ $sale->invoice_number }}
                    </span>
                    <span class="text-muted small">Date: {{ $sale->sale_date->format('M d, Y h:i A') }}</span>
                </div>
                <div>
                    <a href="{{ route('returns.sales.create') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-repeat me-1"></i> Change Invoice
                    </a>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <span class="text-muted small d-block">Customer</span>
                        <strong class="text-dark fs-6">{{ $sale->customer->name ?? 'Walk-in Customer' }}</strong>
                        @if($sale->customer)
                            <small class="text-muted d-block">{{ $sale->customer->phone }} | Balance: ৳{{ number_format($sale->customer->outstanding_due, 2) }}</small>
                        @endif
                    </div>
                    <div class="col-md-2">
                        <span class="text-muted small d-block">Cashier</span>
                        <span class="fw-semibold text-dark">{{ $sale->cashier->name ?? 'N/A' }}</span>
                    </div>
                    <div class="col-md-2">
                        <span class="text-muted small d-block">Invoice Total</span>
                        <span class="fw-bold text-dark fs-6">৳{{ number_format($sale->grand_total, 2) }}</span>
                    </div>
                    <div class="col-md-2">
                        <span class="text-muted small d-block">Amount Paid</span>
                        <span class="fw-bold text-success fs-6">৳{{ number_format($sale->paid_amount, 2) }}</span>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted small d-block">Outstanding Due</span>
                        <span class="fw-bold fs-6 {{ $sale->due_amount > 0 ? 'text-danger' : 'text-muted' }}">
                            ৳{{ number_format($sale->due_amount, 2) }}
                        </span>
                        @if($sale->due_amount > 0)
                            <small class="badge bg-warning-subtle text-warning ms-1">Has Receivable</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Return Items Table Card -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-box-seam me-2 text-danger"></i>Select Medicines &amp; Return Quantities
                </h5>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btnReturnAll">
                    <i class="bi bi-check2-all me-1"></i> Return All Eligible
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="returnItemsTable">
                        <thead class="table-light small text-muted text-uppercase">
                            <tr>
                                <th class="ps-4" style="width: 25%;">Medicine / Batch</th>
                                <th class="text-center" style="width: 10%;">Sold Qty</th>
                                <th class="text-center" style="width: 10%;">Already Returned</th>
                                <th class="text-center" style="width: 10%;">Returnable</th>
                                <th class="text-center" style="width: 15%;">Return Qty</th>
                                <th class="text-center" style="width: 15%;">Disposition</th>
                                <th class="text-end pe-4" style="width: 15%;">Refund Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($returnableData['items'] as $index => $item)
                            <tr class="item-row {{ $item['remaining_returnable'] <= 0 ? 'opacity-50 table-light' : '' }}" data-index="{{ $index }}">
                                <td class="ps-4">
                                    <input type="hidden" name="items[{{ $index }}][sale_item_id]" value="{{ $item['sale_item_id'] }}">
                                    <div class="fw-bold text-dark">{{ $item['medicine_name'] }}</div>
                                    <small class="text-muted d-block">{{ $item['generic_name'] }}</small>
                                    <div class="d-flex align-items-center gap-1 mt-1">
                                        <span class="badge bg-secondary-subtle text-secondary small">Batch: {{ $item['batch_number'] }}</span>
                                        <span class="badge {{ $item['is_expired'] ? 'bg-danger-subtle text-danger' : 'bg-light text-muted border' }} small">
                                            Exp: {{ $item['expiry_date'] }}
                                        </span>
                                        @if($item['is_expired'])
                                            <span class="badge bg-danger small" data-bs-toggle="tooltip" title="Expired batch cannot be restocked to sellable inventory">Expired</span>
                                        @endif
                                        @if($item['is_blocked'])
                                            <span class="badge bg-danger small">Blocked</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="fw-semibold">{{ number_format($item['sold_quantity'], 2) }}</span>
                                    <small class="text-muted d-block">{{ $item['unit_name'] }}</small>
                                </td>
                                <td class="text-center text-muted">
                                    {{ number_format($item['already_returned'], 2) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info-subtle text-info fs-6 px-2 py-1 remaining-qty" data-max="{{ $item['remaining_returnable'] }}">
                                        {{ number_format($item['remaining_returnable'], 2) }}
                                    </span>
                                </td>
                                <td>
                                    <input type="number" 
                                           name="items[{{ $index }}][return_quantity]" 
                                           class="form-control text-center fw-bold return-qty-input" 
                                           step="0.01" 
                                           min="0" 
                                           max="{{ $item['remaining_returnable'] }}" 
                                           value="0"
                                           data-unit-price="{{ $item['unit_price'] }}"
                                           data-sold-qty="{{ $item['sold_quantity'] }}"
                                           data-discount="{{ $item['discount_amount'] }}"
                                           data-tax="{{ $item['tax_amount'] }}"
                                           data-subtotal="{{ $item['subtotal'] }}"
                                           {{ $item['remaining_returnable'] <= 0 ? 'disabled' : '' }}>
                                </td>
                                <td>
                                    <select name="items[{{ $index }}][disposition]" class="form-select form-select-sm disposition-select">
                                        <option value="restock" {{ $item['is_expired'] || $item['is_blocked'] ? 'disabled' : 'selected' }}>
                                            Restock (Sellable)
                                        </option>
                                        <option value="damaged">Damaged (Loss)</option>
                                        <option value="expired" {{ $item['is_expired'] ? 'selected' : '' }}>Expired (Waste)</option>
                                        <option value="quarantine">Quarantine</option>
                                    </select>
                                </td>
                                <td class="text-end pe-4">
                                    <span class="fw-bold text-dark line-refund-display">৳0.00</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Financial Settlement & Refund Method Card -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="bi bi-chat-left-text me-2 text-primary"></i>Return Reason &amp; Comments
                    </h5>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Reason for Return <span class="text-danger">*</span></label>
                        <select name="reason" class="form-select bg-light" required>
                            <option value="Wrong Medicine Given">Wrong Medicine Dispensed</option>
                            <option value="Customer Changed Mind">Customer Changed Mind</option>
                            <option value="Damaged / Seal Broken">Damaged / Seal Broken</option>
                            <option value="Quality Concern">Quality Concern</option>
                            <option value="Doctor Changed Prescription">Doctor Changed Prescription</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Internal Notes / Verification</label>
                        <textarea name="notes" class="form-control bg-light" rows="3" placeholder="Enter any additional return verification notes..."></textarea>
                    </div>

                    <!-- Refund Tender Options (Visible if net cash refund is due) -->
                    <div id="refundTenderSection" class="pt-3 border-top" style="display: none;">
                        <h6 class="fw-bold text-danger mb-3">
                            <i class="bi bi-wallet2 me-1"></i> Cash / Digital Refund Disbursement
                        </h6>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Refund Method</label>
                                <select name="payment_method_id" class="form-select bg-light">
                                    @foreach($paymentMethods as $method)
                                        <option value="{{ $method->id }}">{{ $method->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Disbursing Account</label>
                                <select name="account_id" class="form-select bg-light">
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }} (৳{{ number_format($acc->current_balance, 2) }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Transaction Reference</label>
                                <input type="text" name="reference_number" class="form-control bg-light" placeholder="e.g. Trx ID / Receipt #">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Refund Notes</label>
                                <input type="text" name="refund_notes" class="form-control bg-light" placeholder="e.g. Paid cash at counter">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial Settlement Calculation Summary -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-4 bg-white">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="bi bi-calculator me-2 text-danger"></i>Return Financial Settlement
                    </h5>

                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Return Items Subtotal</span>
                            <span class="fw-semibold text-dark" id="displayReturnSubtotal">৳0.00</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Discount Adjustment (Reversed)</span>
                            <span class="text-danger fw-semibold" id="displayDiscountReversal">-৳0.00</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2">
                            <span class="text-muted">Tax Refund</span>
                            <span class="text-success fw-semibold" id="displayTaxRefund">+৳0.00</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2 border-top border-dark">
                            <span class="fw-bold fs-6">Net Return Value</span>
                            <span class="fw-bold fs-5 text-dark" id="displayNetReturn">৳0.00</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-light rounded-3 px-3 my-2">
                            <div>
                                <span class="fw-bold text-primary">1. Customer Due Offset</span>
                                <small class="text-muted d-block">Reduces customer's outstanding receivable</small>
                            </div>
                            <span class="fw-bold text-primary fs-6" id="displayDueOffset">৳0.00</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0 py-2 bg-danger-subtle rounded-3 px-3">
                            <div>
                                <span class="fw-bold text-danger">2. Refund Due to Customer</span>
                                <small class="text-muted d-block">Cash / digital money paid back to customer</small>
                            </div>
                            <span class="fw-bold text-danger fs-5" id="displayCashRefund">৳0.00</span>
                        </li>
                    </ul>

                    <div class="mt-auto pt-3">
                        <button type="submit" class="btn btn-danger btn-lg w-100 shadow-sm" id="btnSubmitReturn" disabled>
                            <i class="bi bi-check-circle me-1"></i> Finalize Sales Return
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
    const saleDue = {{ $sale ? (float)$sale->due_amount : 0 }};
    const qtyInputs = document.querySelectorAll('.return-qty-input');
    const btnReturnAll = document.getElementById('btnReturnAll');
    const btnSubmit = document.getElementById('btnSubmitReturn');
    const refundSection = document.getElementById('refundTenderSection');

    function calculateReturn() {
        let subtotal = 0;
        let discountReversal = 0;
        let taxRefund = 0;
        let totalItemsReturning = 0;

        qtyInputs.forEach(input => {
            const row = input.closest('tr');
            const qty = parseFloat(input.value) || 0;
            const soldQty = parseFloat(input.dataset.soldQty) || 1;
            const unitPrice = parseFloat(input.dataset.unitPrice) || 0;
            const discount = parseFloat(input.dataset.discount) || 0;
            const tax = parseFloat(input.dataset.tax) || 0;

            if (qty > 0) {
                totalItemsReturning += qty;
                const ratio = qty / soldQty;
                const lineSubtotal = qty * unitPrice;
                const lineDisc = ratio * discount;
                const lineTax = ratio * tax;
                const lineNet = lineSubtotal - lineDisc + lineTax;

                subtotal += lineSubtotal;
                discountReversal += lineDisc;
                taxRefund += lineTax;

                row.querySelector('.line-refund-display').textContent = '৳' + lineNet.toFixed(2);
            } else {
                row.querySelector('.line-refund-display').textContent = '৳0.00';
            }
        });

        const netReturn = Math.max(0, subtotal - discountReversal + taxRefund);

        // Due offset vs Cash refund rule (Req 22, 23, 24)
        let dueOffset = 0;
        let cashRefund = 0;

        if (saleDue > 0) {
            dueOffset = Math.min(saleDue, netReturn);
            cashRefund = Math.max(0, netReturn - dueOffset);
        } else {
            dueOffset = 0;
            cashRefund = netReturn;
        }

        document.getElementById('displayReturnSubtotal').textContent = '৳' + subtotal.toFixed(2);
        document.getElementById('displayDiscountReversal').textContent = '-৳' + discountReversal.toFixed(2);
        document.getElementById('displayTaxRefund').textContent = '+৳' + taxRefund.toFixed(2);
        document.getElementById('displayNetReturn').textContent = '৳' + netReturn.toFixed(2);
        document.getElementById('displayDueOffset').textContent = '-৳' + dueOffset.toFixed(2);
        document.getElementById('displayCashRefund').textContent = '৳' + cashRefund.toFixed(2);

        if (cashRefund > 0.01) {
            refundSection.style.display = 'block';
        } else {
            refundSection.style.display = 'none';
        }

        if (totalItemsReturning > 0 && btnSubmit) {
            btnSubmit.removeAttribute('disabled');
        } else if (btnSubmit) {
            btnSubmit.setAttribute('disabled', 'disabled');
        }
    }

    qtyInputs.forEach(input => {
        input.addEventListener('input', function () {
            const max = parseFloat(this.getAttribute('max')) || 0;
            let val = parseFloat(this.value) || 0;
            if (val > max) {
                this.value = max;
            } else if (val < 0) {
                this.value = 0;
            }
            calculateReturn();
        });
    });

    if (btnReturnAll) {
        btnReturnAll.addEventListener('click', function () {
            qtyInputs.forEach(input => {
                const max = parseFloat(input.getAttribute('max')) || 0;
                input.value = max;
            });
            calculateReturn();
        });
    }

    calculateReturn();
});
</script>
@endpush
@endsection
