@extends('layouts.app')

@section('title', 'Physical Stock Taking Sessions')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Stock Count / Physical Inventory</h2>
            <p class="text-muted small mb-0">Reconcile physical stock against system snapshot with strict variance tracking</p>
        </div>
        @can('stock-count.create')
        <a href="{{ route('inventory.stock-counts.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Start New Count Session
        </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Count Number</th>
                            <th>Date</th>
                            <th>Scope</th>
                            <th>Status</th>
                            <th>Auditor / Assigned</th>
                            <th class="text-center">Items Counted</th>
                            <th class="text-end">Net Diff ($)</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($counts as $count)
                        <tr>
                            <td class="ps-4 fw-bold font-monospace text-primary">
                                <a href="{{ route('inventory.stock-counts.show', $count) }}" class="text-decoration-none">
                                    {{ $count->count_number }}
                                </a>
                            </td>
                            <td>{{ $count->count_date ? $count->count_date->format('M d, Y') : 'N/A' }}</td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary">{{ $count->scope }}</span>
                            </td>
                            <td>
                                @if($count->status === 'DRAFT')
                                    <span class="badge bg-secondary">Draft</span>
                                @elseif($count->status === 'COUNTING')
                                    <span class="badge bg-primary">Counting In Progress</span>
                                @elseif($count->status === 'SUBMITTED')
                                    <span class="badge bg-warning text-dark">Submitted</span>
                                @elseif($count->status === 'APPROVED')
                                    <span class="badge bg-info text-dark">Approved</span>
                                @elseif($count->status === 'APPLIED')
                                    <span class="badge bg-success">Applied</span>
                                @elseif($count->status === 'CANCELLED')
                                    <span class="badge bg-danger">Cancelled</span>
                                @else
                                    <span class="badge bg-dark">{{ $count->status }}</span>
                                @endif
                            </td>
                            <td>{{ $count->assignedStaff->name ?? ($count->creator->name ?? 'System') }}</td>
                            <td class="text-center fw-semibold">{{ $count->items->count() }}</td>
                            <td class="text-end fw-bold {{ ($count->net_difference_amount ?? 0) < 0 ? 'text-danger' : (($count->net_difference_amount ?? 0) > 0 ? 'text-success' : 'text-muted') }}">
                                ${{ number_format($count->net_difference_amount ?? 0, 2) }}
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('inventory.stock-counts.show', $count) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> View & Reconcile
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-clipboard-check display-6 d-block mb-2 text-secondary opacity-50"></i>
                                No stock count sessions recorded yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($counts->hasPages())
        <div class="card-footer bg-transparent border-0 py-3">
            {{ $counts->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
