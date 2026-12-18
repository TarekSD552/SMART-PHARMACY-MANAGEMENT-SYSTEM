@extends('layouts.app')

@section('title', 'Supplier Payables & Aging')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Supplier Payables &amp; Aging</h1>
            <p class="text-muted small mb-0">Track real supplier payables from verified purchase receipts, payments, and aging</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
            <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-truck me-1"></i> Supplier Directory
            </a>
        </div>
    </div>

    <!-- AGING STATS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100 border-start border-4 border-danger">
                <span class="text-muted small fw-semibold">Total Outstanding Payables</span>
                <div class="display-6 fw-bold my-1 text-danger">
                    {{ number_format($totalPayable, 2) }}
                </div>
                <span class="text-muted small">Verified purchase debts to suppliers</span>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold mb-2 d-block">Payable Aging Buckets (Purchase Invoice Basis)</span>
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

    <!-- SUPPLIERS WITH PAYABLES TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-body border-0 py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Suppliers with Outstanding Payables</h5>
            <form method="GET" action="{{ route('finance.payables.index') }}" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search supplier..." value="{{ request('search') }}">
                <button type="submit" class="btn btn-sm btn-primary">Search</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Supplier</th>
                        <th>Contact / Phone</th>
                        <th class="text-end">Total Purchases</th>
                        <th class="text-end">Total Paid</th>
                        <th class="text-end">Outstanding Payable</th>
                        <th>Aging Breakdown</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliersWithDue as $supp)
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('finance.payables.show', $supp) }}" class="fw-bold text-decoration-none text-body">
                                    {{ $supp->company_name }}
                                </a>
                                <div class="small text-muted">{{ $supp->supplier_code }}</div>
                            </td>
                            <td class="small">{{ $supp->phone ?: 'None' }}</td>
                            <td class="text-end font-monospace small">{{ number_format($supp->total_purchases, 2) }}</td>
                            <td class="text-end font-monospace small text-success">{{ number_format($supp->total_paid, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-danger">{{ number_format($supp->outstanding_due, 2) }}</td>
                            <td class="small">
                                <span class="badge bg-light text-dark border me-1">1-30d: {{ number_format($supp->computed_aging['1_30'], 0) }}</span>
                                <span class="badge bg-light text-dark border me-1">31-60d: {{ number_format($supp->computed_aging['31_60'], 0) }}</span>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">90+d: {{ number_format($supp->computed_aging['90_plus'], 0) }}</span>
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('finance.payables.show', $supp) }}" class="btn btn-sm btn-outline-primary" title="View Statement & Pay">
                                    <i class="bi bi-journal-text me-1"></i> Statement
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-check-circle text-success fs-4 d-block mb-1"></i>
                                All supplier purchase invoices are completely paid! No outstanding payables.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
