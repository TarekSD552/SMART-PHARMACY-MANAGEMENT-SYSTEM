@extends('layouts.app')

@section('title', 'Record Supplier Payment')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('suppliers.index') }}" class="text-decoration-none">Suppliers</a></li>
                    @if($supplier)
                        <li class="breadcrumb-item"><a href="{{ route('suppliers.show', $supplier) }}" class="text-decoration-none">{{ $supplier->company_name }}</a></li>
                    @endif
                    <li class="breadcrumb-item active" aria-current="page">Disburse Payment</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1 text-body" style="letter-spacing: -0.025em;">Record Supplier Payment</h1>
            <p class="text-muted small mb-0">Disburse payable settlements against outstanding procurement invoices or vendor credit ledger.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($supplier)
                <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-pharmacy-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back to Supplier
                </a>
            @else
                <a href="{{ route('suppliers.index') }}" class="btn btn-pharmacy-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Supplier Directory
                </a>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <strong class="fw-semibold">Please correct the following errors:</strong>
            </div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 justify-content-center">
        <div class="col-lg-8">
            <div class="card-variant-d p-4">
                <form action="{{ route('supplier-payments.store') }}" method="POST">
                    @csrf

                    <!-- Supplier Selection -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Supplier Vendor <span class="text-danger">*</span></label>
                        <select name="supplier_id" id="supplierSelect" class="form-select" required onchange="window.location.href='{{ route('supplier-payments.create') }}?supplier_id=' + this.value">
                            <option value="">Select Supplier...</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ ($supplier && $supplier->id === $sup->id) ? 'selected' : '' }}>
                                    {{ $sup->company_name }} ({{ $sup->supplier_code }}) — Outstanding: ${{ number_format($sup->outstanding_due, 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if($supplier)
                        <div class="p-3 mb-3 bg-light rounded-3 border d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small">Total Outstanding Balance:</span>
                                <div class="h4 fw-bold mb-0 text-danger font-monospace">${{ number_format($supplier->outstanding_due, 2) }}</div>
                            </div>
                            <div class="text-end">
                                <span class="text-muted small">Total Purchases / Paid:</span>
                                <div class="font-monospace small">${{ number_format($supplier->total_purchases, 2) }} / <span class="text-success">${{ number_format($supplier->total_paid, 2) }}</span></div>
                            </div>
                        </div>

                        <!-- Specific Purchase Link -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Specific Purchase Invoice (Optional)</label>
                            <select name="purchase_id" id="purchaseSelect" class="form-select">
                                <option value="">General Supplier Payable Settlement</option>
                                @foreach($duePurchases as $dp)
                                    <option value="{{ $dp->id }}" data-due="{{ $dp->due_amount }}" {{ ($purchase && $purchase->id === $dp->id) ? 'selected' : '' }}>
                                        {{ $dp->purchase_number }} (Inv: {{ $dp->invoice_number ?? 'N/A' }}) — Due: ${{ number_format($dp->due_amount, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Payment Amount ($) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0.01" name="amount" id="amountInput" class="form-control font-monospace" placeholder="0.00" value="{{ old('amount', $purchase ? number_format($purchase->due_amount, 2, '.', '') : ($supplier ? number_format(max(0, $supplier->outstanding_due), 2, '.', '') : '0.00')) }}" required>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method_id" class="form-select" required>
                                <option value="">Select Method...</option>
                                @foreach($paymentMethods as $pm)
                                    <option value="{{ $pm->id }}" {{ old('payment_method_id') == $pm->id ? 'selected' : '' }}>
                                        {{ $pm->name }} ({{ ucfirst($pm->type) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-muted">Disbursed From Account</label>
                            <select name="account_id" class="form-select">
                                <option value="">Select Account...</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->name }} (${{ number_format($acc->current_balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted">Reference / Voucher Number</label>
                        <input type="text" name="reference_no" class="form-control" placeholder="Check #, TRx ID, Bank Reference" value="{{ old('reference_no') }}">
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-muted">Remarks / Settlement Notes</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Optional payment justification or disbursement notes...">{{ old('notes') }}</textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ $supplier ? route('suppliers.show', $supplier) : route('suppliers.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-pharmacy-primary px-4">
                            <i class="bi bi-check-lg me-1"></i> Disburse Supplier Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
