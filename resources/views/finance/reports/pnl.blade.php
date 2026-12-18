@extends('layouts.app')

@section('title', 'Profit & Loss Statement')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2 no-print">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body">Profit &amp; Loss Foundation</h1>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">
                    <i class="bi bi-lock me-1"></i> Confidential Financial Statement
                </span>
            </div>
            <p class="text-muted small mb-0">
                Period: <strong>{{ $startDate->format('M d, Y') }}</strong> to <strong>{{ $endDate->format('M d, Y') }}</strong> &bull; Exact Historical Batch Cost of Goods Sold (COGS)
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Print Statement
            </button>
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- DATE RANGE FILTER -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.pnl') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-3">
                    <select name="range" class="form-select" onchange="if(this.value !== 'custom') this.form.submit(); else document.getElementById('customRangeFields').classList.remove('d-none');">
                        <option value="today" {{ $range === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="yesterday" {{ $range === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                        <option value="this_week" {{ $range === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $range === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="last_month" {{ $range === 'last_month' ? 'selected' : '' }}>Last Month</option>
                        <option value="custom" {{ $range === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                    </select>
                </div>

                <div class="col-12 col-md-7 {{ $range === 'custom' ? '' : 'd-none' }}" id="customRangeFields">
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="date" name="start_date" class="form-control" value="{{ $startDate->format('Y-m-d') }}">
                        </div>
                        <div class="col-6">
                            <input type="date" name="end_date" class="form-control" value="{{ $endDate->format('Y-m-d') }}">
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-arrow-repeat me-1"></i> Update
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- PROFIT & LOSS REPORT CARD -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-body col-12 col-lg-9 mx-auto">
        <div class="text-center border-bottom pb-3 mb-4">
            <h3 class="fw-bold mb-1 text-primary">SMART PHARMACY MANAGEMENT SYSTEM</h3>
            <h5 class="fw-semibold text-body mb-1">PROFIT &amp; LOSS STATEMENT</h5>
            <div class="text-muted small">For Period: {{ $startDate->format('F d, Y') }} &mdash; {{ $endDate->format('F d, Y') }}</div>
        </div>

        <table class="table table-bordered align-middle mb-4">
            <tbody>
                <!-- 1. REVENUE SECTION -->
                <tr class="table-light">
                    <th colspan="2" class="text-uppercase fw-bold text-primary">1. Revenue &amp; Net Sales</th>
                    <th class="text-end text-uppercase fw-bold text-primary">Amount</th>
                </tr>
                <tr>
                    <td class="ps-4">Gross Sales Revenue (Completed POS Sales)</td>
                    <td class="text-end font-monospace text-muted">{{ number_format($pnl['gross_sales'], 2) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">(-) Less: Sales Returns &amp; Customer Credit Notes</td>
                    <td class="text-end font-monospace text-danger">-{{ number_format($pnl['sales_returns'], 2) }}</td>
                    <td></td>
                </tr>
                <tr class="fw-bold bg-light">
                    <th>Net Sales Revenue</th>
                    <td></td>
                    <td class="text-end font-monospace fs-5 text-body">{{ number_format($pnl['net_sales'], 2) }}</td>
                </tr>

                <!-- 2. COST OF GOODS SOLD -->
                <tr class="table-light">
                    <th colspan="2" class="text-uppercase fw-bold text-primary">2. Cost of Goods Sold (COGS)</th>
                    <th class="text-end text-uppercase fw-bold text-primary">Amount</th>
                </tr>
                <tr>
                    <td class="ps-4">Historical Batch Purchase Cost of Sold Units</td>
                    <td class="text-end font-monospace text-muted">{{ number_format($pnl['original_cogs'], 2) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="ps-4 text-success">(+) Less: COGS Reversal from Returned Items</td>
                    <td class="text-end font-monospace text-success">-{{ number_format($pnl['return_cogs_reversal'], 2) }}</td>
                    <td></td>
                </tr>
                <tr class="fw-bold bg-light">
                    <th>Net Cost of Goods Sold</th>
                    <td></td>
                    <td class="text-end font-monospace fs-5 text-danger">-{{ number_format($pnl['cogs'], 2) }}</td>
                </tr>

                <!-- 3. GROSS PROFIT -->
                <tr class="table-success fw-bold fs-5">
                    <th>GROSS PROFIT</th>
                    <td class="text-center font-monospace small">Gross Margin: {{ $pnl['gross_margin_percent'] }}%</td>
                    <td class="text-end font-monospace text-success">{{ number_format($pnl['gross_profit'], 2) }}</td>
                </tr>

                <!-- 4. OTHER INCOME -->
                <tr class="table-light">
                    <th colspan="2" class="text-uppercase fw-bold text-primary">3. Other Operating Income</th>
                    <th class="text-end text-uppercase fw-bold text-primary">Amount</th>
                </tr>
                <tr>
                    <td class="ps-4">Non-Sales Manual Income (Consultation, Services, etc.)</td>
                    <td></td>
                    <td class="text-end font-monospace text-success">+{{ number_format($pnl['other_income'], 2) }}</td>
                </tr>

                <!-- 5. OPERATING EXPENSES -->
                <tr class="table-light">
                    <th colspan="2" class="text-uppercase fw-bold text-primary">4. Operating Expenses (Overheads)</th>
                    <th class="text-end text-uppercase fw-bold text-primary">Amount</th>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">Operating Overheads (Rent, Salary, Utilities, Bills)</td>
                    <td></td>
                    <td class="text-end font-monospace text-danger">-{{ number_format($pnl['operating_expenses'], 2) }}</td>
                </tr>

                <!-- 6. NET PROFIT / LOSS -->
                <tr class="{{ $pnl['net_profit'] >= 0 ? 'table-primary' : 'table-danger' }} fw-bold fs-4">
                    <th>NET OPERATING PROFIT / (LOSS)</th>
                    <td class="text-center font-monospace small">Net Margin: {{ $pnl['net_margin_percent'] }}%</td>
                    <td class="text-end font-monospace {{ $pnl['net_profit'] >= 0 ? 'text-primary' : 'text-danger' }}">
                        {{ number_format($pnl['net_profit'], 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- PAYMENT METHOD SUMMARY -->
        <h5 class="fw-bold mb-3 border-bottom pb-2">Payment Method Tender Distribution</h5>
        <div class="table-responsive mb-4">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Payment Method</th>
                        <th class="text-end">Sale Collection</th>
                        <th class="text-end">Due Collection</th>
                        <th class="text-end">Total Inflow</th>
                        <th class="text-end">Refunds / Outflow</th>
                        <th class="text-end">Net Movement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($paymentMethods as $pm)
                        <tr>
                            <td class="fw-semibold">{{ $pm['method']->name }}</td>
                            <td class="text-end font-monospace small">{{ number_format($pm['sale_collection'], 2) }}</td>
                            <td class="text-end font-monospace small">{{ number_format($pm['customer_collection'], 2) }}</td>
                            <td class="text-end font-monospace text-success fw-bold">+{{ number_format($pm['total_collection'], 2) }}</td>
                            <td class="text-end font-monospace text-danger">-{{ number_format($pm['total_outflow'], 2) }}</td>
                            <td class="text-end font-monospace fw-bold {{ $pm['net_movement'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($pm['net_movement'], 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row pt-5 mt-4 text-center">
            <div class="col-4 border-top pt-2 small text-muted">Accounts Officer</div>
            <div class="col-4 border-top pt-2 small text-muted">Internal Auditor</div>
            <div class="col-4 border-top pt-2 small text-muted">Managing Director</div>
        </div>
    </div>
</div>
@endsection
