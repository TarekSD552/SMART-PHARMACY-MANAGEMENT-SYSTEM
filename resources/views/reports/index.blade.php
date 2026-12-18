@extends('layouts.app')

@section('title', 'Reports Center')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Reports Center</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Production Grade</span>
            </div>
            <p class="text-muted small mb-0">
                Centralized financial, inventory, procurement, and clinical operational reporting intelligence.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('reports.custom') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-magic me-1"></i> Custom Report Builder
            </a>
            <a href="{{ route('analytics') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-graph-up text-primary me-1"></i> Smart Analytics
            </a>
        </div>
    </div>

    <!-- Quick Metric Cards Overview -->
    <div class="row g-3 mb-4">
        <!-- Sales Card -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-sales p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Period Sales</span>
                    <i class="bi bi-receipt-cutoff fs-4 text-primary"></i>
                </div>
                <div class="stat-value">{{ Setting::get('currency_symbol', '$') }}{{ number_format($salesSummary['net_sales'], 2) }}</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="text-muted small">{{ $salesSummary['sales_count'] }} transactions</span>
                    <a href="{{ route('reports.sales') }}" class="text-primary small fw-semibold text-decoration-none">View Report &rarr;</a>
                </div>
            </div>
        </div>

        <!-- Procurement Card -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-purchase p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Period Purchases</span>
                    <i class="bi bi-truck fs-4 text-success"></i>
                </div>
                <div class="stat-value">{{ Setting::get('currency_symbol', '$') }}{{ number_format($purchaseSummary['net_purchases'], 2) }}</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="text-muted small">{{ $purchaseSummary['purchase_count'] }} orders</span>
                    <a href="{{ route('reports.purchases') }}" class="text-success small fw-semibold text-decoration-none">View Report &rarr;</a>
                </div>
            </div>
        </div>

        <!-- Inventory Value Card -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-stock p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Stock Valuation</span>
                    <i class="bi bi-box-seam fs-4 text-info"></i>
                </div>
                <div class="stat-value">{{ Setting::get('currency_symbol', '$') }}{{ number_format($invSummary['total_cost_value'] ?? $invSummary['stock_cost_value'] ?? 0, 2) }}</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="text-muted small">{{ $invSummary['total_medicines'] }} catalog items</span>
                    <a href="{{ route('reports.inventory') }}" class="text-info small fw-semibold text-decoration-none">Valuation &rarr;</a>
                </div>
            </div>
        </div>

        <!-- Net Profit Card (RBAC Gated) -->
        <div class="col-12 col-sm-6 col-xl-3">
            @if($canProfit && $profitSummary)
                <div class="pharmacy-card stat-card card-color-profit p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="stat-title">Net Profit</span>
                        <i class="bi bi-piggy-bank fs-4 text-teal"></i>
                    </div>
                    <div class="stat-value">{{ Setting::get('currency_symbol', '$') }}{{ number_format($profitSummary['net_profit'], 2) }}</div>
                    <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                        <span class="badge badge-soft-success">{{ $profitSummary['net_margin_percent'] }}% margin</span>
                        <a href="{{ route('reports.profit') }}" class="text-teal small fw-semibold text-decoration-none">P&amp;L Analysis &rarr;</a>
                    </div>
                </div>
            @else
                <div class="pharmacy-card stat-card p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="stat-title text-muted">Stock Alerts</span>
                        <i class="bi bi-exclamation-triangle fs-4 text-warning"></i>
                    </div>
                    <div class="stat-value text-warning">{{ $nearExpiryCount + $expiredCount }}</div>
                    <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                        <span class="text-muted small">{{ $nearExpiryCount }} near expiry, {{ $expiredCount }} expired</span>
                        <a href="{{ route('reports.expiry') }}" class="text-warning small fw-semibold text-decoration-none">Expiry Desk &rarr;</a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- REPORT MODULE DIRECTORY (GROUPED CARDS) -->
    <div class="row g-4">
        <!-- GROUP 1: SALES & REVENUE -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-primary shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-primary-subtle text-primary">
                        <i class="bi bi-cart-check fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Sales &amp; Revenue</h5>
                        <span class="text-muted small">Transactional breakdown &amp; returns</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Filter dispensary sales by date range, customer profile, cashier, payment methods, and monitor net revenue after returns.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.sales') }}" class="btn btn-sm btn-outline-primary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-table me-2"></i> Comprehensive Sales Report</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('sales') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-receipt me-2"></i> Invoices Directory</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- GROUP 2: PURCHASES & PROCUREMENT -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-success shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-success-subtle text-success">
                        <i class="bi bi-truck fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Purchases &amp; Procurement</h5>
                        <span class="text-muted small">Vendor orders &amp; receiving</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Monitor purchase orders, incoming supplier batches, payment statuses, and net pharmaceutical procurement costs.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.purchases') }}" class="btn btn-sm btn-outline-success text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-table me-2"></i> Purchase Orders Report</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('reports.suppliers') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-cash-stack me-2"></i> Supplier Payable Report</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- GROUP 3: INVENTORY & STOCK -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-info shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-info-subtle text-info">
                        <i class="bi bi-boxes fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Inventory &amp; Valuation</h5>
                        <span class="text-muted small">Stock balance &amp; batch audit</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Cost valuation versus retail potential, stock movements ledger, fast/slow velocity, and stock replenishment shortages.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.inventory') }}" class="btn btn-sm btn-outline-info text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shield-check me-2"></i> Stock Valuation Report</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('reports.stock-movements') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-arrow-left-right me-2"></i> Stock Movement Ledger</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('reports.low-stock') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-exclamation-circle me-2"></i> Low &amp; Out of Stock</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- GROUP 4: PROFITABILITY & P&L (Strict RBAC) -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-teal shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-teal-subtle text-teal">
                        <i class="bi bi-cash-coin fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Profit &amp; P&amp;L Statements</h5>
                        <span class="text-muted small">Protected Financial Records</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Historical COGS calculation, Gross Margin, Operating Expenses, and formal Net Profit &amp; Loss statements.
                </p>
                @if($canProfit)
                    <div class="d-grid gap-2">
                        <a href="{{ route('reports.profit') }}" class="btn btn-sm btn-outline-teal text-start d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-graph-up-arrow me-2"></i> Gross &amp; Net Profit Report</span>
                            <i class="bi bi-chevron-right small"></i>
                        </a>
                        <a href="{{ route('reports.pnl') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-file-earmark-spreadsheet me-2"></i> Profit &amp; Loss Statement</span>
                            <i class="bi bi-chevron-right small"></i>
                        </a>
                    </div>
                @else
                    <div class="alert alert-secondary py-2 small mb-0">
                        <i class="bi bi-shield-lock me-1"></i> Requires <code>profit.view</code> permission.
                    </div>
                @endif
            </div>
        </div>

        <!-- GROUP 5: EXPIRY & PHARMACEUTICAL RISK -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-warning shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-warning-subtle text-warning">
                        <i class="bi bi-hourglass-split fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Expiry &amp; Waste Loss</h5>
                        <span class="text-muted small">Batch Risk Tracking</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Identify batches approaching expiry within configured threshold, expired stock quarantine, and cost loss valuation.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.expiry') }}" class="btn btn-sm btn-outline-warning text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-clock-history me-2"></i> Near Expiry &amp; Expired Report</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('recalls.index') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shield-x me-2"></i> Medicine Recall Center</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- GROUP 6: CUSTOMERS & RECEIVABLES -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-purple shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-purple-subtle text-purple">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Customers &amp; Receivables</h5>
                        <span class="text-muted small">Patient sales &amp; credit ledger</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Patient purchase histories, credit balances, customer dues, and payment collection reconciliation.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.customers') }}" class="btn btn-sm btn-outline-purple text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-person-lines-fill me-2"></i> Customer Due Ledger</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('finance.receivables.index') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-credit-card-2-front me-2"></i> Receivables Manager</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- GROUP 7: EXPENSES & CASH REGISTERS -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-danger shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-danger-subtle text-danger">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Expenses &amp; Cash Shifts</h5>
                        <span class="text-muted small">Disbursements &amp; POS Till</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Operating expenses by category, cash register opening/closing reconciliations, and till variances.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.expenses') }}" class="btn btn-sm btn-outline-danger text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-wallet2 me-2"></i> Expense Breakdown Report</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('reports.shifts') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-door-open me-2"></i> Cash Register Shifts</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- GROUP 8: MEDICINES & MOLECULES -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-primary shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-primary-subtle text-primary">
                        <i class="bi bi-capsule fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Medicine Performance</h5>
                        <span class="text-muted small">Generics, Categories &amp; MFRs</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Aggregated dispensed units, revenue, historical COGS, and return counts by medicine, generic name, category, and manufacturer.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.medicines') }}" class="btn btn-sm btn-outline-primary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-bar-chart me-2"></i> Medicine Sales Performance</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('lookup') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-search me-2"></i> Live Medicine Directory</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- GROUP 9: STAFF & OPERATIONS -->
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="pharmacy-card h-100 p-4 border-start border-4 border-secondary shadow-sm">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 p-2 bg-secondary-subtle text-secondary">
                        <i class="bi bi-person-badge fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-body">Staff &amp; Operations</h5>
                        <span class="text-muted small">Objective Cashier Activity</span>
                    </div>
                </div>
                <p class="text-muted small mb-3">
                    Objective operational metrics including transactions processed, revenue collected, and shifts logged without subjective rankings.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('reports.staff') }}" class="btn btn-sm btn-outline-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-person-check me-2"></i> Cashier Operational Activity</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                    <a href="{{ route('audit') }}" class="btn btn-sm btn-pharmacy-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-journal-text me-2"></i> Audit Trail</span>
                        <i class="bi bi-chevron-right small"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
