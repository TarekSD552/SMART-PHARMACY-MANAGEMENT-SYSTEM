@extends('layouts.app')

@section('title', 'Customer & Receivables Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Customer &amp; Receivables Report</h1>
                <span class="badge bg-purple-subtle text-purple border border-purple-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Patient Ledger</span>
            </div>
            <p class="text-muted small mb-0">
                Detailed customer orders, payments collected, outstanding credit balances, and receivable ledger.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
            </a>
            <a href="{{ route('customers') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-people me-1"></i> Customer Management
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Registered Customers</span>
                <span class="fs-5 fw-bold text-body">{{ number_format($report['summary']['total_customers']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Customers with Due Balance</span>
                <span class="fs-5 fw-bold text-warning">{{ number_format($report['summary']['customers_with_due']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Sales to Customers</span>
                <span class="fs-5 fw-bold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_sales'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-warning">
                <span class="text-muted small d-block mb-1">Total Outstanding Due</span>
                <span class="fs-5 fw-bold text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_due'], 2) }}</span>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-person-lines-fill text-purple"></i> Patient Ledger &amp; Due Balances
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Customer / Patient</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th class="text-center">Orders Count</th>
                        <th class="text-end">Total Spent</th>
                        <th class="text-end">Total Paid</th>
                        <th class="text-end">Outstanding Due</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['customers'] as $c)
                        <tr>
                            <td>
                                <div class="fw-bold text-body">{{ $c['name'] }}</div>
                            </td>
                            <td class="small text-muted">{{ $c['phone'] }}</td>
                            <td class="small text-muted">{{ $c['email'] }}</td>
                            <td class="text-center">
                                <span class="badge badge-soft-secondary">{{ $c['orders_count'] }}</span>
                            </td>
                            <td class="text-end font-monospace fw-semibold">{{ Setting::get('currency_symbol', '$') }}{{ number_format($c['total_spent'], 2) }}</td>
                            <td class="text-end font-monospace text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($c['total_paid'], 2) }}</td>
                            <td class="text-end font-monospace fw-bold {{ $c['due_balance'] > 0 ? 'text-warning' : 'text-muted' }}">
                                {{ Setting::get('currency_symbol', '$') }}{{ number_format($c['due_balance'], 2) }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('customers.show', $c['id']) }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-2" style="font-size: 0.75rem;">
                                    Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No customer records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
