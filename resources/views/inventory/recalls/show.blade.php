@extends('layouts.app')

@section('title', 'Recall ' . $recall->recall_number)

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="h3 fw-bold text-dark dark:text-white mb-0">{{ $recall->recall_number }}</h2>
                @if($recall->status === 'DRAFT')
                    <span class="badge bg-secondary">Draft</span>
                @elseif($recall->status === 'PENDING_APPROVAL')
                    <span class="badge bg-warning text-dark">Pending Approval</span>
                @elseif($recall->status === 'ACTIVE')
                    <span class="badge bg-danger animate-pulse">ACTIVE RECALL</span>
                @elseif($recall->status === 'RESOLVED')
                    <span class="badge bg-success">Resolved / Closed</span>
                @endif
                <span class="badge bg-danger-subtle text-danger">{{ $recall->severity ?? 'CRITICAL' }}</span>
            </div>
            <p class="text-muted small mb-0">Initiated on {{ $recall->recall_date ? $recall->recall_date->format('M d, Y') : 'N/A' }} by {{ $recall->creator->name ?? 'System' }}</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('inventory.recalls.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>

            @if(in_array($recall->status, ['DRAFT', 'PENDING_APPROVAL']))
                @can('recall.activate')
                <form action="{{ route('inventory.recalls.activate', $recall) }}" method="POST" onsubmit="return confirm('ACTIVATE THIS RECALL? The affected batch will immediately be BLOCKED from POS dispensing.');">
                    @csrf
                    <button type="submit" class="btn btn-danger fw-bold">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Activate Recall Now
                    </button>
                </form>
                @endcan
            @endif

            @if($recall->status === 'ACTIVE')
                @can('recall.resolve')
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#resolveModal">
                    <i class="bi bi-check2-circle me-1"></i> Resolve Recall
                </button>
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

    <!-- Recall Context Header Cards -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0">Recall Details</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Target Medicine</span>
                            <span class="fw-bold fs-6 text-dark">{{ $recall->medicine->name ?? 'All Batches' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Recalled Batch Number</span>
                            <span class="badge bg-danger-subtle text-danger font-monospace fs-6 px-2 py-1">{{ $recall->batch->batch_number ?? 'Specific Batch' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Reason</span>
                            <span class="fw-semibold text-danger">{{ $recall->reason }}</span>
                        </div>
                        <div class="col-sm-6">
                            <span class="text-muted small d-block">Regulatory / Vendor Ref</span>
                            <span class="font-monospace text-dark">{{ $recall->supplier_reference ?: 'None' }}</span>
                        </div>
                    </div>

                    @if($recall->notes)
                        <div class="p-3 bg-light rounded-3 mt-3">
                            <span class="text-muted small d-block fw-semibold mb-1">Instructions / Notes:</span>
                            <p class="mb-0 text-dark">{{ $recall->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-box-seam text-danger me-2"></i>Physical Batch Stock</h5>
                    <div class="mb-3">
                        <span class="text-muted small d-block">Remaining On Hand</span>
                        <h3 class="fw-bold text-dark mt-1 mb-0">{{ number_format($recall->batch->available_quantity ?? 0) }}</h3>
                        <small class="text-danger fw-semibold">
                            {{ $recall->status === 'ACTIVE' ? 'Quarantined & Blocked from POS' : 'Subject to recall action' }}
                        </small>
                    </div>

                    <div class="border-top pt-3">
                        <span class="text-muted small d-block">Historical Quantities Sold</span>
                        <h4 class="fw-bold text-primary mt-1 mb-0">{{ number_format($traceability['total_sold_quantity'] ?? 0) }}</h4>
                        <small class="text-muted">Total units dispensed to customers</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Traceability: Affected Customers and Invoices -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-people-fill me-2"></i>Patient & Customer Traceability</h5>
                <small class="text-muted">Trace all sales of batch {{ $recall->batch->batch_number ?? '' }} to contact patients and process returns</small>
            </div>
            <span class="badge bg-secondary">{{ count($traceability['affected_sales'] ?? []) }} Invoices</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Sale / Invoice</th>
                            <th>Sale Date</th>
                            <th>Customer Name</th>
                            <th>Phone Contact</th>
                            <th class="text-center">Dispensed Qty</th>
                            <th class="text-end pe-4">Sale Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($traceability['affected_sales'] ?? [] as $sale)
                        <tr>
                            <td class="ps-4 fw-bold font-monospace text-primary">
                                {{ $sale['invoice_number'] }}
                            </td>
                            <td>{{ $sale['sale_date'] }}</td>
                            <td>
                                @if($sale['customer_name'] === 'Walk-in Customer')
                                    <span class="badge bg-secondary-subtle text-secondary">Walk-in Customer</span>
                                @else
                                    <span class="fw-bold text-dark">{{ $sale['customer_name'] }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $sale['customer_phone'] ?: 'N/A' }}
                            </td>
                            <td class="text-center fw-bold text-danger">
                                {{ number_format($sale['quantity_sold']) }}
                            </td>
                            <td class="text-end pe-4">
                                ${{ number_format($sale['total_amount'], 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-check2-all display-6 d-block mb-2 text-success opacity-50"></i>
                                No customers were dispensed items from this batch.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Resolve Modal -->
<div class="modal fade" id="resolveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Resolve / Close Recall</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('inventory.recalls.resolve', $recall) }}" method="POST">
                @csrf
                <div class="modal-body py-4">
                    <p class="text-muted small mb-3">
                        Choose the final disposition for the remaining inventory of this recalled batch:
                    </p>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Resolution Action <span class="text-danger">*</span></label>
                        <select name="action" class="form-select" required>
                            <option value="RETURN_TO_SUPPLIER">Return Remaining Stock to Supplier (Keep Blocked)</option>
                            <option value="DISPOSE">Dispose / Destroy Remaining Stock</option>
                            <option value="RELEASE">Clear & Release Batch Back to Sellable (If Cleared)</option>
                            <option value="KEEP_BLOCKED">Keep Batch Permanently Blocked</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Resolution Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Document the conclusion of this recall..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4">Submit Resolution</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
