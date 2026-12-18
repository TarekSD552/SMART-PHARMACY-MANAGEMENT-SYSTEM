@extends('layouts.app')

@section('title', 'Adjustment ' . $adjustment->adjustment_number)

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="h3 fw-bold text-dark dark:text-white mb-0">{{ $adjustment->adjustment_number }}</h2>
                @if($adjustment->status === 'DRAFT')
                    <span class="badge bg-secondary">Draft</span>
                @elseif($adjustment->status === 'PENDING_APPROVAL')
                    <span class="badge bg-warning text-dark">Pending Approval</span>
                @elseif($adjustment->status === 'APPROVED')
                    <span class="badge bg-info text-dark">Approved</span>
                @elseif($adjustment->status === 'APPLIED')
                    <span class="badge bg-success">Applied</span>
                @else
                    <span class="badge bg-danger">{{ $adjustment->status }}</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Recorded on {{ $adjustment->adjustment_date ? $adjustment->adjustment_date->format('M d, Y') : 'N/A' }} by {{ $adjustment->creator->name ?? 'System' }}</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('inventory.adjustments.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>

            @if($adjustment->status === 'DRAFT')
                @can('inventory.adjustment.create')
                <form action="{{ route('inventory.adjustments.submit', $adjustment) }}" method="POST" onsubmit="return confirm('Submit this adjustment for review/approval?');">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i> Submit for Approval
                    </button>
                </form>
                @endcan
            @endif

            @if($adjustment->status === 'PENDING_APPROVAL')
                @can('inventory.adjustment.approve')
                <form action="{{ route('inventory.adjustments.approve', $adjustment) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve this stock adjustment?');">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i> Approve
                    </button>
                </form>
                <form action="{{ route('inventory.adjustments.reject', $adjustment) }}" method="POST" class="d-inline" onsubmit="return confirm('Reject this stock adjustment?');">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle me-1"></i> Reject
                    </button>
                </form>
                @endcan
            @endif

            @if($adjustment->status === 'APPROVED')
                @can('inventory.adjustment.apply')
                <form action="{{ route('inventory.adjustments.apply', $adjustment) }}" method="POST" onsubmit="return confirm('APPLY this adjustment now? This will permanently modify stock and write to the stock ledger.');">
                    @csrf
                    <button type="submit" class="btn btn-warning text-dark fw-bold">
                        <i class="bi bi-play-circle-fill me-1"></i> Apply to Stock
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

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0">Adjustment Details</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Medicine</span>
                            <span class="fw-bold text-dark dark:text-white fs-6">{{ $adjustment->medicine->name ?? 'N/A' }}</span>
                            <span class="text-muted small d-block">{{ $adjustment->medicine->generic_name ?? '' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Target Batch</span>
                            <span class="badge bg-light text-dark border px-2 py-1 fs-6 font-monospace">{{ $adjustment->batch->batch_number ?? 'N/A' }}</span>
                            <span class="text-muted small d-block">Expiry: {{ $adjustment->batch->expiry_date ? $adjustment->batch->expiry_date->format('M d, Y') : 'N/A' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Adjustment Type</span>
                            @if($adjustment->adjustment_type === 'INCREASE')
                                <span class="badge bg-success-subtle text-success fs-6"><i class="bi bi-plus-circle me-1"></i> Adjustment In (+)</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger fs-6"><i class="bi bi-dash-circle me-1"></i> Adjustment Out (-)</span>
                            @endif
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Reason</span>
                            <span class="fw-semibold">{{ $adjustment->reason }}</span>
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3 mb-3">
                        <table class="table table-bordered mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Entered Quantity</th>
                                    <th>Selected Unit</th>
                                    <th>Calculated Base Quantity</th>
                                    <th>Batch Cost</th>
                                    <th>Total Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold fs-5">{{ number_format($adjustment->quantity) }}</td>
                                    <td>{{ $adjustment->unit->name ?? 'Base Unit' }}</td>
                                    <td class="fw-bold fs-5 text-primary">{{ number_format($adjustment->base_quantity) }} {{ $adjustment->medicine->unit->name ?? 'units' }}</td>
                                    <td>${{ number_format($adjustment->batch->purchase_cost ?? 0, 2) }}</td>
                                    <td class="fw-bold">${{ number_format(($adjustment->batch->purchase_cost ?? 0) * $adjustment->base_quantity, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if($adjustment->reference_number)
                        <div class="mb-3">
                            <span class="text-muted small d-block">External Reference:</span>
                            <span class="fw-medium font-monospace">{{ $adjustment->reference_number }}</span>
                        </div>
                    @endif

                    @if($adjustment->notes)
                        <div class="p-3 bg-light rounded-3">
                            <span class="text-muted small d-block fw-semibold mb-1">Notes / Justification:</span>
                            <p class="mb-0 text-dark">{{ $adjustment->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0">Workflow & Traceability</h5>
                </div>
                <div class="card-body p-4">
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex align-items-start gap-3 mb-3">
                            <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="bi bi-pencil"></i>
                            </div>
                            <div>
                                <span class="fw-semibold d-block">Created</span>
                                <small class="text-muted">{{ $adjustment->creator->name ?? 'System' }} on {{ $adjustment->created_at->format('M d, Y H:i') }}</small>
                            </div>
                        </li>
                        @if($adjustment->approved_at)
                        <li class="d-flex align-items-start gap-3 mb-3">
                            <div class="rounded-circle bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="bi bi-check2"></i>
                            </div>
                            <div>
                                <span class="fw-semibold d-block">Approved</span>
                                <small class="text-muted">{{ $adjustment->approver->name ?? 'Approver' }} on {{ $adjustment->approved_at->format('M d, Y H:i') }}</small>
                            </div>
                        </li>
                        @endif
                        @if($adjustment->applied_at)
                        <li class="d-flex align-items-start gap-3 mb-3">
                            <div class="rounded-circle bg-warning-subtle text-warning p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="bi bi-boxes"></i>
                            </div>
                            <div>
                                <span class="fw-semibold d-block">Applied to Inventory</span>
                                <small class="text-muted">{{ $adjustment->appliedBy->name ?? 'System' }} on {{ $adjustment->applied_at->format('M d, Y H:i') }}</small>
                            </div>
                        </li>
                        @endif
                    </ul>

                    <div class="border-top pt-3 mt-3">
                        <span class="text-muted small d-block">Current Physical Batch Stock</span>
                        <h4 class="fw-bold text-dark dark:text-white mt-1 mb-0">{{ number_format($adjustment->batch->available_quantity ?? 0) }} <small class="text-muted fs-6">{{ $adjustment->medicine->unit->name ?? 'units' }}</small></h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
