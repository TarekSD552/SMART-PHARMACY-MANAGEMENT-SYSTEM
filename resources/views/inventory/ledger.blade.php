@extends('layouts.app')

@section('title', 'Stock Movement Ledger - Inventory')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}">Inventory</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Stock Movement Ledger</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-journal-text text-primary"></i> Comprehensive Inventory Audit Trail
            </h3>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory.adjustments.create') }}" class="btn btn-outline-warning btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-sliders me-1"></i> Stock Adjustment
            </a>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
        <form method="GET" action="{{ route('inventory.ledger') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Search Keywords / Ref / Batch</label>
                <input type="text" name="search" class="form-control bg-light" placeholder="Search..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Medicine</label>
                <select name="medicine_id" class="form-select bg-light">
                    <option value="">All Medicines</option>
                    @foreach($medicines as $med)
                        <option value="{{ $med->id }}" {{ request('medicine_id') == $med->id ? 'selected' : '' }}>{{ $med->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Movement Type</label>
                <select name="movement_type" class="form-select bg-light">
                    <option value="">All Movements</option>
                    @foreach($movementTypes as $mt)
                        <option value="{{ $mt->value }}" {{ request('movement_type') == $mt->value ? 'selected' : '' }}>{{ $mt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                <input type="date" name="date_from" class="form-control bg-light" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 rounded-pill"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('inventory.ledger') }}" class="btn btn-light rounded-pill"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Ledger Table -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Medicine</th>
                        <th>Batch Number</th>
                        <th>Movement Type</th>
                        <th class="text-end">Qty In</th>
                        <th class="text-end">Qty Out</th>
                        <th class="text-end">Running Balance</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Valuation</th>
                        <th>Staff</th>
                        <th>Reason / Transaction Reference</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $mv)
                        <tr>
                            <td class="text-muted small">{{ $mv->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $mv->medicine->name ?? 'N/A' }}</div>
                                <small class="text-muted">{{ $mv->medicine->baseUnit->name ?? 'Base Unit' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark font-monospace border px-2 py-1">
                                    {{ $mv->batch->batch_number ?? 'N/A' }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $typeValue = $mv->movement_type->value ?? $mv->movement_type;
                                    $isPositive = $mv->quantity_in > 0;
                                @endphp
                                <span class="badge {{ $isPositive ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-pill px-2 py-1">
                                    {{ $mv->movement_type->label() ?? $typeValue }}
                                </span>
                            </td>
                            <td class="text-end text-success fw-bold">
                                {{ $mv->quantity_in > 0 ? '+' . number_format($mv->quantity_in, 2) : '—' }}
                            </td>
                            <td class="text-end text-danger fw-bold">
                                {{ $mv->quantity_out > 0 ? '-' . number_format($mv->quantity_out, 2) : '—' }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($mv->balance_after ?? 0, 2) }}
                            </td>
                            <td class="text-end text-muted small">৳{{ number_format($mv->unit_cost, 2) }}</td>
                            <td class="text-end fw-semibold text-dark">৳{{ number_format($mv->total_cost, 2) }}</td>
                            <td class="small">{{ $mv->user->name ?? 'System' }}</td>
                            <td class="small text-muted" style="max-width: 250px;">
                                {{ $mv->reason ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i> No stock movements found matching filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $movements->links() }}
        </div>
    </div>
</div>
@endsection
