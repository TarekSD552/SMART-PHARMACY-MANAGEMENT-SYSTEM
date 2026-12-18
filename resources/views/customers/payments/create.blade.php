@extends('layouts.app')

@section('title', 'Collect Customer Due Payment')

@section('content')
<div class="container-fluid px-0">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <!-- PAGE HEADER -->
            <div class="d-flex align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-1 small">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none">Customers</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('customer-payments.index') }}" class="text-decoration-none">Collections</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Record Payment</li>
                        </ol>
                    </nav>
                    <h1 class="h3 fw-bold mb-0 text-body">Collect Customer Due Payment</h1>
                </div>
            </div>

            <!-- PAYMENT FORM CARD -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-transparent py-3 px-4 border-bottom">
                    <h5 class="card-title fw-bold mb-0 text-body">
                        <i class="bi bi-cash-stack text-success me-1"></i> Due Settlement Voucher
                    </h5>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger small py-2 px-3 mb-3">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('customer-payments.store') }}" method="POST">
                        @csrf

                        <!-- 1. Customer Selection -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-body">Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" id="customerSelect" class="form-select" required>
                                <option value="">-- Choose Customer --</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}"
                                            data-due="{{ $c->outstanding_due }}"
                                            data-limit="{{ $c->credit_limit }}"
                                            {{ (old('customer_id', $customer?->id) == $c->id) ? 'selected' : '' }}>
                                        {{ $c->name }} ({{ $c->phone }}) &mdash; Outstanding Due: ৳{{ number_format($c->outstanding_due, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Customer Due Balance Highlight -->
                        <div id="customerBalanceBanner" class="p-3 rounded-3 bg-body-tertiary border mb-3" style="display: none;">
                            <div class="row g-2 text-center">
                                <div class="col-6">
                                    <div class="text-muted small">Total Outstanding Due</div>
                                    <div class="h4 fw-bold text-danger mb-0" id="displayDue">৳0.00</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted small">Credit Limit</div>
                                    <div class="h4 fw-bold text-primary mb-0" id="displayLimit">৳0.00</div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Linked Sale Invoice (Optional) -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-body">Apply Against Specific Sale Invoice (Optional)</label>
                            <select name="sale_id" id="saleSelect" class="form-select form-select-sm">
                                <option value="">-- General Customer Receivable Settlement --</option>
                                @foreach($unpaidSales as $us)
                                    <option value="{{ $us->id }}"
                                            data-due="{{ $us->due_amount }}"
                                            {{ (old('sale_id', $sale?->id) == $us->id) ? 'selected' : '' }}>
                                        Invoice #{{ $us->invoice_number }} &mdash; Total: ৳{{ number_format($us->grand_total, 2) }}, Due: ৳{{ number_format($us->due_amount, 2) }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small">If omitted, payment settles against the customer's general outstanding due.</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <!-- 3. Payment Method -->
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-body">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method_id" id="paymentMethodSelect" class="form-select" required>
                                    @foreach($paymentMethods as $pm)
                                        <option value="{{ $pm->id }}"
                                                data-account="{{ $pm->account_id }}"
                                                {{ old('payment_method_id') == $pm->id ? 'selected' : '' }}>
                                            {{ $pm->name }} ({{ ucfirst($pm->type) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 4. Receiving Account Vault -->
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-body">Deposit Account</label>
                                <select name="account_id" id="accountSelect" class="form-select">
                                    <option value="">-- Account Linked to Payment Method --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (Balance: ৳{{ number_format($acc->current_balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <!-- 5. Payment Amount -->
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-body">Amount to Collect (৳) <span class="text-danger">*</span></label>
                                <input type="number"
                                       name="amount"
                                       id="amountInput"
                                       class="form-control form-control-lg fw-bold text-success"
                                       placeholder="0.00"
                                       min="0.01"
                                       step="any"
                                       value="{{ old('amount', $sale?->due_amount ?? $customer?->outstanding_due) }}"
                                       required>
                                <div class="form-text small">Over-collection beyond outstanding due is strictly prohibited.</div>
                            </div>

                            <!-- 6. Payment Date -->
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-body">Payment Date</label>
                                <input type="date"
                                       name="payment_date"
                                       class="form-control"
                                       value="{{ old('payment_date', date('Y-m-d')) }}">
                            </div>
                        </div>

                        <!-- 7. Reference Number -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-body">Transaction / Cheque / Bank Reference</label>
                            <input type="text"
                                   name="reference_no"
                                   class="form-control form-control-sm"
                                   placeholder="e.g. bKash TrxID, Bank Cheque #..."
                                   value="{{ old('reference_no') }}">
                        </div>

                        <!-- 8. Notes -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-body">Notes / Remarks</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Optional collection note...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2 border-top pt-3">
                            <a href="{{ route('customer-payments.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success fw-bold px-4">
                                <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Disburse Receipt
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const custSelect = document.getElementById('customerSelect');
    const banner = document.getElementById('customerBalanceBanner');
    const displayDue = document.getElementById('displayDue');
    const displayLimit = document.getElementById('displayLimit');
    const amountInput = document.getElementById('amountInput');
    const saleSelect = document.getElementById('saleSelect');

    function updateCustomerBanner() {
        const opt = custSelect.options[custSelect.selectedIndex];
        if (opt && opt.value) {
            const due = parseFloat(opt.dataset.due) || 0;
            const limit = parseFloat(opt.dataset.limit) || 0;
            displayDue.textContent = `৳${due.toFixed(2)}`;
            displayLimit.textContent = `৳${limit.toFixed(2)}`;
            banner.style.display = 'block';

            if (!amountInput.value || parseFloat(amountInput.value) <= 0) {
                amountInput.value = due.toFixed(2);
            }
        } else {
            banner.style.display = 'none';
        }
    }

    custSelect.addEventListener('change', updateCustomerBanner);
    updateCustomerBanner();

    saleSelect.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt && opt.value) {
            const saleDue = parseFloat(opt.dataset.due) || 0;
            amountInput.value = saleDue.toFixed(2);
        }
    });
});
</script>
@endsection
