@extends('layouts.app')

@section('title', 'Purchase Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Purchase &amp; Procurement Report</h1>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Supplier procurement invoices, received inventory consignments, payments and accounts payable.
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
        <form method="GET" action="{{ route('reports.purchases') }}" class="row g-2 align-items-end">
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

            <!-- Supplier Filter -->
            <div class="col-6 col-md-3 col-lg-3">
                <label class="form-label small text-muted mb-1">Supplier</label>
                <select name="supplier_id" class="form-select form-select-sm">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" {{ ($filters['supplier_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="received" {{ ($filters['status'] ?? '') === 'received' ? 'selected' : '' }}>Received</option>
                    <option value="ordered" {{ ($filters['status'] ?? '') === 'ordered' ? 'selected' : '' }}>Ordered</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                </select>
            </div>

            <!-- Filter Buttons -->
            <div class="col-12 col-md-3 col-lg-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100" title="Apply Filters">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="{{ route('reports.purchases') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- SUMMARY METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Purchases</span>
                <span class="fs-5 fw-bold text-body">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_purchases'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Purchase Returns</span>
                <span class="fs-5 fw-bold text-danger">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['returns'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center border border-success-subtle">
                <span class="text-muted small d-block mb-1">Net Procurement</span>
                <span class="fs-5 fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_purchases'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Paid Out</span>
                <span class="fs-5 fw-bold text-teal">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['paid'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Payable Due</span>
                <span class="fs-5 fw-bold text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['due'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Orders</span>
                <span class="fs-5 fw-bold text-primary">{{ $report['summary']['purchase_count'] }}</span>
            </div>
        </div>
    </div>

    <!-- PURCHASES TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-truck text-success"></i> Purchase Transactions Ledger
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Purchase Order</th>
                        <th>Date</th>
                        <th>Supplier</th>
                        <th>Received By</th>
                        <th class="text-end">Total Amount</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Due</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['purchases'] as $p)
                        <tr>
                            <td>
                                <a href="{{ route('purchases.show', $p->id) }}" class="fw-bold text-primary font-monospace text-decoration-none">
                                    {{ $p->purchase_number }} <i class="bi bi-box-arrow-up-right small"></i>
                                </a>
                            </td>
                            <td class="small text-muted">{{ $p->purchase_date?->format('M d, Y') ?? '—' }}</td>
                            <td>
                                <div class="fw-semibold text-body">{{ $p->supplier?->name ?? '—' }}</div>
                                @if($p->supplier?->phone)
                                    <div class="text-muted small" style="font-size: 0.72rem;">{{ $p->supplier->phone }}</div>
                                @endif
                            </td>
                            <td class="small text-body">{{ $p->receivedBy?->name ?? 'System' }}</td>
                            <td class="text-end font-monospace fw-bold text-body">{{ Setting::get('currency_symbol', '$') }}{{ number_format($p->grand_total ?? $p->total ?? 0, 2) }}</td>
                            <td class="text-end font-monospace text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($p->paid_amount ?? $p->paid ?? 0, 2) }}</td>
                            <td class="text-end font-monospace {{ ($p->due_amount ?? $p->due ?? 0) > 0 ? 'text-warning fw-semibold' : 'text-muted' }}">{{ Setting::get('currency_symbol', '$') }}{{ number_format($p->due_amount ?? $p->due ?? 0, 2) }}</td>
                            <td class="text-center">
                                @php $pStatus = $p->status->value ?? (string) $p->status; @endphp
                                <span class="badge badge-soft-{{ $pStatus === 'received' ? 'success' : ($pStatus === 'cancelled' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($pStatus) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No purchases recorded for the selected period and criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
