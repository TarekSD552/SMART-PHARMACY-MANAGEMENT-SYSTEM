@extends('layouts.app')

@section('title', 'Financial & Accounts Dashboard')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Financial &amp; Accounts Dashboard</h1>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Live Financial Ledger</span>
            </div>
            <p class="text-muted small mb-0">
                Multi-wallet balances, real-time cash flows, customer receivables, supplier payables &bull; Double-entry verified
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('finance.accounts.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-plus-circle"></i>
                <span>Add Account</span>
            </a>
            <a href="{{ route('finance.transfers.create') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left-right text-primary"></i>
                <span>Fund Transfer</span>
            </a>
            <a href="{{ route('finance.expenses.create') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-wallet2 text-danger"></i>
                <span>Record Expense</span>
            </a>
            <a href="{{ route('finance.income.create') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-cash-stack text-success"></i>
                <span>Record Income</span>
            </a>
            @if($canViewProfit)
            <a href="{{ route('finance.pnl') }}" class="btn btn-outline-primary">
                <i class="bi bi-graph-up-arrow"></i>
                <span>P&amp;L Statement</span>
            </a>
            @endif
        </div>
    </div>

    <!-- ROW 1: 4 WALLET & ACCOUNT BALANCES -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-sales stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Total Account Balance</span>
                        <div class="icon-box-3d"><i class="bi bi-bank2"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($totalAccountBalance, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <span class="badge bg-white text-primary fw-bold px-2 py-1 rounded-pill">Total Liquidity</span>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Across all active accounts</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-stock stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Cash Drawers / Vault</span>
                        <div class="icon-box-3d"><i class="bi bi-cash"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($cashBalance, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <span class="badge bg-white text-success fw-bold px-2 py-1 rounded-pill">Physical Cash</span>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Drawers &amp; dispensary cash</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-purchase stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Bank Accounts</span>
                        <div class="icon-box-3d"><i class="bi bi-building"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($bankBalance, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <span class="badge bg-white text-info fw-bold px-2 py-1 rounded-pill">Commercial Banks</span>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Checking &amp; card settlements</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-medicines stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Digital MFS Wallets</span>
                        <div class="icon-box-3d"><i class="bi bi-phone"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($digitalWalletBalance, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <span class="badge bg-white text-primary fw-bold px-2 py-1 rounded-pill">bKash / Nagad</span>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Merchant wallets balance</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 2: TODAY'S OPERATIONAL FLOWS & DUES -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-profit stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Today's Sales Collection</span>
                        <div class="icon-box-3d"><i class="bi bi-cart-check"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($todaySalesCollection, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <span class="badge bg-white text-success fw-bold px-2 py-1 rounded-pill">Paid Tender</span>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Real cash/digital collections</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-supplier-due stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Today's Expenses</span>
                        <div class="icon-box-3d"><i class="bi bi-credit-card-2-front"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($todayExpense, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <span class="badge bg-white text-danger fw-bold px-2 py-1 rounded-pill">Operating Outflow</span>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Paid overheads &amp; bills</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-customer-due stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Customer Receivables</span>
                        <div class="icon-box-3d"><i class="bi bi-person-exclamation"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($totalReceivable, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <a href="{{ route('finance.receivables.index') }}" class="badge bg-white text-warning fw-bold px-2 py-1 rounded-pill text-decoration-none">
                        View Aging &rarr;
                    </a>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Total customer due balance</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card pharmacy-card-hover card-variant-b card-color-expired stat-card">
                <div>
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <span class="stat-title">Supplier Payables</span>
                        <div class="icon-box-3d"><i class="bi bi-truck-flatbed"></i></div>
                    </div>
                    <div class="stat-value">{{ number_format($totalPayable, 2) }}</div>
                </div>
                <div class="stat-footer">
                    <a href="{{ route('finance.payables.index') }}" class="badge bg-white text-danger fw-bold px-2 py-1 rounded-pill text-decoration-none">
                        Disburse &rarr;
                    </a>
                    <span class="text-truncate ms-1" style="font-size: 0.74rem;">Pending supplier invoices</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 3: TODAY'S NET FLOW & OPTIONAL PROFIT KPI -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-body">Today's Net Cash Flow</h6>
                    <span class="badge {{ $todayNetCashFlow >= 0 ? 'bg-success' : 'bg-danger' }} rounded-pill">
                        {{ $todayNetCashFlow >= 0 ? '+ Inflow' : '- Outflow' }}
                    </span>
                </div>
                <div class="display-6 fw-bold mb-2 {{ $todayNetCashFlow >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ number_format($todayNetCashFlow, 2) }}
                </div>
                <div class="d-flex justify-content-between small text-muted border-top pt-2">
                    <span>Total Inflows: <strong>{{ number_format($dailySummary['total_inflow'], 2) }}</strong></span>
                    <span>Total Outflows: <strong>{{ number_format($dailySummary['total_outflow'], 2) }}</strong></span>
                </div>
            </div>
        </div>

        @if($canViewProfit && $monthPnl)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-body border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-body">This Month Net Operating Profit</h6>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">Accurate Historical COGS</span>
                </div>
                <div class="display-6 fw-bold mb-2 text-primary">
                    {{ number_format($monthPnl['net_profit'], 2) }}
                </div>
                <div class="d-flex justify-content-between small text-muted border-top pt-2">
                    <span>Gross Profit: <strong>{{ number_format($monthPnl['gross_profit'], 2) }}</strong> ({{ $monthPnl['gross_margin_percent'] }}%)</span>
                    <span>Net Margin: <strong>{{ $monthPnl['net_margin_percent'] }}%</strong></span>
                </div>
            </div>
        </div>
        @endif

        <div class="col-12 {{ $canViewProfit && $monthPnl ? 'col-xl-4' : 'col-md-6 col-xl-8' }}">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-body">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold mb-0 text-body">Quick Navigation Hub</h6>
                    <i class="bi bi-compass text-muted"></i>
                </div>
                <div class="d-flex flex-wrap gap-2 pt-1">
                    <a href="{{ route('finance.accounts.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
                        <i class="bi bi-wallet me-1"></i> Account Directory
                    </a>
                    <a href="{{ route('finance.shifts.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
                        <i class="bi bi-clock-history me-1"></i> Cashier Shifts
                    </a>
                    <a href="{{ route('finance.transactions.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
                        <i class="bi bi-journal-text me-1"></i> Master Ledger
                    </a>
                    <a href="{{ route('finance.daily-summary') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
                        <i class="bi bi-calendar-day me-1"></i> Daily Summary
                    </a>
                    <a href="{{ route('finance.expenses.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
                        <i class="bi bi-cash-coin me-1"></i> Expenses List
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 4: RECENT FINANCIAL TRANSACTIONS LEDGER -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-body border-0 py-3 d-flex align-items-center justify-content-between">
            <div>
                <h5 class="fw-bold mb-0">Recent Financial Transactions</h5>
                <p class="text-muted small mb-0">Real-time money movements across accounts</p>
            </div>
            <a href="{{ route('finance.transactions.index') }}" class="btn btn-sm btn-outline-primary rounded-pill">
                View All Transactions &rarr;
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Date / Time</th>
                        <th>Account</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Balance After</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTransactions as $tx)
                        <tr>
                            <td class="ps-3 small text-muted">
                                {{ $tx->transaction_date ? $tx->transaction_date->format('Y-m-d H:i') : 'N/A' }}
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $tx->account->name }}</span>
                                <span class="badge bg-light text-dark border ms-1" style="font-size: 0.68rem;">{{ ucfirst(str_replace('_', ' ', $tx->account->type->value ?? $tx->account->type)) }}</span>
                            </td>
                            <td>
                                @if($tx->transaction_type->value ?? $tx->transaction_type === 'credit')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-arrow-down-left me-1"></i> Inflow
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-arrow-up-right me-1"></i> Outflow
                                    </span>
                                @endif
                            </td>
                            <td class="small">{{ $tx->description }}</td>
                            <td class="text-end fw-bold {{ ($tx->transaction_type->value ?? $tx->transaction_type) === 'credit' ? 'text-success' : 'text-danger' }}">
                                {{ ($tx->transaction_type->value ?? $tx->transaction_type) === 'credit' ? '+' : '-' }}{{ number_format($tx->amount, 2) }}
                            </td>
                            <td class="text-end font-monospace small">
                                {{ number_format($tx->balance_after, 2) }}
                            </td>
                            <td class="small text-muted">
                                {{ $tx->creator?->name ?? 'System' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No financial transactions recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
