@extends('layouts.app')

@section('title', 'Profit & Loss Statement')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Profit &amp; Loss (P&amp;L) Statement</h1>
                <span class="badge bg-teal-subtle text-teal border border-teal-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Official statement of financial performance according to pharmaceutical accounting standards.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
            </a>
            <a href="{{ request()->fullUrlWithQuery(['print' => '1']) }}" target="_blank" class="btn btn-pharmacy-secondary">
                <i class="bi bi-printer text-primary me-1"></i> Print P&amp;L
            </a>
            <a href="{{ route('reports.profit', request()->query()) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-graph-up me-1"></i> Profit Analytics
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="pharmacy-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('reports.pnl') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Period Preset</label>
                <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="today" {{ ($filters['period'] ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="this_month" {{ ($filters['period'] ?? 'this_month') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_year" {{ ($filters['period'] ?? '') === 'this_year' ? 'selected' : '' }}>This Year</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Start Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">End Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Apply Range</button>
                <a href="{{ route('reports.pnl') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- STRUCTURED P&L STATEMENT SHEET -->
    <div class="pharmacy-card p-4 p-md-5 mx-auto shadow-sm" style="max-width: 900px;">
        <div class="text-center border-bottom pb-4 mb-4">
            <h3 class="fw-bold mb-1 text-body">{{ Setting::get('pharmacy_name', 'Smart Pharmacy Management System') }}</h3>
            <h5 class="text-primary fw-semibold mb-1">Statement of Profit and Loss</h5>
            <span class="text-muted small">For the period: <strong>{{ $report['date_range']['label'] }}</strong></span>
        </div>

        <!-- 1. REVENUE SECTION -->
        <div class="mb-4">
            <h6 class="text-uppercase fw-bold text-muted small border-bottom pb-2 mb-3">1. Revenue from Operations</h6>
            <div class="d-flex justify-content-between py-1">
                <span class="text-body">Gross Dispensary Sales</span>
                <span class="font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['revenue']['gross_sales'], 2) }}</span>
            </div>
            <div class="d-flex justify-content-between py-1 text-danger ps-3">
                <span>Less: Sales Returns &amp; Patient Refunds</span>
                <span class="font-monospace">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['revenue']['sales_returns'], 2) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-top fw-bold text-body mt-2">
                <span>Net Operating Revenue</span>
                <span class="font-monospace text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['revenue']['net_sales'], 2) }}</span>
            </div>
        </div>

        <!-- 2. COST OF GOODS SOLD SECTION -->
        <div class="mb-4">
            <h6 class="text-uppercase fw-bold text-muted small border-bottom pb-2 mb-3">2. Cost of Goods Sold (COGS)</h6>
            <div class="d-flex justify-content-between py-1 ps-3 text-danger">
                <span>Historical Product Acquisition Cost (Batch FEFO)</span>
                <span class="font-monospace">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['cogs']['total_cogs'], 2) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-top fw-bold bg-light p-2 rounded mt-2">
                <span class="text-success">GROSS PROFIT</span>
                <span class="font-monospace text-success fs-5">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['gross_profit'], 2) }}</span>
            </div>
        </div>

        <!-- 3. OPERATING EXPENSES SECTION -->
        <div class="mb-4">
            <h6 class="text-uppercase fw-bold text-muted small border-bottom pb-2 mb-3">3. Operating Expenses</h6>
            @forelse($report['expenses']['by_category'] as $catName => $amount)
                <div class="d-flex justify-content-between py-1 ps-3">
                    <span class="text-body">{{ $catName }}</span>
                    <span class="font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($amount, 2) }}</span>
                </div>
            @empty
                <div class="text-muted small ps-3">No operational expenses logged in this period.</div>
            @endforelse
            <div class="d-flex justify-content-between py-2 border-top fw-bold text-body mt-2">
                <span>Total Operating Expenses</span>
                <span class="font-monospace text-danger">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['expenses']['total_expenses'], 2) }}</span>
            </div>
        </div>

        <!-- 4. OTHER INCOME SECTION -->
        <div class="mb-4">
            <h6 class="text-uppercase fw-bold text-muted small border-bottom pb-2 mb-3">4. Other Operating &amp; Non-Operating Income</h6>
            <div class="d-flex justify-content-between py-1 ps-3">
                <span class="text-body">Miscellaneous Services &amp; Rebates</span>
                <span class="font-monospace text-success">+{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['other_income']['total_income'], 2) }}</span>
            </div>
        </div>

        <!-- 5. FINAL NET PROFIT / LOSS ROW -->
        <div class="p-3 rounded-3 border {{ $report['net_profit'] >= 0 ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' }} d-flex justify-content-between align-items-center mt-4">
            <div>
                <h5 class="fw-bold mb-0 {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                    NET PROFIT / (LOSS) FOR THE PERIOD
                </h5>
                <span class="small text-muted">Retained earnings impact</span>
            </div>
            <div class="fs-3 fw-bold font-monospace {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ Setting::get('currency_symbol', '$') }}{{ number_format($report['net_profit'], 2) }}
            </div>
        </div>
    </div>
</div>
@endsection
