@extends('layouts.app')

@section('title', 'Customer Ledger - ' . $customer->name)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none">Customers</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.show', $customer) }}" class="text-decoration-none">{{ $customer->name }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Ledger</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1 text-body" style="letter-spacing: -0.025em;">Customer Transaction Ledger</h1>
            <p class="text-muted small mb-0">Chronological transaction statement and running receivable balance for {{ $customer->name }}.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('customer-payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-success btn-sm">
                <i class="bi bi-cash me-1"></i> Record Due Payment
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Statement
            </button>
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Customer Profile
            </a>
        </div>
    </div>

    <!-- CUSTOMER PROFILE SUMMARY CARD -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <div class="fw-bold text-body fs-5">{{ $customer->name }}</div>
                    <div class="text-muted small">Code: <strong class="text-body font-monospace">{{ $customer->customer_code }}</strong></div>
                    <div class="text-muted small">Phone: <strong class="text-body">{{ $customer->phone }}</strong></div>
                </div>
                <div class="col-md-9">
                    <div class="row g-2 text-center">
                        <div class="col-3">
                            <div class="p-2 rounded bg-body-tertiary border">
                                <div class="text-muted small">Opening Balance</div>
                                <div class="fw-bold text-body">৳{{ number_format($customer->opening_balance, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2 rounded bg-body-tertiary border">
                                <div class="text-muted small">Total Sales</div>
                                <div class="fw-bold text-primary">৳{{ number_format($customer->total_sales, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2 rounded bg-body-tertiary border">
                                <div class="text-muted small">Total Paid</div>
                                <div class="fw-bold text-success">৳{{ number_format($customer->total_paid, 2) }}</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2 rounded bg-body-tertiary border">
                                <div class="text-muted small">Outstanding Due</div>
                                <div class="fw-bold text-danger fs-5">৳{{ number_format($customer->outstanding_due, 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- LEDGER TABLE -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
            <span class="fw-semibold text-body">
                <i class="bi bi-journal-text me-1 text-primary"></i> Statement Entries ({{ count($ledger) }} records)
            </span>
            <span class="text-muted small">Running Balance (Debit - Credit)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase" style="letter-spacing: 0.03em;">
                        <tr>
                            <th class="ps-3" style="width: 12%;">Date</th>
                            <th style="width: 14%;">Type</th>
                            <th style="width: 16%;">Reference</th>
                            <th style="width: 26%;">Description</th>
                            <th class="text-end" style="width: 10%;">Debit (+)</th>
                            <th class="text-end" style="width: 10%;">Credit (-)</th>
                            <th class="text-end pe-3" style="width: 12%;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ledger as $row)
                            <tr>
                                <td class="ps-3 small text-muted">
                                    {{ $row['date'] }}
                                </td>
                                <td>
                                    @if($row['type'] === 'Sale Invoice')
                                        <span class="badge bg-primary-subtle text-primary">Sale Invoice</span>
                                    @elseif($row['type'] === 'Due Collection' || $row['type'] === 'POS Payment')
                                        <span class="badge bg-success-subtle text-success">{{ $row['type'] }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">{{ $row['type'] }}</span>
                                    @endif
                                </td>
                                <td class="small font-monospace fw-medium text-body">
                                    @if($row['sale'])
                                        <a href="{{ route('sales.show', $row['sale']) }}" class="text-decoration-none text-primary">
                                            {{ $row['reference'] }}
                                        </a>
                                    @else
                                        {{ $row['reference'] }}
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    {{ $row['description'] }}
                                </td>
                                <td class="text-end small fw-medium text-body">
                                    {{ $row['debit'] > 0 ? '৳' . number_format($row['debit'], 2) : '—' }}
                                </td>
                                <td class="text-end small fw-medium text-success">
                                    {{ $row['credit'] > 0 ? '৳' . number_format($row['credit'], 2) : '—' }}
                                </td>
                                <td class="text-end pe-3 fw-bold {{ $row['balance'] > 0 ? 'text-danger' : 'text-body' }}">
                                    ৳{{ number_format($row['balance'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-journal-x fs-1 opacity-50 mb-2"></i>
                                    <div>No ledger transactions logged for this customer</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
