@extends('layouts.app')

@section('title', 'Session ' . $stockCount->count_number)

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="h3 fw-bold text-dark dark:text-white mb-0">{{ $stockCount->count_number }}</h2>
                @if($stockCount->status === 'DRAFT')
                    <span class="badge bg-secondary">Draft</span>
                @elseif($stockCount->status === 'COUNTING')
                    <span class="badge bg-primary">Counting In Progress</span>
                @elseif($stockCount->status === 'SUBMITTED')
                    <span class="badge bg-warning text-dark">Submitted</span>
                @elseif($stockCount->status === 'APPROVED')
                    <span class="badge bg-info text-dark">Approved</span>
                @elseif($stockCount->status === 'APPLIED')
                    <span class="badge bg-success">Applied</span>
                @elseif($stockCount->status === 'CANCELLED')
                    <span class="badge bg-danger">Cancelled</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Scope: {{ $stockCount->scope }} &bull; Date: {{ $stockCount->count_date ? $stockCount->count_date->format('M d, Y') : 'N/A' }} &bull; Staff: {{ $stockCount->assignedStaff->name ?? 'Unassigned' }}</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('inventory.stock-counts.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>

            @if(in_array($stockCount->status, ['DRAFT', 'COUNTING']))
                @can('stock-count.submit')
                <form action="{{ route('inventory.stock-counts.submit', $stockCount) }}" method="POST" onsubmit="return confirm('Submit this stock count for manager review/approval?');">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i> Submit Session
                    </button>
                </form>
                @endcan
            @endif

            @if($stockCount->status === 'SUBMITTED')
                @can('stock-count.approve')
                <form action="{{ route('inventory.stock-counts.approve', $stockCount) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve these count variances?');">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i> Approve Variances
                    </button>
                </form>
                @endcan
            @endif

            @if($stockCount->status === 'APPROVED')
                @can('stock-count.apply')
                <form action="{{ route('inventory.stock-counts.apply', $stockCount) }}" method="POST" onsubmit="return confirm('APPLY VARIANCES TO INVENTORY NOW? This creates official Gain/Loss stock movements.');">
                    @csrf
                    <button type="submit" class="btn btn-warning text-dark fw-bold">
                        <i class="bi bi-play-circle-fill me-1"></i> Apply Variances
                    </button>
                </form>
                @endcan
            @endif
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

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                <span class="text-muted small">Total Items Audited</span>
                <h4 class="fw-bold mb-0 text-dark">{{ $stockCount->items->count() }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-success-subtle border-start border-success border-4">
                <span class="text-muted small">Total Gain Amount</span>
                <h4 class="fw-bold mb-0 text-success">+${{ number_format($stockCount->total_gain_amount ?? 0, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-danger-subtle border-start border-danger border-4">
                <span class="text-muted small">Total Loss Amount</span>
                <h4 class="fw-bold mb-0 text-danger">-${{ number_format($stockCount->total_loss_amount ?? 0, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-primary-subtle border-start border-primary border-4">
                <span class="text-muted small">Net Discrepancy</span>
                <h4 class="fw-bold mb-0 {{ ($stockCount->net_difference_amount ?? 0) < 0 ? 'text-danger' : 'text-primary' }}">
                    ${{ number_format($stockCount->net_difference_amount ?? 0, 2) }}
                </h4>
            </div>
        </div>
    </div>

    <!-- Count Entries Table Form -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Snapshotted Items & Physical Counts</h5>
            @if(in_array($stockCount->status, ['DRAFT', 'COUNTING']))
                <span class="badge bg-info-subtle text-info border border-info">Edit physical quantities below and click Save</span>
            @endif
        </div>
        <div class="card-body p-0">
            <form action="{{ route('inventory.stock-counts.items.update', $stockCount) }}" method="POST">
                @csrf
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4">Medicine</th>
                                <th>Batch</th>
                                <th>Expiry</th>
                                <th class="text-center">System Snapshot</th>
                                <th class="text-center" style="width: 140px;">Physical Count</th>
                                <th class="text-center">Variance (Base)</th>
                                <th class="text-end">Batch Cost</th>
                                <th class="text-end">Value Diff</th>
                                <th class="pe-4" style="width: 200px;">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stockCount->items as $item)
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-bold text-dark d-block">{{ $item->medicine->name ?? 'N/A' }}</span>
                                    <small class="text-muted">{{ $item->medicine->generic_name ?? '' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">{{ $item->batch->batch_number ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <small class="text-muted">{{ $item->batch && $item->batch->expiry_date ? $item->batch->expiry_date->format('Y-m-d') : 'N/A' }}</small>
                                </td>
                                <td class="text-center fw-bold fs-6">
                                    {{ number_format($item->system_quantity) }}
                                </td>
                                <td class="text-center">
                                    @if(in_array($stockCount->status, ['DRAFT', 'COUNTING']))
                                        <input type="number" step="1" min="0" 
                                            name="items[{{ $item->id }}][physical_quantity]" 
                                            value="{{ old('items.' . $item->id . '.physical_quantity', $item->physical_quantity) }}" 
                                            class="form-control form-control-sm text-center fw-bold">
                                    @else
                                        <span class="fw-bold">{{ number_format($item->physical_quantity) }}</span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold {{ $item->variance < 0 ? 'text-danger' : ($item->variance > 0 ? 'text-success' : 'text-muted') }}">
                                    {{ $item->variance > 0 ? '+' : '' }}{{ number_format($item->variance) }}
                                </td>
                                <td class="text-end">
                                    ${{ number_format($item->batch->purchase_cost ?? 0, 2) }}
                                </td>
                                <td class="text-end fw-bold {{ $item->difference_amount < 0 ? 'text-danger' : ($item->difference_amount > 0 ? 'text-success' : 'text-muted') }}">
                                    ${{ number_format($item->difference_amount ?? 0, 2) }}
                                </td>
                                <td class="pe-4">
                                    @if(in_array($stockCount->status, ['DRAFT', 'COUNTING']))
                                        <input type="text" 
                                            name="items[{{ $item->id }}][notes]" 
                                            value="{{ old('items.' . $item->id . '.notes', $item->notes) }}" 
                                            class="form-control form-control-sm" placeholder="Discrepancy reason...">
                                    @else
                                        <small class="text-muted">{{ $item->notes ?: '—' }}</small>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">No items found in this count scope.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(in_array($stockCount->status, ['DRAFT', 'COUNTING']) && $stockCount->items->count() > 0)
                <div class="card-footer bg-light border-0 py-3 px-4 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i> Save Physical Counts & Update Variances
                    </button>
                </div>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
