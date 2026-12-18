@extends('layouts.app')

@section('title', 'Sales Ledger & Invoices')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Sales</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1 text-body" style="letter-spacing: -0.025em;">Sales Ledger &amp; Invoices</h1>
            <p class="text-muted small mb-0">POS dispensary transactions, customer receivables, split payments, batch allocations, and profit margins.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if(auth()->user()->hasPermission('pos.view'))
                <a href="{{ route('pos.index') }}" class="btn btn-pharmacy-primary">
                    <i class="bi bi-calculator me-1"></i> Open POS Terminal
                </a>
            @endif
        </div>
    </div>

    <!-- 7 MULTI-COLOR 3D METRICS CARDS (Requirement 55) -->
    <div class="row g-3 mb-4">
        <!-- 1. Today's Sales -->
        <div class="col-sm-6 col-md-4 col-xl">
            <div class="card-variant-a card-theme-teal p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Today's Sales</div>
                        <div class="h3 fw-bold mb-0 text-body">৳{{ number_format($metrics['today_sales'], 2) }}</div>
                        <div class="text-muted small mt-1">Completed today</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Today's Transactions -->
        <div class="col-sm-6 col-md-4 col-xl">
            <div class="card-variant-a card-theme-cyan p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Transactions</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['today_transactions']) }}</div>
                        <div class="text-muted small mt-1">Avg ৳{{ number_format($metrics['today_avg_sale'], 2) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-receipt fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Today's Profit -->
        <div class="col-sm-6 col-md-4 col-xl">
            <div class="card-variant-a card-theme-blue p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Today's Profit</div>
                        <div class="h3 fw-bold mb-0 text-body">৳{{ number_format($metrics['today_profit'], 2) }}</div>
                        <div class="text-muted small mt-1">Historical batch COGS</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-graph-up-arrow fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Cash Inflow -->
        <div class="col-sm-6 col-md-4 col-xl">
            <div class="card-variant-a card-theme-green p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Cash Collected</div>
                        <div class="h3 fw-bold mb-0 text-body">৳{{ number_format($metrics['today_cash_sales'], 2) }}</div>
                        <div class="text-muted small mt-1">Cash tenders today</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-wallet2 fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Total Outstanding Due -->
        <div class="col-sm-6 col-md-4 col-xl">
            <div class="card-variant-a card-theme-amber p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Customer Receivables</div>
                        <div class="h3 fw-bold mb-0 text-danger">৳{{ number_format($metrics['all_outstanding_due'], 2) }}</div>
                        <div class="text-muted small mt-1">All unpaid sales due</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-exclamation-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER FORM CARD -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <form action="{{ route('sales.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small fw-medium mb-1">Search Invoice</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-transparent text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="invoice" class="form-control" placeholder="e.g. INV-2026..." value="{{ request('invoice') }}">
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label small fw-medium mb-1">Customer</label>
                    <select name="customer_id" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label small fw-medium mb-1">Cashier</label>
                    <select name="cashier_id" class="form-select form-select-sm">
                        <option value="">All Cashiers</option>
                        @foreach($cashiers as $u)
                            <option value="{{ $u->id }}" {{ request('cashier_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-sm-3 col-md-1">
                    <label class="form-label small fw-medium mb-1">Payment</label>
                    <select name="payment_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="partially_paid" {{ request('payment_status') === 'partially_paid' ? 'selected' : '' }}>Partial</option>
                        <option value="due" {{ request('payment_status') === 'due' ? 'selected' : '' }}>Due</option>
                    </select>
                </div>

                <div class="col-6 col-sm-3 col-md-1">
                    <label class="form-label small fw-medium mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="held" {{ request('status') === 'held' ? 'selected' : '' }}>Held</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <div class="col-6 col-sm-3 col-md-1">
                    <label class="form-label small fw-medium mb-1">Quick Date</label>
                    <select name="date_preset" class="form-select form-select-sm">
                        <option value="">Custom</option>
                        <option value="today" {{ request('date_preset') === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ request('date_preset') === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ request('date_preset') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    </select>
                </div>

                <div class="col-6 col-sm-3 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- SALES TABLE (Requirement 56) -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase" style="letter-spacing: 0.03em;">
                        <tr>
                            <th class="ps-3">Invoice</th>
                            <th>Date / Time</th>
                            <th>Customer</th>
                            <th>Cashier</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Grand Total</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Due</th>
                            <th class="text-center">Payment</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $sale)
                            <tr>
                                <td class="ps-3 fw-bold">
                                    <a href="{{ route('sales.show', $sale) }}" class="text-decoration-none text-primary">
                                        {{ $sale->invoice_number }}
                                    </a>
                                </td>
                                <td class="small text-muted">
                                    <div>{{ $sale->sale_date ? $sale->sale_date->format('d M Y') : 'N/A' }}</div>
                                    <div style="font-size: 0.72rem;">{{ $sale->sale_date ? $sale->sale_date->format('h:i A') : '' }}</div>
                                </td>
                                <td>
                                    @if($sale->customer)
                                        <a href="{{ route('customers.show', $sale->customer) }}" class="text-decoration-none fw-medium text-body small">
                                            {{ $sale->customer->name }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $sale->customer->phone }}</div>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary small">Walk-in Customer</span>
                                    @endif
                                </td>
                                <td class="small text-body">
                                    {{ $sale->cashier->name ?? 'System' }}
                                </td>
                                <td class="text-center small">
                                    <span class="badge bg-light text-dark border">{{ $sale->items->count() }}</span>
                                </td>
                                <td class="text-end fw-bold text-body">
                                    ৳{{ number_format($sale->grand_total, 2) }}
                                </td>
                                <td class="text-end text-success small fw-medium">
                                    ৳{{ number_format($sale->paid_amount, 2) }}
                                </td>
                                <td class="text-end fw-semibold small {{ $sale->due_amount > 0 ? 'text-danger' : 'text-muted' }}">
                                    ৳{{ number_format($sale->due_amount, 2) }}
                                </td>
                                <td class="text-center">
                                    @php
                                        $pStatus = $sale->payment_status?->value ?? (string) $sale->payment_status;
                                    @endphp
                                    @if($pStatus === 'paid')
                                        <span class="badge bg-success-subtle text-success">Paid</span>
                                    @elseif($pStatus === 'partially_paid')
                                        <span class="badge bg-warning-subtle text-warning">Partial</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Due</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @php
                                        $sStatus = $sale->status?->value ?? (string) $sale->status;
                                    @endphp
                                    @if($sStatus === 'completed')
                                        <span class="badge bg-success text-white">Completed</span>
                                    @elseif($sStatus === 'held')
                                        <span class="badge bg-warning text-dark">Held</span>
                                    @elseif($sStatus === 'cancelled')
                                        <span class="badge bg-secondary text-white">Cancelled</span>
                                    @else
                                        <span class="badge bg-info text-white">{{ ucfirst($sStatus) }}</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-secondary" title="View Sale Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('sales.invoice.thermal', $sale) }}" target="_blank" class="btn btn-outline-primary" title="Thermal Receipt (80mm)">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <a href="{{ route('sales.invoice.a4', $sale) }}" target="_blank" class="btn btn-outline-secondary" title="A4 Printable Invoice">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <i class="bi bi-receipt fs-1 opacity-50 mb-2"></i>
                                    <div>No sales records found</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($sales->hasPages())
            <div class="card-footer bg-transparent border-top py-2 px-3">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
