@extends('layouts.app')

@section('title', 'Advanced Inventory Dashboard')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header with Quick Action Navigation -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-boxes text-primary"></i> Advanced Inventory Management
            </h3>
            <p class="text-muted small mb-0">Real-time batch stock tracking, valuation, physical stocktake, expiry monitoring, and recalls.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('inventory.current-stock') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-box-seam me-1"></i> Current Stock
            </a>
            <a href="{{ route('inventory.batches') }}" class="btn btn-outline-info btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-layers me-1"></i> Batches
            </a>
            <a href="{{ route('inventory.adjustments.create') }}" class="btn btn-outline-warning btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-sliders me-1"></i> Stock Adjustment
            </a>
            <a href="{{ route('inventory.stock-counts.create') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-clipboard-check me-1"></i> Stock Count
            </a>
            <a href="{{ route('inventory.expiry') }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-clock-history me-1"></i> Expiry Radar
            </a>
            <a href="{{ route('inventory.recalls.index') }}" class="btn btn-outline-dark btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-shield-x me-1"></i> Recalls
            </a>
            <a href="{{ route('inventory.reorder') }}" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-cart-plus me-1"></i> Reorder Hub
            </a>
        </div>
    </div>

    <!-- 12 Multi-Color 3D Summary Metric Cards -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Medicines (Blue) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #0d6efd !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Medicines</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill"><i class="bi bi-capsule"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-dark">{{ number_format($metrics['total_medicines']) }}</h4>
                <small class="text-muted">Master SKU entries</small>
            </div>
        </div>

        <!-- 2. Active Batches (Teal) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #20c997 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Batches</span>
                    <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-layers-half"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-dark">{{ number_format($metrics['total_batches']) }}</h4>
                <small class="text-muted">Active tracked lots</small>
            </div>
        </div>

        <!-- 3. Available Base Stock (Cyan) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #0dcaf0 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Sellable Stock</span>
                    <span class="badge bg-info-subtle text-info rounded-pill"><i class="bi bi-box-seam"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-dark">{{ number_format($metrics['total_available_stock']) }}</h4>
                <small class="text-muted">Base units in shelf</small>
            </div>
        </div>

        <!-- 4. Inventory Value (Emerald) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #198754 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Stock Value</span>
                    <span class="badge bg-success-subtle text-success rounded-pill">৳</span>
                </div>
                <h4 class="fw-bold mb-0 text-success">৳{{ number_format($metrics['inventory_value'], 2) }}</h4>
                <small class="text-muted">Purchase cost basis</small>
            </div>
        </div>

        <!-- 5. Low Stock Items (Amber) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #ffc107 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Low Stock</span>
                    <span class="badge bg-warning-subtle text-warning rounded-pill"><i class="bi bi-exclamation-triangle"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-warning">{{ number_format($metrics['low_stock_count']) }}</h4>
                <small class="text-muted">&le; Reorder threshold</small>
            </div>
        </div>

        <!-- 6. Out of Stock (Red) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #dc3545 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Out of Stock</span>
                    <span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-x-circle"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-danger">{{ number_format($metrics['out_of_stock_count']) }}</h4>
                <small class="text-muted">Zero sellable stock</small>
            </div>
        </div>

        <!-- 7. Near Expiry (Orange) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #fd7e14 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Near Expiry</span>
                    <span class="badge bg-warning-subtle text-warning rounded-pill"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-dark">{{ number_format($metrics['near_expiry_count']) }}</h4>
                <small class="text-muted">&le; 90 days to expiry</small>
            </div>
        </div>

        <!-- 8. Expired Stock (Rose/Maroon) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #d63384 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Expired Batches</span>
                    <span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-calendar-x"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-danger">{{ number_format($metrics['expired_count']) }}</h4>
                <small class="text-muted">Blocked from POS</small>
            </div>
        </div>

        <!-- 9. Damaged Stock (Dark Orange) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #e67e22 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Damaged Stock</span>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill"><i class="bi bi-heartbreak"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-dark">{{ number_format($metrics['damaged_units']) }}</h4>
                <small class="text-muted">Loss: ৳{{ number_format($metrics['damaged_cost'], 2) }}</small>
            </div>
        </div>

        <!-- 10. Quarantined / Blocked (Purple) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #6f42c1 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Quarantined</span>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill"><i class="bi bi-shield-lock"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-dark">{{ number_format($metrics['quarantined_units']) }}</h4>
                <small class="text-muted">Hold: ৳{{ number_format($metrics['quarantined_cost'], 2) }}</small>
            </div>
        </div>

        <!-- 11. Recalled Stock (Dark Violet) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #495057 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Recalled Batches</span>
                    <span class="badge bg-dark-subtle text-dark rounded-pill"><i class="bi bi-shield-x"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-dark">{{ number_format($metrics['recalled_units']) }}</h4>
                <small class="text-muted">Cost: ৳{{ number_format($metrics['recalled_cost'], 2) }}</small>
            </div>
        </div>

        <!-- 12. Estimated Expiry Risk (Reddish Pink) -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white" style="border-left: 4px solid #b02a37 !important;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold">Expiry Risk</span>
                    <span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-graph-down-arrow"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-danger">৳{{ number_format($metrics['potential_expiry_risk'], 2) }}</h4>
                <small class="text-muted">Confirmed: ৳{{ number_format($metrics['confirmed_expiry_loss'], 2) }}</small>
            </div>
        </div>
    </div>

    <!-- Charts & Category Distribution -->
    <div class="row g-3 mb-4">
        <!-- Stock Value by Category -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-pie-chart text-primary me-2"></i> Inventory Cost Valuation by Category
                    </h6>
                    <a href="{{ route('inventory.valuation') }}" class="btn btn-link btn-sm text-decoration-none p-0">View Full Valuation &rarr;</a>
                </div>
                <div style="height: 260px;">
                    <canvas id="categoryValuationChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Inventory Status Distribution -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-pie-chart-fill text-success me-2"></i> Stock Health Distribution
                    </h6>
                </div>
                <div style="height: 260px;">
                    <canvas id="stockHealthChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Real Operational Insights Tables -->
    <div class="row g-3 mb-4">
        <!-- Soonest Expiring Batches -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-clock-history text-danger me-2"></i> Soonest Expiring Batches
                    </h6>
                    <a href="{{ route('inventory.expiry') }}" class="btn btn-link btn-sm text-decoration-none p-0">View All Expiries &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Medicine</th>
                                <th>Batch</th>
                                <th>Expiry</th>
                                <th class="text-end">Stock</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($metrics['soonest_expiring'] as $batch)
                                @php
                                    $daysRemaining = (int) now()->diffInDays($batch->expiry_date, false);
                                    $isExpired = $daysRemaining < 0;
                                @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $batch->medicine->name }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $batch->batch_number }}</span></td>
                                    <td>
                                        <span class="badge {{ $isExpired ? 'bg-danger' : ($daysRemaining <= 30 ? 'bg-warning text-dark' : 'bg-info text-dark') }} rounded-pill">
                                            {{ $batch->expiry_date->format('Y-m-d') }} ({{ $isExpired ? 'Expired' : "{$daysRemaining}d" }})
                                        </span>
                                    </td>
                                    <td class="text-end">{{ number_format($batch->available_quantity) }} {{ $batch->medicine->baseUnit->name ?? '' }}</td>
                                    <td class="text-end fw-semibold text-danger">৳{{ number_format((float)$batch->available_quantity * (float)$batch->purchase_cost, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No expiring batches found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Lowest Stock / Reorder Suggestions -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-cart-plus text-warning me-2"></i> Low Stock &amp; Reorder Priority
                    </h6>
                    <a href="{{ route('inventory.reorder') }}" class="btn btn-link btn-sm text-decoration-none p-0">Reorder Hub &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Medicine</th>
                                <th>Category</th>
                                <th class="text-end">Current Stock</th>
                                <th class="text-end">Reorder Level</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($metrics['lowest_stock'] as $med)
                                <tr>
                                    <td class="fw-semibold">{{ $med->name }}</td>
                                    <td><span class="badge bg-light text-muted border">{{ $med->category->name ?? 'General' }}</span></td>
                                    <td class="text-end fw-bold {{ $med->isOutOfStock() ? 'text-danger' : 'text-warning' }}">
                                        {{ number_format((float)$med->batches->sum('available_quantity')) }}
                                    </td>
                                    <td class="text-end text-muted">{{ number_format($med->reorder_level) }}</td>
                                    <td class="text-center">
                                        @if($med->isOutOfStock())
                                            <span class="badge bg-danger rounded-pill">Out of Stock</span>
                                        @else
                                            <span class="badge bg-warning text-dark rounded-pill">Low Stock</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">All medicines have healthy inventory levels.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Stock Movements Audit Trail -->
    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-journal-text text-primary me-2"></i> Recent Stock Ledger Movements
            </h6>
            <a href="{{ route('inventory.ledger') }}" class="btn btn-link btn-sm text-decoration-none p-0">Full Stock Ledger &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Medicine</th>
                        <th>Batch</th>
                        <th>Type</th>
                        <th class="text-end">Qty In</th>
                        <th class="text-end">Qty Out</th>
                        <th class="text-end">Balance After</th>
                        <th>Staff</th>
                        <th>Reason / Reference</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($metrics['recent_movements'] as $mv)
                        <tr>
                            <td class="text-muted small">{{ $mv->created_at->format('M d, Y H:i') }}</td>
                            <td class="fw-semibold">{{ $mv->medicine->name ?? 'N/A' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $mv->batch->batch_number ?? 'N/A' }}</span></td>
                            <td>
                                <span class="badge {{ $mv->quantity_in > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-pill">
                                    {{ $mv->movement_type->label() ?? $mv->movement_type->value }}
                                </span>
                            </td>
                            <td class="text-end text-success fw-bold">{{ $mv->quantity_in > 0 ? '+' . number_format($mv->quantity_in, 2) : '—' }}</td>
                            <td class="text-end text-danger fw-bold">{{ $mv->quantity_out > 0 ? '-' . number_format($mv->quantity_out, 2) : '—' }}</td>
                            <td class="text-end fw-semibold">{{ number_format($mv->balance_after ?? 0, 2) }}</td>
                            <td class="small">{{ $mv->user->name ?? 'System' }}</td>
                            <td class="small text-muted text-truncate" style="max-width: 200px;">{{ $mv->reason ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-3">No inventory movements recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Category Valuation Chart
    const catData = @json($metrics['category_breakdown']);
    const catCtx = document.getElementById('categoryValuationChart');
    if (catCtx) {
        new Chart(catCtx, {
            type: 'bar',
            data: {
                labels: catData.map(c => c.name),
                datasets: [{
                    label: 'Inventory Value (৳)',
                    data: catData.map(c => c.value),
                    backgroundColor: [
                        '#0d6efd', '#20c997', '#0dcaf0', '#198754', '#ffc107',
                        '#fd7e14', '#6f42c1', '#d63384', '#6c757d'
                    ],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => '৳' + Number(value).toLocaleString()
                        }
                    }
                }
            }
        });
    }

    // 2. Stock Health Distribution Chart
    const healthCtx = document.getElementById('stockHealthChart');
    if (healthCtx) {
        new Chart(healthCtx, {
            type: 'doughnut',
            data: {
                labels: ['Healthy In Stock', 'Low Stock', 'Out of Stock', 'Near Expiry', 'Expired / Blocked'],
                datasets: [{
                    data: [
                        {{ max(0, $metrics['total_medicines'] - $metrics['low_stock_count'] - $metrics['out_of_stock_count']) }},
                        {{ $metrics['low_stock_count'] }},
                        {{ $metrics['out_of_stock_count'] }},
                        {{ $metrics['near_expiry_count'] }},
                        {{ $metrics['expired_count'] + $metrics['recalled_units'] }}
                    ],
                    backgroundColor: ['#198754', '#ffc107', '#dc3545', '#fd7e14', '#6f42c1']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12 } }
                }
            }
        });
    }
});
</script>
@endpush
@endsection
