@extends('layouts.app')

@section('title', 'Supplier Purchase Returns')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('returns') }}" class="text-decoration-none">Returns Hub</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Purchase Returns</li>
                </ol>
            </nav>
            <h2 class="h4 fw-bold mb-0 text-dark">
                <i class="bi bi-truck-flatbed text-primary me-2"></i>Supplier Purchase Returns
            </h2>
            <p class="text-muted small mb-0">Return received procurement stock, adjust supplier payables, and track supplier refunds</p>
        </div>
        <div>
            @can('purchase-return.create')
            <a href="{{ route('returns.purchases.create') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Create Purchase Return
            </a>
            @endcan
        </div>
    </div>

    <!-- Summary KPI Cards (Req 48) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Today's Returns</span>
                        <div class="badge bg-primary-subtle text-primary rounded-circle p-2">
                            <i class="bi bi-calendar-event fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-dark mb-0">{{ number_format($metrics['today_returns']) }}</h3>
                    <small class="text-muted">Procurements returned</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Total Return Value</span>
                        <div class="badge bg-warning-subtle text-warning rounded-circle p-2">
                            <i class="bi bi-cash fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-dark mb-0">৳{{ number_format($metrics['total_return_amount'], 2) }}</h3>
                    <small class="text-muted">Total returned value</small>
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
                    <small class="text-muted">Stock deducted</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Payable Reductions</span>
                        <div class="badge bg-info-subtle text-info rounded-circle p-2">
                            <i class="bi bi-receipt fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-info mb-0">৳{{ number_format($metrics['total_due_adjusted'], 2) }}</h3>
                    <small class="text-muted">Supplier bill offset</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold">Refund Receivable</span>
                        <div class="badge bg-danger-subtle text-danger rounded-circle p-2">
                            <i class="bi bi-wallet2 fs-6"></i>
                        </div>
                    </div>
                    <h3 class="h4 fw-bold text-danger mb-0">৳{{ number_format($metrics['total_refund_receivable'], 2) }}</h3>
                    <small class="text-muted">Supplier refund claim</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('returns.purchases.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Search by Return #, Purchase #, Supplier..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select bg-light">
                        <option value="">All Statuses</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="pending_approval" {{ request('status') === 'pending_approval' ? 'selected' : '' }}>Pending Approval</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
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
                        <a href="{{ route('returns.purchases.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Purchase Returns Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-4">Return Number</th>
                            <th>Purchase #</th>
                            <th>Supplier</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Return Amount</th>
                            <th>Payable Reduced</th>
                            <th>Refund Claim</th>
                            <th>Status</th>
                            <th>Processed By</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($returns as $ret)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('returns.purchases.show', $ret) }}" class="fw-bold text-primary text-decoration-none">
                                    {{ $ret->return_number }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('purchases.show', $ret->purchase_id) }}" class="fw-semibold text-dark text-decoration-none">
                                    <i class="bi bi-cart-check text-muted me-1"></i>{{ $ret->purchase->purchase_number }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('suppliers.show', $ret->supplier_id) }}" class="text-decoration-none fw-semibold">
                                    {{ $ret->supplier->company_name }}
                                </a>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $ret->return_date->format('M d, Y') }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $ret->items->count() }} items</span>
                            </td>
                            <td class="fw-bold text-dark">
                                ৳{{ number_format($ret->total_amount, 2) }}
                            </td>
                            <td>
                                @if($ret->due_adjusted > 0)
                                    <span class="text-info fw-semibold">-৳{{ number_format($ret->due_adjusted, 2) }}</span>
                                @else
                                    <span class="text-muted">৳0.00</span>
                                @endif
                            </td>
                            <td>
                                @if($ret->refund_amount > 0)
                                    <span class="text-danger fw-bold">৳{{ number_format($ret->refund_amount, 2) }}</span>
                                    <small class="badge bg-light text-muted d-block">{{ ucfirst($ret->refund_status) }}</small>
                                @else
                                    <span class="text-muted">৳0.00</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">Completed</span>
                            </td>
                            <td>
                                <small class="fw-semibold">{{ $ret->creator->name ?? 'System' }}</small>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('returns.purchases.show', $ret) }}" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="View Return Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-muted opacity-50"></i>
                                No supplier purchase returns found matching your filter criteria.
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
