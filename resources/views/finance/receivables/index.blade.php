@extends('layouts.app')

@section('title', 'Customer Receivables & Aging')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Customer Receivables &amp; Aging</h1>
            <p class="text-muted small mb-0">Track real customer outstanding dues, credit limits, and overdue aging buckets</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-people me-1"></i> Customer Directory
            </a>
        </div>
    </div>

    <!-- AGING STATS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100 border-start border-4 border-danger">
                <span class="text-muted small fw-semibold">Total Outstanding Receivables</span>
                <div class="display-6 fw-bold my-1 text-danger">
                    {{ number_format($totalReceivable, 2) }}
                </div>
                <span class="text-muted small">Real balance from sales &amp; opening dues</span>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold mb-2 d-block">Receivable Aging Buckets (Invoice Date Basis)</span>
                <div class="row g-2 text-center">
                    <div class="col">
                        <div class="p-2 rounded bg-light">
                            <div class="small text-muted">Current</div>
                            <div class="fw-bold text-success">{{ number_format($totalAging['current'], 2) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 rounded bg-light">
                            <div class="small text-muted">1–30 Days</div>
                            <div class="fw-bold text-primary">{{ number_format($totalAging['1_30'], 2) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 rounded bg-light">
                            <div class="small text-muted">31–60 Days</div>
                            <div class="fw-bold text-warning">{{ number_format($totalAging['31_60'], 2) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 rounded bg-light">
                            <div class="small text-muted">61–90 Days</div>
                            <div class="fw-bold text-danger">{{ number_format($totalAging['61_90'], 2) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 rounded bg-light">
                            <div class="small text-muted">90+ Days</div>
                            <div class="fw-bold text-danger font-monospace">{{ number_format($totalAging['90_plus'], 2) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CUSTOMERS WITH DUE TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-body border-0 py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Customers with Outstanding Dues</h5>
            <form method="GET" action="{{ route('finance.receivables.index') }}" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search customer..." value="{{ request('search') }}">
                <button type="submit" class="btn btn-sm btn-primary">Search</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Customer</th>
                        <th>Phone</th>
                        <th class="text-end">Total Sales</th>
                        <th class="text-end">Total Paid</th>
                        <th class="text-end">Outstanding Due</th>
                        <th class="text-end">Credit Limit</th>
                        <th>Aging Breakdown</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customersWithDue as $cust)
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('finance.receivables.show', $cust) }}" class="fw-bold text-decoration-none text-body">
                                    {{ $cust->name }}
                                </a>
                                <div class="small text-muted">{{ $cust->customer_code }}</div>
                            </td>
                            <td class="small">{{ $cust->phone ?: 'None' }}</td>
                            <td class="text-end font-monospace small">{{ number_format($cust->total_sales, 2) }}</td>
                            <td class="text-end font-monospace small text-success">{{ number_format($cust->total_paid, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-danger">{{ number_format($cust->outstanding_due, 2) }}</td>
                            <td class="text-end font-monospace small text-muted">
                                {{ (float)$cust->credit_limit > 0 ? number_format($cust->credit_limit, 2) : 'No Limit' }}
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border me-1" title="1-30 days">1-30d: {{ number_format($cust->computed_aging['1_30'], 0) }}</span>
                                <span class="badge bg-light text-dark border me-1" title="31-60 days">31-60d: {{ number_format($cust->computed_aging['31_60'], 0) }}</span>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="90+ days">90+d: {{ number_format($cust->computed_aging['90_plus'], 0) }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group">
                                    <a href="{{ route('finance.receivables.show', $cust) }}" class="btn btn-sm btn-outline-primary" title="View Statement & Collect">
                                        <i class="bi bi-journal-text me-1"></i> Statement
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>
                                Excellent! No customers currently have outstanding overdue balances.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
