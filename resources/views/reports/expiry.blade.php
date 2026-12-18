@extends('layouts.app')

@section('title', 'Expiry & Waste Loss Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Expiry &amp; Inventory Loss Report</h1>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">FEFO Vigilance</span>
            </div>
            <p class="text-muted small mb-0">
                Near expiry batches approaching cutoff, quarantined expired stock, and estimated purchase cost value at risk.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('recalls') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-shield-x text-danger me-1"></i> Medicine Recall Center
            </a>
            <a href="{{ route('inventory') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-boxes me-1"></i> Inventory Desk
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-warning">
                <span class="text-muted small d-block mb-1">Near Expiry Batches (&lt; {{ $nearExpiryDays }}d)</span>
                <div class="fs-4 fw-bold text-warning">{{ count($nearExpiry['batches']) }}</div>
                <div class="text-muted small mt-1">Requires immediate sales dispensing</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-warning">
                <span class="text-muted small d-block mb-1">Stock Cost at Expiry Risk</span>
                <div class="fs-4 fw-bold text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($nearExpiry['total_cost_value'], 2) }}</div>
                <div class="text-muted small mt-1">At batch buy price</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-danger">
                <span class="text-muted small d-block mb-1">Expired Batches (Blocked)</span>
                <div class="fs-4 fw-bold text-danger">{{ count($expired['batches']) }}</div>
                <div class="text-muted small mt-1">Quarantined from sale</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card p-3 border-start border-4 border-danger">
                <span class="text-muted small d-block mb-1">Total Expiry Cost Loss</span>
                <div class="fs-4 fw-bold text-danger">{{ Setting::get('currency_symbol', '$') }}{{ number_format($expired['total_cost_loss'], 2) }}</div>
                <div class="text-muted small mt-1">Realized inventory write-down</div>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <ul class="nav nav-pills mb-3 gap-2" id="expiryTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-pill px-4" id="near-tab" data-bs-toggle="pill" data-bs-target="#near-content" type="button" role="tab">
                <i class="bi bi-hourglass-split me-1"></i> Near Expiry ({{ count($nearExpiry['batches']) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill px-4" id="expired-tab" data-bs-toggle="pill" data-bs-target="#expired-content" type="button" role="tab">
                <i class="bi bi-shield-x me-1"></i> Expired Stock ({{ count($expired['batches']) }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="expiryTabsContent">
        <!-- 1. NEAR EXPIRY TAB -->
        <div class="tab-pane fade show active" id="near-content" role="tabpanel">
            <div class="table-container-3d">
                <div class="card-header-clean d-flex justify-content-between align-items-center">
                    <div class="card-title-clean text-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i> Batches Expiring in less than {{ $nearExpiryDays }} Days
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Batch No</th>
                                <th>Expiry Date</th>
                                <th class="text-center">Days Remaining</th>
                                <th class="text-end">Current Stock</th>
                                <th class="text-end">Unit Cost</th>
                                <th class="text-end">Cost Value at Risk</th>
                                <th>Supplier</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($nearExpiry['batches'] as $b)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $b['medicine_name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $b['generic'] }}</div>
                                    </td>
                                    <td><span class="badge badge-soft-secondary font-monospace">{{ $b['batch_number'] }}</span></td>
                                    <td><span class="badge badge-soft-warning">{{ $b['expiry_date'] }}</span></td>
                                    <td class="text-center font-monospace fw-bold text-danger">{{ $b['days_remaining'] }}d</td>
                                    <td class="text-end font-monospace">{{ number_format($b['quantity']) }} pcs</td>
                                    <td class="text-end font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($b['unit_cost'], 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($b['cost_value'], 2) }}</td>
                                    <td class="small text-muted">{{ $b['supplier'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-shield-check text-success fs-2 d-block mb-2"></i>
                                        No active batches nearing expiry within {{ $nearExpiryDays }} days.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. EXPIRED TAB -->
        <div class="tab-pane fade" id="expired-content" role="tabpanel">
            <div class="table-container-3d">
                <div class="card-header-clean d-flex justify-content-between align-items-center">
                    <div class="card-title-clean text-danger">
                        <i class="bi bi-x-octagon-fill"></i> Expired Stock (Blocked from POS Dispensing)
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Batch No</th>
                                <th>Expired Date</th>
                                <th class="text-center">Days Overdue</th>
                                <th class="text-end">Unsold Stock</th>
                                <th class="text-end">Unit Cost</th>
                                <th class="text-end">Realized Cost Loss</th>
                                <th>Status / Disposal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expired['batches'] as $b)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $b['medicine_name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $b['generic'] }}</div>
                                    </td>
                                    <td><span class="badge badge-soft-secondary font-monospace">{{ $b['batch_number'] }}</span></td>
                                    <td><span class="badge badge-soft-danger">{{ $b['expiry_date'] }}</span></td>
                                    <td class="text-center font-monospace fw-bold text-danger">{{ $b['days_past_expiry'] }}d ago</td>
                                    <td class="text-end font-monospace">{{ number_format($b['quantity']) }} pcs</td>
                                    <td class="text-end font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($b['unit_cost'], 2) }}</td>
                                    <td class="text-end font-monospace fw-bold text-danger">{{ Setting::get('currency_symbol', '$') }}{{ number_format($b['cost_loss'], 2) }}</td>
                                    <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ ucfirst($b['status']) }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="bi bi-check-circle-fill text-success fs-2 d-block mb-2"></i>
                                        Zero expired batches in pharmacy storage.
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
