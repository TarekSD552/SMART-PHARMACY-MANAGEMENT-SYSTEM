@extends('layouts.app')

@section('title', 'Stock Adjustments - Inventory')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}">Inventory</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Stock Adjustments</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-warning"></i> Controlled Stock Adjustments
            </h3>
        </div>
        <div>
            <a href="{{ route('inventory.adjustments.create') }}" class="btn btn-warning rounded-pill px-4 shadow-sm text-dark fw-semibold">
                <i class="bi bi-plus-circle me-1"></i> New Stock Adjustment
            </a>
        </div>
    </div>

    <!-- Adjustments Table -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Adjustment #</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th class="text-center">Items</th>
                        <th>Reason</th>
                        <th class="text-end">Total Valuation</th>
                        <th class="text-center">Status</th>
                        <th>Requested By</th>
                        <th>Approved / Applied By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustments as $adj)
                        <tr>
                            <td>
                                <a href="{{ route('inventory.adjustments.show', $adj->id) }}" class="fw-bold font-monospace text-decoration-none">
                                    {{ $adj->adjustment_number }}
                                </a>
                            </td>
                            <td class="text-muted small">{{ $adj->adjustment_date->format('Y-m-d') }}</td>
                            <td>
                                @if($adj->adjustment_type === 'increase')
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                        <i class="bi bi-arrow-up-circle me-1"></i> Adjustment In
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1">
                                        <i class="bi bi-arrow-down-circle me-1"></i> Adjustment Out
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border rounded-pill">{{ $adj->items_count }} item(s)</span>
                            </td>
                            <td class="text-dark small text-truncate" style="max-width: 200px;">{{ $adj->reason }}</td>
                            <td class="text-end fw-semibold text-dark">৳{{ number_format($adj->total_cost, 2) }}</td>
                            <td class="text-center">
                                @if($adj->status === 'applied')
                                    <span class="badge bg-success rounded-pill px-2 py-1">Applied</span>
                                @elseif($adj->status === 'approved')
                                    <span class="badge bg-info text-dark rounded-pill px-2 py-1">Approved</span>
                                @elseif($adj->status === 'pending_approval')
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1">Pending Approval</span>
                                @elseif($adj->status === 'rejected')
                                    <span class="badge bg-danger rounded-pill px-2 py-1">Rejected</span>
                                @else
                                    <span class="badge bg-secondary rounded-pill px-2 py-1">Draft</span>
                                @endif
                            </td>
                            <td class="small">{{ $adj->requestedBy->name ?? 'Staff' }}</td>
                            <td class="small text-muted">{{ $adj->appliedBy->name ?? ($adj->approvedBy->name ?? '—') }}</td>
                            <td class="text-end">
                                <a href="{{ route('inventory.adjustments.show', $adj->id) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i> No stock adjustments recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $adjustments->links() }}
        </div>
    </div>
</div>
@endsection
