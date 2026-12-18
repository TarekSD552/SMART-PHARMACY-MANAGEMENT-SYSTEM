@extends('layouts.app')

@section('title', 'Customer Sales Returns')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('returns') }}" class="text-decoration-none">Returns Hub</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Sales Returns</li>
                </ol>
            </nav>
            <h2 class="h4 fw-bold mb-0 text-dark">
                <i class="bi bi-person-x text-danger me-2"></i>Sales Returns &amp; Customer Refunds
            </h2>
            <p class="text-muted small mb-0">Traceable customer returns, stock restorations, and due/cash settlements</p>
        </div>
        <div>
            @can('sales-return.create')
            <a href="{{ route('returns.sales.create') }}" class="btn btn-danger shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Create Sales Return
            </a>
            @endcan
        </div>
    </div>

    <!-- 5 KPI Summary Cards (Req 32) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Today's Returns</span>
                        <div class="badge bg-danger-subtle text-danger rounded-circle p-2">
                            <i class="bi bi-calendar-event fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-dark mb-0">{{ number_format($metrics['today_returns']) }}</h3>
                    <small class="text-muted">Recorded today</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Total Return Amount</span>
                        <div class="badge bg-warning-subtle text-warning rounded-circle p-2">
                            <i class="bi bi-cash fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-dark mb-0">৳{{ number_format($metrics['total_return_amount'], 2) }}</h3>
                    <small class="text-muted">All-time return value</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Completed Returns</span>
                        <div class="badge bg-success-subtle text-success rounded-circle p-2">
                            <i class="bi bi-check-circle fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-success mb-0">{{ number_format($metrics['completed_returns']) }}</h3>
                    <small class="text-muted">Finalized &amp; settled</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Due Reductions</span>
                        <div class="badge bg-primary-subtle text-primary rounded-circle p-2">
                            <i class="bi bi-receipt-cutoff fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-primary mb-0">৳{{ number_format($metrics['total_due_adjusted'], 2) }}</h3>
                    <small class="text-muted">Customer due offset</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Refund Amount</span>
                        <div class="badge bg-danger-subtle text-danger rounded-circle p-2">
                            <i class="bi bi-arrow-up-right-circle fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-danger mb-0">৳{{ number_format($metrics['total_refund_paid'], 2) }}</h3>
                    <small class="text-muted">Cash/Digital disbursed</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('returns.sales.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Search by Return #, Invoice #, Customer..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select bg-light">
                        <option value="">All Statuses</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="pending_approval" {{ request('status') === 'pending_approval' ? 'selected' : '' }}>Pending Approval</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="from_date" class="form-control bg-light" value="{{ request('from_date') }}" placeholder="From Date">
                </div>
                <div class="col-md-2">
                    <input type="date" name="to_date" class="form-control bg-light" value="{{ request('to_date') }}" placeholder="To Date">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100">Filter</button>
                    @if(request()->hasAny(['search', 'status', 'from_date', 'to_date']))
                        <a href="{{ route('returns.sales.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Returns Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-4">Return Number</th>
                            <th>Original Invoice</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Return Amount</th>
                            <th>Due Adjusted</th>
                            <th>Refund Paid</th>
                            <th>Status</th>
                            <th>Processed By</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($returns as $ret)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('returns.sales.show', $ret) }}" class="fw-bold text-danger text-decoration-none">
                                    {{ $ret->return_number }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('sales.show', $ret->sale_id) }}" class="fw-semibold text-dark text-decoration-none">
                                    <i class="bi bi-receipt text-muted me-1"></i>{{ $ret->sale->invoice_number }}
                                </a>
                            </td>
                            <td>
                                @if($ret->customer)
                                    <a href="{{ route('customers.show', $ret->customer_id) }}" class="text-decoration-none fw-semibold">
                                        {{ $ret->customer->name }}
                                    </a>
                                    <small class="text-muted d-block">{{ $ret->customer->phone }}</small>
                                @else
                                    <span class="text-muted">Walk-in Customer</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $ret->return_date->format('M d, Y') }}</span>
                                <small class="text-muted d-block">{{ $ret->return_date->format('h:i A') }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $ret->items->count() }} items</span>
                            </td>
                            <td class="fw-bold text-dark">
                                ৳{{ number_format($ret->total_refund_amount, 2) }}
                            </td>
                            <td>
                                @if($ret->due_adjusted > 0)
                                    <span class="text-primary fw-semibold">-৳{{ number_format($ret->due_adjusted, 2) }}</span>
                                @else
                                    <span class="text-muted">৳0.00</span>
                                @endif
                            </td>
                            <td>
                                @if($ret->refunded_amount > 0)
                                    <span class="text-danger fw-bold">৳{{ number_format($ret->refunded_amount, 2) }}</span>
                                @else
                                    <span class="text-muted">৳0.00</span>
                                @endif
                            </td>
                            <td>
                                @if($ret->status === 'completed')
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">Completed</span>
                                @elseif($ret->status === 'pending_approval')
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-1">Pending Approval</span>
                                @elseif($ret->status === 'approved')
                                    <span class="badge bg-info-subtle text-info rounded-pill px-3 py-1">Approved</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1">Rejected</span>
                                @endif
                            </td>
                            <td>
                                <small class="fw-semibold">{{ $ret->creator->name ?? 'System' }}</small>
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <a href="{{ route('returns.sales.show', $ret) }}" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('returns.sales.print', $ret) }}" target="_blank" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="Print Return Receipt">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-muted opacity-50"></i>
                                No customer sales returns found matching your filter criteria.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($returns->hasPages())
            <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
                <span class="small text-muted">
                    Showing {{ $returns->firstItem() }} to {{ $returns->lastItem() }} of {{ $returns->total() }} returns
                </span>
                {{ $returns->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
