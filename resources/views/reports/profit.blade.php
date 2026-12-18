@extends('layouts.app')

@section('title', 'Profit Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Gross &amp; Net Profit Report</h1>
                <span class="badge bg-teal-subtle text-teal border border-teal-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Audited historical profit analysis computed from historical COGS, operating overheads, and miscellaneous revenues.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
            </a>
            <a href="{{ request()->fullUrlWithQuery(['print' => '1']) }}" target="_blank" class="btn btn-pharmacy-secondary">
                <i class="bi bi-printer text-primary me-1"></i> Print Report
            </a>
            <a href="{{ route('reports.pnl', request()->query()) }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-file-text me-1"></i> View P&amp;L Statement
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="pharmacy-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('reports.profit') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Period Preset</label>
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
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Apply Filter</button>
                <a href="{{ route('reports.profit') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- 4 HERO METRIC TILES -->
    <div class="row g-3 mb-4">
        <!-- Net Sales -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-primary">
                <span class="text-muted small d-block mb-1">Net Sales Revenue</span>
                <div class="fs-4 fw-bold text-body">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_sales'], 2) }}</div>
                <div class="text-muted small mt-1">Gross {{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_sales'], 2) }} - Returns</div>
            </div>
        </div>
        <!-- COGS -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-warning">
                <span class="text-muted small d-block mb-1">Cost of Goods Sold (COGS)</span>
                <div class="fs-4 fw-bold text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['cogs'], 2) }}</div>
                <div class="text-muted small mt-1">Historical batch buy prices</div>
            </div>
        </div>
        <!-- Gross Profit -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-success">
                <span class="text-muted small d-block mb-1">Gross Profit</span>
                <div class="fs-4 fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_profit'], 2) }}</div>
                <div class="badge badge-soft-success mt-1">{{ $report['summary']['gross_margin_percent'] }}% Gross Margin</div>
            </div>
        </div>
        <!-- Net Profit -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-teal">
                <span class="text-muted small d-block mb-1">Net Profit / Loss</span>
                <div class="fs-4 fw-bold {{ $report['summary']['net_profit'] >= 0 ? 'text-teal' : 'text-danger' }}">
                    {{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_profit'], 2) }}
                </div>
                <div class="badge badge-soft-{{ $report['summary']['net_profit'] >= 0 ? 'teal' : 'danger' }} mt-1">
                    {{ $report['summary']['net_margin_percent'] }}% Net Margin
                </div>
            </div>
        </div>
    </div>

    <!-- FORMAL CALCULATION BREAKDOWN WATERFALL TABLE -->
    <div class="table-container-3d mb-4">
        <div class="card-header-clean">
            <div class="card-title-clean">
                <i class="bi bi-calculator text-primary"></i> Accounting Profit Reconciliation
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Financial Component</th>
                        <th>Classification</th>
                        <th class="text-end">Calculation Impact</th>
                        <th class="text-end">Balance Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-body"><i class="bi bi-cart me-2 text-primary"></i> Gross Dispensary Sales</td>
                        <td><span class="badge badge-soft-primary">Revenue Inflow</span></td>
                        <td class="text-end font-monospace text-success">+</td>
                        <td class="text-end font-monospace fw-semibold">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_sales'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-body ps-4"><i class="bi bi-arrow-return-left me-2 text-danger"></i> Less: Sales Returns</td>
                        <td><span class="badge badge-soft-danger">Contra Revenue</span></td>
                        <td class="text-end font-monospace text-danger">-</td>
                        <td class="text-end font-monospace text-danger">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['returns'], 2) }}</td>
                    </tr>
                    <tr class="table-active">
                        <td class="fw-bold text-primary"><i class="bi bi-check-circle me-2"></i> Net Sales Revenue</td>
                        <td><span class="badge bg-primary text-white">Net Revenue</span></td>
                        <td class="text-end font-monospace">=</td>
                        <td class="text-end font-monospace fw-bold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_sales'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-body ps-4"><i class="bi bi-box-seam me-2 text-warning"></i> Less: Cost of Goods Sold (COGS)</td>
                        <td><span class="badge badge-soft-warning">Direct Product Cost</span></td>
                        <td class="text-end font-monospace text-danger">-</td>
                        <td class="text-end font-monospace text-danger">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['cogs'], 2) }}</td>
                    </tr>
                    <tr class="table-active">
                        <td class="fw-bold text-success"><i class="bi bi-graph-up me-2"></i> Gross Profit</td>
                        <td><span class="badge bg-success text-white">Operating Margin</span></td>
                        <td class="text-end font-monospace">=</td>
                        <td class="text-end font-monospace fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_profit'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-body ps-4"><i class="bi bi-plus-circle me-2 text-info"></i> Plus: Other Operating Income</td>
                        <td><span class="badge badge-soft-info">Non-Sale Inflow</span></td>
                        <td class="text-end font-monospace text-success">+</td>
                        <td class="text-end font-monospace text-success">+{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['other_income'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-body ps-4"><i class="bi bi-dash-circle me-2 text-danger"></i> Less: Operating Expenses</td>
                        <td><span class="badge badge-soft-danger">Operating Overhead</span></td>
                        <td class="text-end font-monospace text-danger">-</td>
                        <td class="text-end font-monospace text-danger">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['expenses'], 2) }}</td>
                    </tr>
                    <tr style="border-top: 2px solid #0284c7; background: rgba(2, 132, 199, 0.05);">
                        <td class="fw-bold fs-6 text-teal"><i class="bi bi-piggy-bank-fill me-2"></i> NET PROFIT / LOSS</td>
                        <td><span class="badge bg-teal text-white">Bottom Line</span></td>
                        <td class="text-end font-monospace font-weight-bold">=</td>
                        <td class="text-end font-monospace fw-bold fs-6 {{ $report['summary']['net_profit'] >= 0 ? 'text-teal' : 'text-danger' }}">
                            {{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_profit'], 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
