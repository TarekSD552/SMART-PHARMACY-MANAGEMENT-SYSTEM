@extends('layouts.app')

@section('title', 'Customer Due Collections')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none">Customers</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Due Collections</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1 text-body" style="letter-spacing: -0.025em;">Customer Due Collections</h1>
            <p class="text-muted small mb-0">Record and track customer receivable payments, cash inflows, and account settlements.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('customer-payments.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-plus-lg me-1"></i> Collect Due Payment
            </a>
        </div>
    </div>

    <!-- METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-md-4">
            <div class="card-variant-a card-theme-green p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Collections</div>
                        <div class="h3 fw-bold mb-0 text-body">৳{{ number_format($totalCollected, 2) }}</div>
                        <div class="text-muted small mt-1">All time due settlements</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cash-coin fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-4">
            <div class="card-variant-a card-theme-teal p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Today's Collections</div>
                        <div class="h3 fw-bold mb-0 text-body">৳{{ number_format($todayCollected, 2) }}</div>
                        <div class="text-muted small mt-1">Collected today</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-4">
            <div class="card-variant-a card-theme-blue p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Transactions</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($payments->total()) }}</div>
                        <div class="text-muted small mt-1">Recorded payment receipts</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-receipt fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER CARD -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <form action="{{ route('customer-payments.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small fw-medium mb-1">Receipt Number</label>
                    <input type="text" name="payment_number" class="form-control form-control-sm" placeholder="e.g. PAY-2026..." value="{{ request('payment_number') }}">
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small fw-medium mb-1">Customer</label>
                    <select name="customer_id" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-medium mb-1">Payment Method</label>
                    <select name="payment_method_id" class="form-select form-select-sm">
                        <option value="">All Methods</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->id }}" {{ request('payment_method_id') == $pm->id ? 'selected' : '' }}>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-medium mb-1">Date From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('customer-payments.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLE -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-3">Receipt No</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Linked Invoice</th>
                            <th>Method</th>
                            <th>Account Vault</th>
                            <th>Collected By</th>
                            <th class="text-end pe-3">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $p)
                            <tr>
                                <td class="ps-3 fw-bold text-primary font-monospace">
                                    {{ $p->payment_number }}
                                </td>
                                <td class="small text-muted">
                                    {{ $p->payment_date ? $p->payment_date->format('d M Y') : 'N/A' }}
                                </td>
                                <td>
                                    <a href="{{ route('customers.show', $p->customer_id) }}" class="text-decoration-none fw-medium text-body small">
                                        {{ $p->customer->name ?? 'Customer' }}
                                    </a>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $p->customer->phone ?? '' }}</div>
                                </td>
                                <td>
                                    @if($p->sale)
                                        <a href="{{ route('sales.show', $p->sale) }}" class="badge bg-light text-primary border text-decoration-none font-monospace">
                                            {{ $p->sale->invoice_number }}
                                        </a>
                                    @else
                                        <span class="text-muted small">General Due</span>
                                    @endif
                                </td>
                                <td class="small fw-medium text-body">
                                    {{ $p->paymentMethod->name ?? 'Cash' }}
                                    @if($p->reference_no)
                                        <div class="text-muted" style="font-size: 0.7rem;">Ref: {{ $p->reference_no }}</div>
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    {{ $p->account->name ?? 'Default Vault' }}
                                </td>
                                <td class="small text-body">
                                    {{ $p->collector->name ?? 'Staff' }}
                                </td>
                                <td class="text-end pe-3 fw-bold text-success">
                                    ৳{{ number_format($p->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-wallet2 fs-1 opacity-50 mb-2"></i>
                                    <div>No due collection payments found</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($payments->hasPages())
            <div class="card-footer bg-transparent border-top py-2 px-3">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
