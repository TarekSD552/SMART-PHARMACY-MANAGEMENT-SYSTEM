@extends('layouts.app')

@section('title', 'Batch-wise Stock - Inventory')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}">Inventory</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Batch Stock</li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-layers text-primary"></i> Batch-wise Lot Inventory
            </h3>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory.quarantine') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-shield-lock me-1"></i> Quarantine Hub
            </a>
            <a href="{{ route('inventory.expiry') }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-clock-history me-1"></i> Expiry Radar
            </a>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
        <form method="GET" action="{{ route('inventory.batches') }}" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Search Batch Number or Medicine</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Type batch lot # or medicine..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Filter by Lot Status</label>
                <select name="status" class="form-select bg-light">
                    <option value="">All Batches</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active &amp; Sellable</option>
                    <option value="near_expiry" {{ request('status') == 'near_expiry' ? 'selected' : '' }}>Near Expiry (&le; 90 Days)</option>
                    <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="quarantined" {{ request('status') == 'quarantined' ? 'selected' : '' }}>Quarantined / Blocked</option>
                    <option value="recalled" {{ request('status') == 'recalled' ? 'selected' : '' }}>Under Recall</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 rounded-pill"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('inventory.batches') }}" class="btn btn-light rounded-pill"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Batches Table -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Medicine</th>
                        <th>Batch Lot #</th>
                        <th>Mfg Date</th>
                        <th>Expiry Date</th>
                        <th class="text-end">Available Stock</th>
                        <th>Packaging Breakdown</th>
                        <th class="text-end">Cost Price</th>
                        <th class="text-end">Selling Price</th>
                        <th class="text-end">Stock Valuation</th>
                        <th class="text-center">Status</th>
                        <th>Supplier</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        @php
                            $days = $batch->days_remaining;
                            $isExpired = $batch->is_expired_calc;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $batch->medicine->name }}</div>
                                <small class="text-muted">{{ $batch->medicine->category->name ?? 'General' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark font-monospace border px-2 py-1 fs-6">
                                    {{ $batch->batch_number }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ $batch->manufacturing_date ? $batch->manufacturing_date->format('Y-m-d') : '—' }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $batch->expiry_date->format('Y-m-d') }}</div>
                                @if($isExpired)
                                    <span class="badge bg-danger-subtle text-danger rounded-pill">Expired ({{ abs($days) }}d ago)</span>
                                @elseif($days <= 30)
                                    <span class="badge bg-danger-subtle text-danger rounded-pill">Critical ({{ $days }}d left)</span>
                                @elseif($days <= 90)
                                    <span class="badge bg-warning-subtle text-warning rounded-pill">Warning ({{ $days }}d left)</span>
                                @else
                                    <span class="badge bg-success-subtle text-success rounded-pill">Healthy ({{ $days }}d)</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="fw-bold {{ (float)$batch->available_quantity <= 0 ? 'text-muted' : 'text-dark' }}">
                                    {{ number_format($batch->available_quantity) }}
                                </div>
                                <small class="text-muted">{{ $batch->medicine->baseUnit->name ?? 'Units' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    {{ $batch->human_readable }}
                                </span>
                            </td>
                            <td class="text-end text-muted">৳{{ number_format($batch->purchase_cost, 2) }}</td>
                            <td class="text-end fw-semibold text-dark">৳{{ number_format($batch->selling_price, 2) }}</td>
                            <td class="text-end fw-bold text-success">৳{{ number_format($batch->stock_valuation, 2) }}</td>
                            <td class="text-center">
                                @if($batch->is_recalled)
                                    <span class="badge bg-dark rounded-pill px-2 py-1"><i class="bi bi-shield-x me-1"></i> Recalled</span>
                                @elseif($batch->is_blocked)
                                    <span class="badge bg-secondary rounded-pill px-2 py-1"><i class="bi bi-shield-lock me-1"></i> Quarantined</span>
                                @elseif($isExpired)
                                    <span class="badge bg-danger rounded-pill px-2 py-1">Expired</span>
                                @elseif((float)$batch->available_quantity <= 0)
                                    <span class="badge bg-light text-muted border rounded-pill px-2 py-1">Depleted</span>
                                @elseif($days <= 90)
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1">Near Expiry</span>
                                @else
                                    <span class="badge bg-success rounded-pill px-2 py-1">Active</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $batch->supplier->company_name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i> No batches found matching the filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $batches->links() }}
        </div>
    </div>
</div>
@endsection
