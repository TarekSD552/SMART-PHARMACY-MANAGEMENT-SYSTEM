@extends('layouts.app')

@section('title', 'Stock Movement Ledger')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('inventory') }}" class="text-decoration-none">Inventory</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Stock Ledger</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Stock Ledger &amp; Movement Audit</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Read-Only Audit Trail</span>
            </div>
            <p class="text-muted small mb-0">Complete historical transaction ledger of all inventory increments, dispensary deductions, returns and opening adjustments.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('medicines.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-capsule"></i>
                <span>Medicines Catalog</span>
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-indigo p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Ledger Movements</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $totalMovements }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-journal-text fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Cumulative Inbound</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($totalIn, 2) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-arrow-down-left-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Cumulative Outbound</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($totalOut, 2) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-arrow-up-right-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER / SEARCH PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('stock-movements.index') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Filter by Medicine</label>
                <select name="medicine_id" class="form-select">
                    <option value="">All Medicines</option>
                    @foreach($medicines as $med)
                        <option value="{{ $med->id }}" {{ request('medicine_id') == $med->id ? 'selected' : '' }}>
                            {{ $med->name }} ({{ $med->sku }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Movement Type</label>
                <select name="movement_type" class="form-select">
                    <option value="">All Types</option>
                    @foreach($movementTypes as $type)
                        <option value="{{ $type->value }}" {{ request('movement_type') === $type->value ? 'selected' : '' }}>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>

            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2 pt-4">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['medicine_id', 'movement_type', 'date_from', 'date_to']))
                    <a href="{{ route('stock-movements.index') }}" class="btn btn-pharmacy-secondary px-3" title="Clear Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- STOCK MOVEMENTS TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Timestamp</th>
                        <th>Medicine</th>
                        <th>Batch Lot</th>
                        <th>Movement Type</th>
                        <th class="text-end">Qty In</th>
                        <th class="text-end">Qty Out</th>
                        <th class="text-end">Net Delta</th>
                        <th class="text-end">Balance After</th>
                        <th>Reason / Reference</th>
                        <th class="text-end pe-3">Recorded By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $movement)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($movements->currentPage() - 1) * $movements->perPage() }}</td>
                            <td class="small text-muted">{{ $movement->created_at->format('M d, Y H:i:s') }}</td>
                            <td>
                                @if($movement->medicine)
                                    <a href="{{ route('medicines.show', $movement->medicine) }}" class="fw-semibold text-body text-decoration-none hover-primary">
                                        {{ $movement->medicine->name }}
                                    </a>
                                    <div class="text-muted small font-monospace">SKU: {{ $movement->medicine->sku }}</div>
                                @else
                                    <span class="text-muted small">Deleted Medicine</span>
                                @endif
                            </td>
                            <td>
                                @if($movement->batch)
                                    <span class="font-monospace text-body">{{ $movement->batch->batch_number }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1">
                                    {{ str_replace('_', ' ', strtoupper($movement->movement_type)) }}
                                </span>
                            </td>
                            <td class="text-end text-success fw-semibold">
                                {{ $movement->quantity_in > 0 ? '+' . number_format($movement->quantity_in, 2) : '—' }}
                            </td>
                            <td class="text-end text-danger fw-semibold">
                                {{ $movement->quantity_out > 0 ? '-' . number_format($movement->quantity_out, 2) : '—' }}
                            </td>
                            <td class="text-end">
                                <span class="badge bg-body-secondary text-body font-monospace">
                                    {{ $movement->base_quantity >= 0 ? '+' : '' }}{{ number_format($movement->base_quantity, 2) }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-body">
                                {{ number_format($movement->balance_after, 2) }}
                            </td>
                            <td class="small text-muted" style="max-width: 200px;">
                                {{ $movement->reason ?: 'Ledger entry' }}
                            </td>
                            <td class="text-end pe-3 small text-muted">
                                {{ $movement->user->name ?? 'System' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="bi bi-journal-text fs-1"></i></div>
                                <h6 class="fw-semibold text-body">No Stock Movement Records Found</h6>
                                <p class="text-muted small mb-0">Stock deltas are generated automatically when batches are created or sales are recorded.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($movements->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $movements->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
