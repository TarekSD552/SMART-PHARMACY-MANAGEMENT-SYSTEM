@extends('layouts.app')

@section('title', $supplier->company_name . ' — Supplier Profile')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('suppliers.index') }}" class="text-decoration-none">Suppliers</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $supplier->company_name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">{{ $supplier->company_name }}</h1>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">{{ $supplier->supplier_code }}</span>
                @if($supplier->status === 'active')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Vendor account profile, transactional ledger, inbound purchases, and payment settlements.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('suppliers.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i> Supplier Directory
            </a>

            @if(auth()->user()->hasPermission('purchases.create'))
                <a href="{{ route('purchases.create') }}?supplier_id={{ $supplier->id }}" class="btn btn-outline-primary">
                    <i class="bi bi-cart-plus me-1"></i> New Purchase
                </a>
            @endif

            @if(auth()->user()->hasPermission('suppliers.payment') && $supplier->outstanding_due > 0)
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#disbursePaymentModal">
                    <i class="bi bi-cash me-1"></i> Disburse Payment
                </button>
            @endif

            <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-pencil me-1"></i> Edit Supplier
            </a>
        </div>
    </div>

    <!-- REAL DATABASE METRICS TILES -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Purchases -->
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-teal p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Purchases</div>
                        <div class="h3 fw-bold mb-0 text-body">${{ number_format($supplier->total_purchases, 2) }}</div>
                        <div class="text-muted small mt-1">
                            Last: {{ $supplier->last_purchase ? $supplier->last_purchase->purchase_date->format('M d, Y') : 'None' }}
                        </div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cart-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Total Paid -->
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Paid</div>
                        <div class="h3 fw-bold mb-0 text-body">${{ number_format($supplier->total_paid, 2) }}</div>
                        <div class="text-muted small mt-1">
                            Last: {{ $supplier->last_payment ? $supplier->last_payment->payment_date->format('M d, Y') : 'None' }}
                        </div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Outstanding Due / Payable -->
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-orange p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Outstanding Due</div>
                        <div class="h3 fw-bold mb-0 font-monospace {{ $supplier->outstanding_due > 0 ? 'text-danger' : 'text-body' }}">
                            ${{ number_format($supplier->outstanding_due, 2) }}
                        </div>
                        <div class="text-muted small mt-1">
                            Opening: ${{ number_format($supplier->opening_balance, 2) }}
                        </div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Credit Limit & Batches -->
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Credit Limit</div>
                        <div class="h4 fw-bold mb-0 text-body">
                            {{ $supplier->credit_limit ? '$' . number_format($supplier->credit_limit, 2) : 'Unlimited' }}
                        </div>
                        <div class="text-muted small mt-1">{{ $batches->count() }} active lots supplied</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-credit-card fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="card-variant-d p-0 overflow-hidden mb-4">
        <ul class="nav nav-tabs border-bottom px-3 pt-2" id="supplierTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile-pane" type="button" role="tab">
                    <i class="bi bi-building me-1"></i> Company Profile &amp; Contact
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="purchases-tab" data-bs-toggle="tab" data-bs-target="#purchases-pane" type="button" role="tab">
                    <i class="bi bi-cart-check me-1"></i> Purchases
                    <span class="badge bg-primary-subtle text-primary rounded-pill ms-1">{{ $purchases->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments-pane" type="button" role="tab">
                    <i class="bi bi-wallet2 me-1"></i> Payments
                    <span class="badge bg-success-subtle text-success rounded-pill ms-1">{{ $payments->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold" id="ledger-tab" data-bs-toggle="tab" data-bs-target="#ledger-pane" type="button" role="tab">
                    <i class="bi bi-journal-text me-1"></i> Statement &amp; Ledger
                    <span class="badge bg-info-subtle text-info rounded-pill ms-1">{{ count($ledger) }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="batches-tab" data-bs-toggle="tab" data-bs-target="#batches-pane" type="button" role="tab">
                    <i class="bi bi-layers me-1"></i> Supplied Batches
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1">{{ $batches->count() }}</span>
                </button>
            </li>
        </ul>

        <div class="tab-content p-4" id="supplierTabContent">
            <!-- 1. PROFILE PANE -->
            <div class="tab-pane fade show active" id="profile-pane" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card-variant-d p-3 h-100">
                            <h6 class="fw-bold text-body border-bottom pb-2 mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i>Contact Information</h6>
                            <dl class="row mb-0 small">
                                <dt class="col-sm-4 text-muted">Company Name:</dt>
                                <dd class="col-sm-8 fw-semibold text-body">{{ $supplier->company_name }}</dd>

                                <dt class="col-sm-4 text-muted">Supplier Code:</dt>
                                <dd class="col-sm-8 font-monospace text-body">{{ $supplier->supplier_code }}</dd>

                                <dt class="col-sm-4 text-muted">Contact Person:</dt>
                                <dd class="col-sm-8 text-body">{{ $supplier->contact_person ?: '—' }}</dd>

                                <dt class="col-sm-4 text-muted">Primary Phone:</dt>
                                <dd class="col-sm-8 text-body">{{ $supplier->phone }}</dd>

                                <dt class="col-sm-4 text-muted">Email Address:</dt>
                                <dd class="col-sm-8 text-body">{{ $supplier->email ?: '—' }}</dd>

                                <dt class="col-sm-4 text-muted">Physical Address:</dt>
                                <dd class="col-sm-8 text-body">{{ $supplier->address ?: '—' }}</dd>
                            </dl>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card-variant-d p-3 h-100">
                            <h6 class="fw-bold text-body border-bottom pb-2 mb-3"><i class="bi bi-bank text-purple me-2"></i>Tax &amp; Financial Coordinates</h6>
                            <dl class="row mb-0 small">
                                <dt class="col-sm-4 text-muted">Tax / TIN Number:</dt>
                                <dd class="col-sm-8 font-monospace text-body">{{ $supplier->tax_number ?: 'Not specified' }}</dd>

                                <dt class="col-sm-4 text-muted">Opening Balance:</dt>
                                <dd class="col-sm-8 fw-bold text-body">${{ number_format($supplier->opening_balance, 2) }}</dd>

                                <dt class="col-sm-4 text-muted">Approved Credit Limit:</dt>
                                <dd class="col-sm-8 text-body">{{ $supplier->credit_limit ? '$' . number_format($supplier->credit_limit, 2) : 'No credit limit set' }}</dd>

                                <dt class="col-sm-4 text-muted">Bank Instructions:</dt>
                                <dd class="col-sm-8 text-body">{{ $supplier->bank_account_details ?: 'None on file' }}</dd>

                                <dt class="col-sm-4 text-muted">Terms &amp; Notes:</dt>
                                <dd class="col-sm-8 text-body">{{ $supplier->notes ?: 'None on file' }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. REAL PURCHASES TAB -->
            <div class="tab-pane fade" id="purchases-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-body">Inbound Procurement Invoices</h6>
                    @if(auth()->user()->hasPermission('purchases.create'))
                        <a href="{{ route('purchases.create') }}?supplier_id={{ $supplier->id }}" class="btn btn-sm btn-pharmacy-primary">
                            <i class="bi bi-plus-lg me-1"></i> New Purchase
                        </a>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3">PO Number</th>
                                <th class="py-3">Date</th>
                                <th class="py-3">Challan / Inv</th>
                                <th class="py-3 text-end">Grand Total</th>
                                <th class="py-3 text-end">Paid</th>
                                <th class="py-3 text-end">Due</th>
                                <th class="py-3 text-center">Status</th>
                                <th class="py-3 text-center">Payment</th>
                                <th class="pe-3 py-3 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchases as $p)
                                <tr>
                                    <td class="ps-3 font-monospace fw-bold">
                                        <a href="{{ route('purchases.show', $p) }}" class="text-decoration-none text-body">
                                            {{ $p->purchase_number }}
                                        </a>
                                    </td>
                                    <td>{{ $p->purchase_date->format('M d, Y') }}</td>
                                    <td class="font-monospace text-muted">{{ $p->invoice_number ?? '—' }}</td>
                                    <td class="text-end font-monospace fw-bold">${{ number_format($p->grand_total, 2) }}</td>
                                    <td class="text-end font-monospace text-success">${{ number_format($p->paid_amount, 2) }}</td>
                                    <td class="text-end font-monospace {{ $p->due_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">${{ number_format($p->due_amount, 2) }}</td>
                                    <td class="text-center">
                                        @php
                                            $sVal = is_object($p->status) ? $p->status->value : $p->status;
                                        @endphp
                                        <span class="badge {{ in_array($sVal, ['received', 'completed']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-2 py-1">
                                            {{ ucfirst($sVal) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $pmVal = is_object($p->payment_status) ? $p->payment_status->value : $p->payment_status;
                                        @endphp
                                        <span class="badge {{ $pmVal === 'paid' ? 'bg-success-subtle text-success' : ($pmVal === 'partially_paid' ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') }} rounded-pill px-2 py-1">
                                            {{ ucfirst(str_replace('_', ' ', $pmVal)) }}
                                        </span>
                                    </td>
                                    <td class="pe-3 text-end">
                                        <a href="{{ route('purchases.show', $p) }}" class="btn btn-sm btn-outline-secondary py-1 px-2">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        No purchase orders recorded for this supplier yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. REAL PAYMENTS TAB -->
            <div class="tab-pane fade" id="payments-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-body">Payment Settlements History</h6>
                    @if(auth()->user()->hasPermission('suppliers.payment') && $supplier->outstanding_due > 0)
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#disbursePaymentModal">
                            <i class="bi bi-cash me-1"></i> Disburse Payment
                        </button>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3">Payment #</th>
                                <th class="py-3">Date</th>
                                <th class="py-3">Purchase Reference</th>
                                <th class="py-3">Payment Method</th>
                                <th class="py-3">Disbursed From Account</th>
                                <th class="py-3">Reference / Slip</th>
                                <th class="py-3 text-end">Amount</th>
                                <th class="pe-3 py-3">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $pay)
                                <tr>
                                    <td class="ps-3 font-monospace fw-bold">{{ $pay->payment_number }}</td>
                                    <td>{{ $pay->payment_date->format('M d, Y h:i A') }}</td>
                                    <td>
                                        @if($pay->purchase)
                                            <a href="{{ route('purchases.show', $pay->purchase) }}" class="text-decoration-none">
                                                {{ $pay->purchase->purchase_number }}
                                            </a>
                                        @else
                                            <span class="text-muted">General Payable Settlement</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-secondary font-monospace">
                                            {{ $pay->paymentMethod->name ?? 'Method' }}
                                        </span>
                                    </td>
                                    <td>{{ $pay->account->name ?? 'General Drawer' }}</td>
                                    <td class="font-monospace text-muted">{{ $pay->reference_no ?? '—' }}</td>
                                    <td class="text-end font-monospace fw-bold text-success">${{ number_format($pay->amount, 2) }}</td>
                                    <td class="pe-3 small text-muted">{{ $pay->notes ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        No payments recorded for this supplier yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. REAL TRANSACTION LEDGER TAB -->
            <div class="tab-pane fade" id="ledger-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-body">Supplier Credit &amp; Payable Transaction Ledger</h6>
                        <div class="small text-muted">Chronological statement of all procurement bills, payments, and running balance.</div>
                    </div>
                    <div class="font-monospace fw-bold text-end">
                        <span class="small text-muted me-2">Current Balance:</span>
                        <span class="fs-6 {{ $supplier->outstanding_due > 0 ? 'text-danger' : 'text-success' }}">
                            ${{ number_format($supplier->outstanding_due, 2) }}
                        </span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3" style="width: 12%;">Date</th>
                                <th style="width: 15%;">Reference</th>
                                <th style="width: 12%;">Type</th>
                                <th style="width: 25%;">Description</th>
                                <th class="text-end" style="width: 12%;">Debit (Payment)</th>
                                <th class="text-end" style="width: 12%;">Credit (Bill)</th>
                                <th class="pe-3 text-end" style="width: 12%;">Running Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ledger as $row)
                                <tr>
                                    <td class="ps-3">{{ $row['date'] }}</td>
                                    <td class="font-monospace fw-semibold">
                                        @if(!empty($row['purchase']))
                                            <a href="{{ route('purchases.show', $row['purchase']) }}" class="text-decoration-none">
                                                {{ $row['reference'] }}
                                            </a>
                                        @else
                                            {{ $row['reference'] }}
                                        @endif
                                    </td>
                                    <td>
                                        @if($row['type'] === 'Purchase')
                                            <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">Purchase</span>
                                        @elseif($row['type'] === 'Payment')
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Payment</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">{{ $row['type'] }}</span>
                                        @endif
                                    </td>
                                    <td class="small">{{ $row['description'] }}</td>
                                    <td class="text-end font-monospace text-success fw-semibold">
                                        {{ $row['debit'] > 0 ? '$' . number_format($row['debit'], 2) : '—' }}
                                    </td>
                                    <td class="text-end font-monospace text-primary fw-semibold">
                                        {{ $row['credit'] > 0 ? '$' . number_format($row['credit'], 2) : '—' }}
                                    </td>
                                    <td class="pe-3 text-end font-monospace fw-bold {{ $row['balance'] > 0 ? 'text-danger' : 'text-body' }}">
                                        ${{ number_format($row['balance'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        No ledger transactions on file.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="4" class="ps-3 fw-bold text-end">Totals:</td>
                                <td class="text-end font-monospace fw-bold text-success">${{ number_format($supplier->total_paid, 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-primary">${{ number_format($supplier->total_purchases + (float)$supplier->opening_balance, 2) }}</td>
                                <td class="pe-3 text-end font-monospace fw-bold text-danger">${{ number_format($supplier->outstanding_due, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- 5. SUPPLIED BATCHES -->
            <div class="tab-pane fade" id="batches-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3">Medicine</th>
                                <th class="py-3">Batch / Lot #</th>
                                <th class="py-3">Expiry Date</th>
                                <th class="py-3 text-end">Purchase Cost</th>
                                <th class="py-3 text-end">Available Stock</th>
                                <th class="pe-3 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($batches as $batch)
                                <tr>
                                    <td class="ps-3">
                                        @if($batch->medicine)
                                            <a href="{{ route('medicines.show', $batch->medicine) }}" class="fw-semibold text-body text-decoration-none">
                                                {{ $batch->medicine->name }}
                                            </a>
                                            <div class="text-muted small font-monospace">SKU: {{ $batch->medicine->sku }}</div>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td><span class="badge bg-secondary-subtle text-secondary font-monospace">{{ $batch->batch_number }}</span></td>
                                    <td>{{ \Carbon\Carbon::parse($batch->expiry_date)->format('M d, Y') }}</td>
                                    <td class="text-end font-monospace">${{ number_format($batch->purchase_cost, 2) }}</td>
                                    <td class="text-end font-monospace fw-bold">{{ (float)$batch->available_quantity }}</td>
                                    <td class="pe-3 text-center">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                            {{ ucfirst(is_object($batch->status) ? $batch->status->value : $batch->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No inventory batches registered from this supplier yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- DISBURSE PAYMENT MODAL -->
@if(auth()->user()->hasPermission('suppliers.payment') && $supplier->outstanding_due > 0)
<div class="modal fade" id="disbursePaymentModal" tabindex="-1" aria-labelledby="disbursePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <form action="{{ route('supplier-payments.store') }}" method="POST">
                @csrf
                <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="disbursePaymentModalLabel">
                        <i class="bi bi-cash me-2 text-primary"></i>Disburse Supplier Payment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-between p-2 mb-3 bg-light rounded-2 font-monospace">
                        <span class="text-muted">Total Outstanding Payable:</span>
                        <span class="fw-bold text-danger">${{ number_format($supplier->outstanding_due, 2) }}</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Disbursement Amount ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" max="{{ $supplier->outstanding_due }}" name="amount" class="form-control font-monospace" value="{{ number_format($supplier->outstanding_due, 2, '.', '') }}" required>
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
                        <label class="form-label small fw-semibold">Voucher / Slip / TRx Reference</label>
                        <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="Check #, TRx ID, Slip #">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Payable settlement remarks...">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i> Confirm &amp; Disburse
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
