@extends('layouts.app')

@section('title', 'Expiry Management & Loss Risk')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Expiry Management & Risk Analysis</h2>
            <p class="text-muted small mb-0">Monitor near-expiry windows, calculate financial exposure, and dispose of expired stock safely</p>
        </div>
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

    <!-- Expiry Exposure Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-danger-subtle border-start border-danger border-4">
                <span class="text-muted small">Confirmed Expired Stock Value</span>
                <h4 class="fw-bold mb-1 text-danger">${{ number_format($data['loss_amount'] ?? 0, 2) }}</h4>
                <small class="text-muted">{{ count($data['expired']) }} batches expired</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-warning-subtle border-start border-warning border-4">
                <span class="text-muted small">Critical Risk (<= 30 Days)</span>
                <h4 class="fw-bold mb-1 text-warning text-dark">${{ number_format($data['critical_risk_amount'] ?? 0, 2) }}</h4>
                <small class="text-muted">{{ count($data['critical']) }} batches expiring soon</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-info-subtle border-start border-info border-4">
                <span class="text-muted small">Warning Risk (31–90 Days)</span>
                <h4 class="fw-bold mb-1 text-info">${{ number_format($data['warning_risk_amount'] ?? 0, 2) }}</h4>
                <small class="text-muted">{{ count($data['warning']) }} batches</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-primary-subtle border-start border-primary border-4">
                <span class="text-muted small">Total Exposure (Risk + Loss)</span>
                <h4 class="fw-bold mb-1 text-primary">${{ number_format($data['total_exposure'] ?? 0, 2) }}</h4>
                <small class="text-muted">Includes expired & 90d window</small>
            </div>
        </div>
    </div>

    <!-- Expired Stock Table -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-x-octagon-fill me-2"></i>Expired Stock (Non-Sellable)</h5>
            <span class="badge bg-danger">{{ count($data['expired']) }} Batches</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Medicine</th>
                            <th>Batch</th>
                            <th>Expiry Date</th>
                            <th class="text-center">Physical Quantity</th>
                            <th class="text-end">Batch Cost</th>
                            <th class="text-end">Confirmed Loss</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['expired'] as $b)
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold text-dark d-block">{{ $b->medicine->name ?? 'N/A' }}</span>
                                <small class="text-muted">{{ $b->medicine->generic_name ?? '' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $b->batch_number }}</span>
                            </td>
                            <td>
                                <span class="badge bg-danger-subtle text-danger">{{ $b->expiry_date->format('M d, Y') }}</span>
                                <small class="text-danger d-block">Expired {{ abs($b->days_remaining) }} days ago</small>
                            </td>
                            <td class="text-center fw-bold">{{ number_format($b->available_quantity) }}</td>
                            <td class="text-end">${{ number_format($b->purchase_cost, 2) }}</td>
                            <td class="text-end fw-bold text-danger">${{ number_format($b->available_quantity * $b->purchase_cost, 2) }}</td>
                            <td class="text-end pe-4">
                                @can('expiry.process')
                                <form action="{{ route('inventory.expiry.dispose', $b) }}" method="POST" onsubmit="return confirm('Officially dispose of this expired batch? This writes off stock with a DISPOSAL ledger entry.');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash3"></i> Dispose Batch
                                    </button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-check-circle text-success me-1"></i> No expired batches found in the pharmacy!
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Critical Near Expiry Table (<= 30 Days) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-warning text-dark"><i class="bi bi-exclamation-triangle-fill me-2"></i>Critical Expiry (Expiring within 30 Days)</h5>
            <span class="badge bg-warning text-dark">{{ count($data['critical']) }} Batches</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Medicine</th>
                            <th>Batch</th>
                            <th>Expiry Date</th>
                            <th class="text-center">Days Remaining</th>
                            <th class="text-center">Quantity</th>
                            <th class="text-end">Batch Cost</th>
                            <th class="text-end pe-4">Potential Risk</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['critical'] as $b)
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold text-dark d-block">{{ $b->medicine->name ?? 'N/A' }}</span>
                                <small class="text-muted">{{ $b->medicine->generic_name ?? '' }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $b->batch_number }}</span>
                            </td>
                            <td>{{ $b->expiry_date->format('M d, Y') }}</td>
                            <td class="text-center">
                                <span class="badge bg-danger text-white">{{ $b->days_remaining }} days</span>
                            </td>
                            <td class="text-center fw-bold">{{ number_format($b->available_quantity) }}</td>
                            <td class="text-end">${{ number_format($b->purchase_cost, 2) }}</td>
                            <td class="text-end pe-4 fw-bold text-danger">${{ number_format($b->available_quantity * $b->purchase_cost, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No batches expiring within 30 days.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
