@extends('layouts.app')

@section('title', 'Current Stock - Inventory')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}">Inventory</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Current Stock</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-box-seam text-primary"></i> Current Sellable Inventory
            </h3>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory.adjustments.create') }}" class="btn btn-outline-warning btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-sliders me-1"></i> Stock Adjustment
            </a>
            <a href="{{ route('inventory.reorder') }}" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-cart-plus me-1"></i> Reorder Hub
            </a>
        </div>
    </div>

    <!-- Search & Filters Card -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
        <form method="GET" action="{{ route('inventory.current-stock') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Search Medicine / SKU / Barcode</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Type name, generic, SKU..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                <select name="category_id" class="form-select bg-light">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Stock Status</label>
                <select name="stock_status" class="form-select bg-light">
                    <option value="">All Statuses</option>
                    <option value="in_stock" {{ request('stock_status') == 'in_stock' ? 'selected' : '' }}>In Stock (Healthy)</option>
                    <option value="low_stock" {{ request('stock_status') == 'low_stock' ? 'selected' : '' }}>Low Stock (&le; Reorder)</option>
                    <option value="out_of_stock" {{ request('stock_status') == 'out_of_stock' ? 'selected' : '' }}>Out of Stock (Zero)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 rounded-pill"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('inventory.current-stock') }}" class="btn btn-light rounded-pill"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Stock Table Card -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Medicine &amp; Generic</th>
                        <th>Manufacturer</th>
                        <th>SKU / Barcode</th>
                        <th class="text-end">Available Stock</th>
                        <th>Packaging Breakdown</th>
                        <th class="text-center">Batches</th>
                        <th>Nearest Expiry</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Cost Valuation</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($medicines as $med)
                        @php
                            $isOut = $med->computed_sellable_stock <= 0.0001;
                            $isLow = !$isOut && $med->computed_sellable_stock <= (float) $med->reorder_level;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $med->name }}</div>
                                <div class="small text-muted">{{ $med->generic_name ?? '—' }} ({{ $med->strength ?? '' }})</div>
                            </td>
                            <td><span class="small text-muted">{{ $med->manufacturer->name ?? '—' }}</span></td>
                            <td>
                                <div class="small font-monospace text-dark">{{ $med->sku }}</div>
                                <div class="small text-muted">{{ $med->barcode ?? '—' }}</div>
                            </td>
                            <td class="text-end">
                                <div class="fw-bold {{ $isOut ? 'text-danger' : ($isLow ? 'text-warning' : 'text-success') }}">
                                    {{ number_format($med->computed_sellable_stock) }}
                                </div>
                                <small class="text-muted">{{ $med->baseUnit->name ?? 'Units' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <i class="bi bi-box me-1 text-primary"></i> {{ $med->human_readable_stock }}
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('inventory.batches', ['search' => $med->name]) }}" class="badge bg-info-subtle text-info text-decoration-none rounded-pill px-2 py-1">
                                    {{ $med->active_batches_count }} lot(s)
                                </a>
                            </td>
                            <td>
                                @if($med->nearest_expiry)
                                    @php
                                        $days = (int) now()->diffInDays($med->nearest_expiry, false);
                                    @endphp
                                    <span class="badge {{ $days <= 30 ? 'bg-danger-subtle text-danger' : ($days <= 90 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success') }} rounded-pill">
                                        {{ $med->nearest_expiry->format('Y-m-d') }} ({{ $days }}d)
                                    </span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($isOut)
                                    <span class="badge bg-danger rounded-pill px-2 py-1">Out of Stock</span>
                                @elseif($isLow)
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1">Low Stock</span>
                                @else
                                    <span class="badge bg-success rounded-pill px-2 py-1">In Stock</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-dark">
                                ৳{{ number_format($med->inventory_cost_value, 2) }}
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('inventory.batches', ['search' => $med->name]) }}" class="btn btn-outline-secondary" title="View Batches">
                                        <i class="bi bi-layers"></i>
                                    </a>
                                    <a href="{{ route('inventory.adjustments.create') }}" class="btn btn-outline-warning" title="Adjust Stock">
                                        <i class="bi bi-sliders"></i>
                                    </a>
                                    <a href="{{ route('inventory.reorder', ['search' => $med->name]) }}" class="btn btn-outline-primary" title="Reorder">
                                        <i class="bi bi-cart-plus"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i> No medicines matched the specified search criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $medicines->links() }}
        </div>
    </div>
</div>
@endsection
