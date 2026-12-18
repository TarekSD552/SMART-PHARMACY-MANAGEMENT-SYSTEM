@extends('layouts.app')

@section('title', 'Sales Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Sales Report</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Detailed transactional records with return deductions, customer tracking, and cashier attribution.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
            </a>
            <a href="{{ request()->fullUrlWithQuery(['print' => '1']) }}" target="_blank" class="btn btn-pharmacy-secondary">
                <i class="bi bi-printer text-primary me-1"></i> Print Report
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="pharmacy-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('reports.sales') }}" class="row g-2 align-items-end">
            <!-- Period Presets -->
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">Period</label>
                <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="today" {{ ($filters['period'] ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="yesterday" {{ ($filters['period'] ?? '') === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                    <option value="last_7_days" {{ ($filters['period'] ?? '') === 'last_7_days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="this_week" {{ ($filters['period'] ?? '') === 'this_week' ? 'selected' : '' }}>This Week</option>
                    <option value="last_30_days" {{ ($filters['period'] ?? '') === 'last_30_days' ? 'selected' : '' }}>Last 30 Days</option>
                    <option value="this_month" {{ ($filters['period'] ?? 'this_month') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_year" {{ ($filters['period'] ?? '') === 'this_year' ? 'selected' : '' }}>This Year</option>
                </select>
            </div>

            <!-- Custom Date Range -->
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] ?? '' }}">
            </div>

            <!-- Customer Filter -->
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">Customer</label>
                <select name="customer_id" class="form-select form-select-sm">
                    <option value="">All Customers</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ ($filters['customer_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Cashier Filter -->
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">Cashier / Staff</label>
                <select name="cashier_id" class="form-select form-select-sm">
                    <option value="">All Staff</option>
                    @foreach($cashiers as $usr)
                        <option value="{{ $usr->id }}" {{ ($filters['cashier_id'] ?? '') == $usr->id ? 'selected' : '' }}>{{ $usr->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Payment Method Filter -->
            <div class="col-6 col-md-3 col-lg-1">
                <label class="form-label small text-muted mb-1">Method</label>
                <select name="payment_method" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="cash" {{ ($filters['payment_method'] ?? '') === 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="card" {{ ($filters['payment_method'] ?? '') === 'card' ? 'selected' : '' }}>Card</option>
                    <option value="mobile_banking" {{ ($filters['payment_method'] ?? '') === 'mobile_banking' ? 'selected' : '' }}>Mobile</option>
                </select>
            </div>

            <!-- Filter Buttons -->
            <div class="col-12 col-md-3 col-lg-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100" title="Apply Filters">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('reports.sales') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- SUMMARY METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Gross Sales</span>
                <span class="fs-5 fw-bold text-body">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_sales'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Discounts</span>
                <span class="fs-5 fw-bold text-danger">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['discounts'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Sales Returns</span>
                <span class="fs-5 fw-bold text-danger">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['returns'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center border border-primary-subtle">
                <span class="text-muted small d-block mb-1">Net Sales</span>
                <span class="fs-5 fw-bold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_sales'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Amount Paid</span>
                <span class="fs-5 fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['paid'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Outstanding Due</span>
                <span class="fs-5 fw-bold text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['due'], 2) }}</span>
            </div>
        </div>
    </div>

    <!-- SALES TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-table text-primary"></i> Transactions Ledger ({{ $report['summary']['sales_count'] }} Records)
            </div>
            <span class="text-muted small">Avg Order Value: <strong>{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['avg_sale_value'], 2) }}</strong></span>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Invoice No</th>
                        <th>Date &amp; Time</th>
                        <th>Customer</th>
                        <th>Cashier</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Tax</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Due</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['sales'] as $sale)
                        <tr>
                            <td>
                                <a href="{{ route('sales.show', $sale->id) }}" class="fw-bold text-primary font-monospace text-decoration-none" title="Drill-down to Sale Details">
                                    {{ $sale->invoice_number }} <i class="bi bi-box-arrow-up-right small"></i>
                                </a>
                            </td>
                            <td class="small text-muted">{{ $sale->sale_date?->format('M d, Y H:i') ?? '—' }}</td>
                            <td>
                                <div class="fw-semibold text-body">{{ $sale->customer?->name ?? 'Walk-in Patient' }}</div>
                                @if($sale->customer?->phone)
                                    <div class="text-muted small" style="font-size: 0.72rem;">{{ $sale->customer->phone }}</div>
                                @endif
                            </td>
                            <td class="small text-body">{{ $sale->cashier?->name ?? 'System' }}</td>
                            <td class="text-end font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->subtotal, 2) }}</td>
                            <td class="text-end font-monospace text-danger">{{ $sale->discount > 0 ? '-' . Setting::get('currency_symbol', '$') . number_format($sale->discount, 2) : '—' }}</td>
                            <td class="text-end font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->tax, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-body">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->total, 2) }}</td>
                            <td class="text-end font-monospace text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->paid_amount ?? $sale->paid ?? 0, 2) }}</td>
                            <td class="text-end font-monospace {{ ($sale->due_amount ?? $sale->due ?? 0) > 0 ? 'text-warning fw-semibold' : 'text-muted' }}">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->due_amount ?? $sale->due ?? 0, 2) }}</td>
                            <td class="text-center">
                                @php $sStatus = $sale->status->value ?? (string) $sale->status; @endphp
                                <span class="badge badge-soft-{{ $sStatus === 'completed' ? 'success' : ($sStatus === 'cancelled' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($sStatus) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No sales matching the selected filters and date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
