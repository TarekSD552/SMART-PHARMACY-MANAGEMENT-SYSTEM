@extends('layouts.app')

@section('title', 'Daily Financial Summary - ' . $date->format('M d, Y'))

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2 no-print">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Daily Financial Summary</h1>
            <p class="text-muted small mb-0">Reconciled daily sales, customer dues, supplier payments, expenses, and net cash movement</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Print Summary
            </button>
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- DATE PICKER -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 no-print col-12 col-md-6 col-lg-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.daily-summary') }}" class="d-flex gap-2">
                <input type="date" name="date" class="form-control" value="{{ $date->format('Y-m-d') }}">
                <button type="submit" class="btn btn-primary"><i class="bi bi-calendar-check me-1"></i> Load</button>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-body col-12 col-lg-8 mx-auto">
        <div class="text-center border-bottom pb-3 mb-4">
            <h4 class="fw-bold mb-1 text-primary">SMART PHARMACY DISPENSARY</h4>
            <h5 class="fw-semibold text-body mb-1">DAILY FINANCIAL AUDIT SUMMARY</h5>
            <div class="text-muted small">Accounting Date: <strong>{{ $date->format('l, F d, Y') }}</strong></div>
        </div>

        <table class="table table-bordered align-middle mb-4">
            <tbody>
                <tr class="table-light">
                    <th colspan="2" class="text-uppercase fw-bold text-primary">Sales &amp; Revenue Reconciliation</th>
                    <th class="text-end text-uppercase fw-bold text-primary">Amount</th>
                </tr>
                <tr>
                    <td class="ps-4">Gross Sales Invoices</td>
                    <td class="text-end font-monospace">{{ number_format($summary['gross_sales'], 2) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">(-) Sales Returns</td>
                    <td class="text-end font-monospace text-danger">-{{ number_format($summary['sales_returns'], 2) }}</td>
                    <td></td>
                </tr>
                <tr class="fw-bold bg-light">
                    <th>Net Sales Revenue</th>
                    <td></td>
                    <td class="text-end font-monospace fs-5">{{ number_format($summary['net_sales'], 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-success">Actual Cash/MFS Payment Tender Collected on Sales</td>
                    <td></td>
                    <td class="text-end font-monospace text-success fw-bold">+{{ number_format($summary['sales_collection'], 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">Customer Receivables / Due Created Today</td>
                    <td></td>
                    <td class="text-end font-monospace text-danger">{{ number_format($summary['customer_due_created'], 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-success">Prior Customer Due Collected Today</td>
                    <td></td>
                    <td class="text-end font-monospace text-success fw-bold">+{{ number_format($summary['customer_due_collected'], 2) }}</td>
                </tr>

                <tr class="table-light">
                    <th colspan="2" class="text-uppercase fw-bold text-primary">Purchases &amp; Supplier Payables</th>
                    <th class="text-end text-uppercase fw-bold text-primary">Amount</th>
                </tr>
                <tr>
                    <td class="ps-4">Stock Purchases Received (Inventory Asset)</td>
                    <td class="text-end font-monospace">{{ number_format($summary['purchases'], 2) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="ps-4">(-) Purchase Returns to Suppliers</td>
                    <td class="text-end font-monospace">-{{ number_format($summary['purchase_returns'], 2) }}</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">Actual Supplier Payments Disbursed Today</td>
                    <td></td>
                    <td class="text-end font-monospace text-danger fw-bold">-{{ number_format($summary['supplier_payments'], 2) }}</td>
                </tr>

                <tr class="table-light">
                    <th colspan="2" class="text-uppercase fw-bold text-primary">Operating Outflows &amp; Other Inflows</th>
                    <th class="text-end text-uppercase fw-bold text-primary">Amount</th>
                </tr>
                <tr>
                    <td class="ps-4 text-success">(+) Other Non-Sales Manual Income</td>
                    <td></td>
                    <td class="text-end font-monospace text-success">+{{ number_format($summary['other_income'], 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">(-) Paid Operating Overheads / Expenses</td>
                    <td></td>
                    <td class="text-end font-monospace text-danger">-{{ number_format($summary['operating_expenses'], 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">(-) Customer Cash Refunds Disbursed</td>
                    <td></td>
                    <td class="text-end font-monospace text-danger">-{{ number_format($summary['customer_refunds'], 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-success">(+) Capital Injections / Cash In</td>
                    <td></td>
                    <td class="text-end font-monospace text-success">+{{ number_format($summary['manual_cash_in'], 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-danger">(-) Cash Out / Withdrawals</td>
                    <td></td>
                    <td class="text-end font-monospace text-danger">-{{ number_format($summary['manual_cash_out'], 2) }}</td>
                </tr>

                <tr class="{{ $summary['net_cash_flow'] >= 0 ? 'table-success' : 'table-danger' }} fw-bold fs-4">
                    <th colspan="2">NET LIQUIDITY / CASH FLOW TODAY</th>
                    <td class="text-end font-monospace {{ $summary['net_cash_flow'] >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $summary['net_cash_flow'] >= 0 ? '+' : '' }}{{ number_format($summary['net_cash_flow'], 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="row pt-5 mt-4 text-center">
            <div class="col-6 border-top pt-2 small text-muted">Audited By (Cashier / Accountant)</div>
            <div class="col-6 border-top pt-2 small text-muted">Manager / Pharmacy In-Charge</div>
        </div>
    </div>
</div>
@endsection
