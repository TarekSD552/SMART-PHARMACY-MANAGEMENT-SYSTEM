@extends('layouts.app')

@section('title', 'Stock Shortage & Out of Stock Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Stock Shortage &amp; Out of Stock Report</h1>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Replenishment Triggers</span>
            </div>
            <p class="text-muted small mb-0">
                Identify medicines depleted below reorder threshold or completely out of sellable stock.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('purchases.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-cart-plus me-1"></i> Create Purchase Order
            </a>
            <a href="{{ route('analytics') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-cpu me-1"></i> Reorder Recommendations
            </a>
        </div>
    </div>

    <!-- TABS -->
    <ul class="nav nav-pills mb-3 gap-2" id="stockShortageTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-pill px-4" id="low-tab" data-bs-toggle="pill" data-bs-target="#low-content" type="button" role="tab">
                <i class="bi bi-exclamation-triangle me-1"></i> Low Stock ({{ count($lowStock['items']) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill px-4" id="oos-tab" data-bs-toggle="pill" data-bs-target="#oos-content" type="button" role="tab">
                <i class="bi bi-x-octagon me-1"></i> Out of Stock ({{ count($outOfStock['items']) }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="stockShortageTabsContent">
        <!-- 1. LOW STOCK TAB -->
        <div class="tab-pane fade show active" id="low-content" role="tabpanel">
            <div class="table-container-3d">
                <div class="card-header-clean d-flex justify-content-between align-items-center">
                    <div class="card-title-clean text-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i> Medicines Below Reorder Threshold
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Category</th>
                                <th class="text-end">Current Stock</th>
                                <th class="text-end">Reorder Level</th>
                                <th class="text-end">Stock Shortage</th>
                                <th class="text-end">Suggested Reorder Qty</th>
                                <th>Primary Supplier</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lowStock['items'] as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $item['name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $item['generic'] }}</div>
                                    </td>
                                    <td><span class="category-pill">{{ $item['category'] }}</span></td>
                                    <td class="text-end font-monospace fw-bold text-danger">{{ $item['current_stock'] }}</td>
                                    <td class="text-end font-monospace">{{ $item['reorder_level'] }}</td>
                                    <td class="text-end font-monospace text-warning fw-semibold">-{{ $item['shortage'] }}</td>
                                    <td class="text-end font-monospace text-success fw-bold">{{ $item['suggested_reorder_qty'] }}</td>
                                    <td class="small text-muted">{{ $item['supplier'] }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('purchases.create') }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-2" style="font-size: 0.75rem;">
                                            Order PO
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-check-circle-fill text-success fs-2 d-block mb-2"></i>
                                        All medicine inventory is comfortably above reorder levels.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. OUT OF STOCK TAB -->
        <div class="tab-pane fade" id="oos-content" role="tabpanel">
            <div class="table-container-3d">
                <div class="card-header-clean d-flex justify-content-between align-items-center">
                    <div class="card-title-clean text-danger">
                        <i class="bi bi-x-octagon-fill"></i> Medicines with Zero Sellable Inventory
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Category</th>
                                <th>Generic Molecule</th>
                                <th>Manufacturer</th>
                                <th class="text-center">Sellable Stock</th>
                                <th class="text-end">Reorder Level</th>
                                <th>Preferred Supplier</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($outOfStock['items'] as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $item['name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">SKU: {{ $item['sku'] }}</div>
                                    </td>
                                    <td><span class="category-pill">{{ $item['category'] }}</span></td>
                                    <td class="small text-body">{{ $item['generic'] }}</td>
                                    <td class="small text-muted">{{ $item['manufacturer'] }}</td>
                                    <td class="text-center font-monospace fw-bold text-danger">
                                        <span class="badge badge-soft-danger px-2 py-1">0 UNITS</span>
                                    </td>
                                    <td class="text-end font-monospace">{{ $item['reorder_level'] }}</td>
                                    <td class="small text-muted">{{ $item['supplier'] }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('purchases.create') }}" class="btn btn-sm btn-primary py-1 px-3" style="font-size: 0.75rem;">
                                            Procure
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-check-circle-fill text-success fs-2 d-block mb-2"></i>
                                        Zero out-of-stock medicines in catalog.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
