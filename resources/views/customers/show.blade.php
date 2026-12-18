@extends('layouts.app')

@section('title', $customer->name . ' — Patient Profile')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none">Customers</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $customer->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">{{ $customer->name }}</h1>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">{{ $customer->customer_code }}</span>
                @if($customer->blood_group)
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $customer->blood_group }}</span>
                @endif
                @if($customer->status === 'active')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Patient demographic file, prescription record count, dispensary credit line and loyalty rewards ledger.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('customers.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i> Customer Directory
            </a>
            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-pencil"></i> Edit Profile
            </a>
        </div>
    </div>

    <!-- METRICS TILES -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-violet p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Loyalty Balance</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($customer->loyalty_points) }} <small class="fs-6 fw-normal text-muted">pts</small></div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-tag fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Opening Due Balance</div>
                        <div class="h3 fw-bold mb-0 text-body">${{ number_format($customer->opening_balance, 2) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cash fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Dispensary Credit Limit</div>
                        <div class="h3 fw-bold mb-0 text-body">
                            {{ $customer->credit_limit > 0 ? '$' . number_format($customer->credit_limit, 2) : 'No credit' }}
                        </div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-credit-card fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Prescriptions</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $customer->prescriptions_count }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-file-earmark-medical fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="card-variant-d p-0 overflow-hidden mb-4">
        <ul class="nav nav-tabs border-bottom px-3 pt-2" id="customerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile-pane" type="button" role="tab">
                    <i class="bi bi-person me-1"></i> Patient Profile &amp; Demographics
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales-pane" type="button" role="tab">
                    <i class="bi bi-receipt me-1"></i> Sales History
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="prescriptions-tab" data-bs-toggle="tab" data-bs-target="#prescriptions-pane" type="button" role="tab">
                    <i class="bi bi-file-earmark-medical me-1"></i> Prescriptions
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="dues-tab" data-bs-toggle="tab" data-bs-target="#dues-pane" type="button" role="tab">
                    <i class="bi bi-wallet2 me-1"></i> Due Ledger &amp; Payments
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="loyalty-tab" data-bs-toggle="tab" data-bs-target="#loyalty-pane" type="button" role="tab">
                    <i class="bi bi-tag me-1"></i> Loyalty Points History
                </button>
            </li>
        </ul>

        <div class="tab-content p-4" id="customerTabContent">
            <!-- PROFILE PANE -->
            <div class="tab-pane fade show active" id="profile-pane" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card-variant-d p-3 h-100">
                            <h6 class="fw-bold text-body border-bottom pb-2 mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i>Personal &amp; Contact Details</h6>
                            <dl class="row mb-0 small">
                                <dt class="col-sm-4 text-muted">Full Legal Name:</dt>
                                <dd class="col-sm-8 fw-semibold text-body">{{ $customer->name }}</dd>

                                <dt class="col-sm-4 text-muted">Customer Code:</dt>
                                <dd class="col-sm-8 font-monospace text-body">{{ $customer->customer_code }}</dd>

                                <dt class="col-sm-4 text-muted">Primary Phone:</dt>
                                <dd class="col-sm-8 text-body">{{ $customer->phone }}</dd>

                                <dt class="col-sm-4 text-muted">Email Address:</dt>
                                <dd class="col-sm-8 text-body">{{ $customer->email ?: '—' }}</dd>

                                <dt class="col-sm-4 text-muted">Date of Birth:</dt>
                                <dd class="col-sm-8 text-body">
                                    @if($customer->date_of_birth)
                                        {{ \Carbon\Carbon::parse($customer->date_of_birth)->format('M d, Y') }} 
                                        ({{ \Carbon\Carbon::parse($customer->date_of_birth)->age }} yrs)
                                    @else
                                        —
                                    @endif
                                </dd>

                                <dt class="col-sm-4 text-muted">Gender / Blood:</dt>
                                <dd class="col-sm-8 text-body text-capitalize">
                                    {{ $customer->gender ?: 'Not specified' }}
                                    @if($customer->blood_group)
                                        ({{ $customer->blood_group }})
                                    @endif
                                </dd>

                                <dt class="col-sm-4 text-muted">Residential Address:</dt>
                                <dd class="col-sm-8 text-body">{{ $customer->address ?: '—' }}</dd>
                            </dl>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card-variant-d p-3 h-100">
                            <h6 class="fw-bold text-body border-bottom pb-2 mb-3"><i class="bi bi-credit-card text-success me-2"></i>Accounts &amp; Rewards Parameters</h6>
                            <dl class="row mb-0 small">
                                <dt class="col-sm-4 text-muted">Loyalty Status:</dt>
                                <dd class="col-sm-8 text-body">
                                    @if($customer->is_loyalty_eligible)
                                        <span class="badge bg-success-subtle text-success">Enrolled (Active)</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Ineligible</span>
                                    @endif
                                </dd>

                                <dt class="col-sm-4 text-muted">Accumulated Points:</dt>
                                <dd class="col-sm-8 fw-bold text-primary">{{ number_format($customer->loyalty_points) }} pts</dd>

                                <dt class="col-sm-4 text-muted">Opening Due Balance:</dt>
                                <dd class="col-sm-8 text-body">${{ number_format($customer->opening_balance, 2) }}</dd>

                                <dt class="col-sm-4 text-muted">Credit Limit Cap:</dt>
                                <dd class="col-sm-8 text-body">{{ $customer->credit_limit > 0 ? '$' . number_format($customer->credit_limit, 2) : 'No credit permitted' }}</dd>

                                <dt class="col-sm-4 text-muted">Clinical Notes:</dt>
                                <dd class="col-sm-8 text-body">{{ $customer->notes ?: 'None recorded' }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SALES HISTORY (REAL DATA) -->
            <div class="tab-pane fade" id="sales-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-body mb-0">Completed Sales Invoices ({{ count($sales ?? []) }} records)</h6>
                    <a href="{{ route('pos.index') }}" class="btn btn-sm btn-pharmacy-primary">
                        <i class="bi bi-cart-plus me-1"></i> New POS Sale
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted text-uppercase">
                            <tr>
                                <th>Invoice</th>
                                <th>Date / Time</th>
                                <th>Cashier</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Due</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sales ?? [] as $s)
                                <tr>
                                    <td class="fw-bold text-primary font-monospace">
                                        <a href="{{ route('sales.show', $s) }}" class="text-decoration-none">
                                            {{ $s->invoice_number }}
                                        </a>
                                    </td>
                                    <td class="small text-muted">{{ $s->sale_date ? $s->sale_date->format('d M Y, h:i A') : 'N/A' }}</td>
                                    <td class="small">{{ $s->cashier->name ?? 'Staff' }}</td>
                                    <td class="text-end fw-bold">৳{{ number_format($s->grand_total, 2) }}</td>
                                    <td class="text-end text-success small">৳{{ number_format($s->paid_amount, 2) }}</td>
                                    <td class="text-end small fw-bold {{ $s->due_amount > 0 ? 'text-danger' : 'text-muted' }}">
                                        ৳{{ number_format($s->due_amount, 2) }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $s->payment_status === 'paid' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                            {{ ucfirst(str_replace('_', ' ', $s->payment_status?->value ?? $s->payment_status)) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('sales.show', $s) }}" class="btn btn-outline-secondary" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{{ route('sales.invoice.thermal', $s) }}" target="_blank" class="btn btn-outline-primary" title="Print Receipt">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted small">No sales recorded for this customer yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PRESCRIPTIONS PLACEHOLDER -->
            <div class="tab-pane fade" id="prescriptions-pane" role="tabpanel">
                <div class="text-center py-5">
                    <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                        <i class="bi bi-file-earmark-medical fs-2"></i>
                    </div>
                    <h5 class="fw-bold text-body">Doctor Prescriptions &amp; Digital Dispensing Records</h5>
                    <p class="text-muted small mx-auto" style="max-width: 480px;">
                        Doctor prescriptions, scanned Rx attachments, patient dosages and dispensing status will be managed here in the Prescriptions module.
                    </p>
                    <span class="badge bg-body-secondary text-body-secondary border px-3 py-1">Phase 2 Prescriptions Tables Ready &bull; Clinical Rx Upcoming</span>
                </div>
            </div>

            <!-- DUE LEDGER & PAYMENTS (REAL DATA) -->
            <div class="tab-pane fade" id="dues-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold text-body mb-0">Due Settlements &amp; Running Ledger</h6>
                        <div class="text-muted small">Outstanding Balance: <strong class="text-danger">৳{{ number_format($customer->outstanding_due, 2) }}</strong></div>
                    </div>
                    <div class="d-flex gap-2">
                        @if($customer->outstanding_due > 0)
                            <a href="{{ route('customer-payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-sm btn-success">
                                <i class="bi bi-cash me-1"></i> Collect Due Payment
                            </a>
                        @endif
                        <a href="{{ route('customers.ledger', $customer) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-journal-text me-1"></i> Full Ledger Statement
                        </a>
                    </div>
                </div>

                <!-- Recent Payments Table -->
                <h6 class="small fw-bold text-muted text-uppercase mt-3 mb-2">Recent Due Collection Receipts</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted text-uppercase">
                            <tr>
                                <th>Receipt No</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Account</th>
                                <th>Reference</th>
                                <th>Collector</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments ?? [] as $pay)
                                <tr>
                                    <td class="fw-bold text-primary font-monospace">{{ $pay->payment_number }}</td>
                                    <td class="small text-muted">{{ $pay->payment_date ? $pay->payment_date->format('d M Y') : 'N/A' }}</td>
                                    <td class="small fw-medium">{{ $pay->paymentMethod->name ?? 'Cash' }}</td>
                                    <td class="small text-muted">{{ $pay->account->name ?? 'Default Vault' }}</td>
                                    <td class="small font-monospace">{{ $pay->reference_no ?: '—' }}</td>
                                    <td class="small">{{ $pay->collector->name ?? 'Staff' }}</td>
                                    <td class="text-end fw-bold text-success">৳{{ number_format($pay->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-3 text-muted small">No payment settlements recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Ledger Snapshot -->
                <h6 class="small fw-bold text-muted text-uppercase mb-2">Chronological Ledger Snapshot</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light small text-muted text-uppercase">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Reference</th>
                                <th class="text-end">Debit (+)</th>
                                <th class="text-end">Credit (-)</th>
                                <th class="text-end">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(array_slice($ledger ?? [], -10) as $lRow)
                                <tr>
                                    <td class="small text-muted">{{ $lRow['date'] }}</td>
                                    <td class="small fw-medium">{{ $lRow['type'] }}</td>
                                    <td class="small font-monospace">{{ $lRow['reference'] }}</td>
                                    <td class="text-end small">{{ $lRow['debit'] > 0 ? '৳' . number_format($lRow['debit'], 2) : '—' }}</td>
                                    <td class="text-end small text-success">{{ $lRow['credit'] > 0 ? '৳' . number_format($lRow['credit'], 2) : '—' }}</td>
                                    <td class="text-end small fw-bold {{ $lRow['balance'] > 0 ? 'text-danger' : 'text-body' }}">৳{{ number_format($lRow['balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-3 text-muted small">No ledger entries.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- LOYALTY PLACEHOLDER -->
            <div class="tab-pane fade" id="loyalty-pane" role="tabpanel">
                <div class="text-center py-5">
                    <div class="rounded-circle bg-purple-subtle text-purple mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                        <i class="bi bi-tag fs-2"></i>
                    </div>
                    <h5 class="fw-bold text-body">Loyalty Points Earned &amp; Redeemed Ledger</h5>
                    <p class="text-muted small mx-auto" style="max-width: 480px;">
                        Point accrual logs, redemption vouchers, and bonus tier transactions will be tracked here in the Loyalty &amp; Discounts phase.
                    </p>
                    <span class="badge bg-body-secondary text-body-secondary border px-3 py-1">Database Table Verified &bull; Loyalty Engine Upcoming</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
