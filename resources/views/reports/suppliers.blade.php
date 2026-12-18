@extends('layouts.app')

@section('title', 'Supplier & Payables Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Supplier &amp; Payables Report</h1>
                <span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Vendor Accounts</span>
            </div>
            <p class="text-muted small mb-0">
                Supplier procurement records, disbursements, credits, and current outstanding accounts payable obligations.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
            </a>
            <a href="{{ route('suppliers') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-truck me-1"></i> Supplier Network
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Registered Suppliers</span>
                <span class="fs-5 fw-bold text-body">{{ number_format($report['summary']['total_suppliers']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Vendors with Payable Due</span>
                <span class="fs-5 fw-bold text-warning">{{ number_format($report['summary']['suppliers_with_payable']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Purchases Billed</span>
                <span class="fs-5 fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_purchases'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-warning">
                <span class="text-muted small d-block mb-1">Outstanding Payables</span>
                <span class="fs-5 fw-bold text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_payable'], 2) }}</span>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-cash-stack text-indigo"></i> Supplier Payables Ledger
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Supplier Name</th>
                        <th>Contact / Phone</th>
                        <th>Email</th>
                        <th class="text-end">Total Purchased</th>
                        <th class="text-end">Total Paid</th>
                        <th class="text-end">Outstanding Payable</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['suppliers'] as $s)
                        <tr>
                            <td>
                                <div class="fw-bold text-body">{{ $s['name'] }}</div>
                            </td>
                            <td class="small text-muted">{{ $s['phone'] }}</td>
                            <td class="small text-muted">{{ $s['email'] }}</td>
                            <td class="text-end font-monospace fw-semibold">{{ Setting::get('currency_symbol', '$') }}{{ number_format($s['total_purchased'], 2) }}</td>
                            <td class="text-end font-monospace text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($s['total_paid'], 2) }}</td>
                            <td class="text-end font-monospace fw-bold {{ $s['payable_balance'] > 0 ? 'text-warning' : 'text-muted' }}">
                                {{ Setting::get('currency_symbol', '$') }}{{ number_format($s['payable_balance'], 2) }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('suppliers.show', $s['id']) }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-2" style="font-size: 0.75rem;">
                                    Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No supplier records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
