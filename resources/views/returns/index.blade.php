@extends('layouts.app')

@section('title', 'Returns & Refunds Command Center')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Returns &amp; Refunds</li>
                </ol>
            </nav>
            <h2 class="h4 fw-bold mb-0 text-dark">
                <i class="bi bi-arrow-counterclockwise text-danger me-2"></i>Returns &amp; Refunds Hub
            </h2>
            <p class="text-muted small mb-0">Traceable customer returns, stock restorations, supplier chargebacks, and refund settlements</p>
        </div>
        <div class="d-flex gap-2">
            @can('sales-return.create')
            <a href="{{ route('returns.sales.create') }}" class="btn btn-outline-danger shadow-sm">
                <i class="bi bi-person-x me-1"></i> New Sales Return
            </a>
            @endcan
            @can('purchase-return.create')
            <a href="{{ route('returns.purchases.create') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-truck-flatbed me-1"></i> New Purchase Return
            </a>
            @endcan
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Today's Customer Returns</span>
                        <div class="badge bg-danger-subtle text-danger rounded-circle p-2">
                            <i class="bi bi-bag-x fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-danger mb-0">{{ number_format($metrics['today_sales_returns']) }}</h3>
                    <small class="text-muted">Invoices adjusted</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Total Customer Returns</span>
                        <div class="badge bg-warning-subtle text-warning rounded-circle p-2">
                            <i class="bi bi-currency-dollar fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-dark mb-0">৳{{ number_format($metrics['total_sales_refunded'], 2) }}</h3>
                    <small class="text-muted">Gross credit &amp; refunds</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Cash Refunds Disbursed</span>
                        <div class="badge bg-danger-subtle text-danger rounded-circle p-2">
                            <i class="bi bi-cash-stack fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-danger mb-0">৳{{ number_format($metrics['total_cash_refunded'], 2) }}</h3>
                    <small class="text-muted">Cash &amp; digital outflow</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Today's Supplier Returns</span>
                        <div class="badge bg-info-subtle text-info rounded-circle p-2">
                            <i class="bi bi-box-arrow-left fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-info mb-0">{{ number_format($metrics['today_purchase_returns']) }}</h3>
                    <small class="text-muted">Procurements returned</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Total Supplier Returns</span>
                        <div class="badge bg-primary-subtle text-primary rounded-circle p-2">
                            <i class="bi bi-wallet2 fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-dark mb-0">৳{{ number_format($metrics['total_purchase_returned'], 2) }}</h3>
                    <small class="text-muted">Stock returned</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Supplier Refund Receivable</span>
                        <div class="badge bg-success-subtle text-success rounded-circle p-2">
                            <i class="bi bi-piggy-bank fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-success mb-0">৳{{ number_format($metrics['total_supplier_receivable'], 2) }}</h3>
                    <small class="text-muted">Claimable from suppliers</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-danger">
                        <i class="bi bi-person-x me-2"></i>Customer Sales Returns
                    </h5>
                    <a href="{{ route('returns.sales.index') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        View All ({{ $metrics['today_sales_returns'] }})
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th class="ps-4">Return #</th>
                                    <th>Invoice #</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentSalesReturns as $sr)
                                <tr>
                                    <td class="ps-4 fw-bold text-danger">{{ $sr->return_number }}</td>
                                    <td>
                                        <a href="{{ route('sales.show', $sr->sale_id) }}" class="text-decoration-none fw-semibold">
                                            {{ $sr->sale->invoice_number }}
                                        </a>
                                    </td>
                                    <td>{{ $sr->customer->name ?? 'Walk-in Customer' }}</td>
                                    <td class="fw-bold">৳{{ number_format($sr->total_refund_amount, 2) }}</td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Completed</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('returns.sales.show', $sr) }}" class="btn btn-sm btn-light border">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No sales returns recorded yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-truck-flatbed me-2"></i>Supplier Purchase Returns
                    </h5>
                    <a href="{{ route('returns.purchases.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        View All ({{ $metrics['today_purchase_returns'] }})
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th class="ps-4">Return #</th>
                                    <th>Purchase #</th>
                                    <th>Supplier</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentPurchaseReturns as $pr)
                                <tr>
                                    <td class="ps-4 fw-bold text-primary">{{ $pr->return_number }}</td>
                                    <td>
                                        <a href="{{ route('purchases.show', $pr->purchase_id) }}" class="text-decoration-none fw-semibold">
                                            {{ $pr->purchase->purchase_number }}
                                        </a>
                                    </td>
                                    <td>{{ $pr->supplier->company_name }}</td>
                                    <td class="fw-bold">৳{{ number_format($pr->total_amount, 2) }}</td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Completed</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('returns.purchases.show', $pr) }}" class="btn btn-sm btn-light border">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No purchase returns recorded yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
