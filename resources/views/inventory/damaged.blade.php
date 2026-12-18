@extends('layouts.app')

@section('title', 'Damaged & Waste Stock')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Damaged Stock & Waste Management</h2>
            <p class="text-muted small mb-0">Record and immediately write off non-sellable stock with full audit ledger tracking</p>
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
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-trash3 me-2"></i>Report Damaged Stock</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('inventory.damaged.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Target Batch <span class="text-danger">*</span></label>
                            <select name="batch_id" class="form-select @error('batch_id') is-invalid @enderror" required id="damagedBatchSelect">
                                <option value="">-- Choose Batch --</option>
                                @foreach($batches as $batch)
                                    <option value="{{ $batch->id }}" 
                                        data-available="{{ $batch->available_quantity }}"
                                        data-unit="{{ $batch->medicine->unit->name ?? 'units' }}"
                                        {{ old('batch_id') == $batch->id ? 'selected' : '' }}>
                                        {{ $batch->medicine->name ?? 'Unknown' }} &bull; Batch: {{ $batch->batch_number }} (Avail: {{ number_format($batch->available_quantity) }} {{ $batch->medicine->unit->name ?? 'units' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('batch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Damaged Quantity (Base Units) <span class="text-danger">*</span></label>
                            <input type="number" step="1" min="1" name="quantity" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                            @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text text-danger">Reported quantity is deducted immediately and will NEVER be sellable.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Damage Reason <span class="text-danger">*</span></label>
                            <select name="reason" class="form-select @error('reason') is-invalid @enderror" required>
                                <option value="Broken Bottle / Ampoule">Broken Bottle / Ampoule</option>
                                <option value="Leakage / Spillage">Leakage / Spillage</option>
                                <option value="Packaging Damage / Crushed">Packaging Damage / Crushed</option>
                                <option value="Quality Issue / Discoloration">Quality Issue / Discoloration</option>
                                <option value="Temperature Abuse / Cold Chain Failure">Temperature Abuse / Cold Chain Failure</option>
                                <option value="Other">Other</option>
                            </select>
                            @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Disposal Notes & Details</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Describe the incident or reason for destruction...">{{ old('notes') }}</textarea>
                        </div>

                        @can('damaged.manage')
                        <button type="submit" class="btn btn-danger w-100 py-2 fw-semibold" onclick="return confirm('Deduct damaged stock immediately? This action cannot be reversed.');">
                            <i class="bi bi-trash3-fill me-1"></i> Confirm & Write-Off Damaged Stock
                        </button>
                        @endcan
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2">
                    <h5 class="fw-bold mb-0">Recent Damaged Stock Write-Offs</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4">Date/Time</th>
                                    <th>Medicine</th>
                                    <th>Batch</th>
                                    <th class="text-center">Deducted Qty</th>
                                    <th class="pe-4">Reason / Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($damagedMovements as $mv)
                                <tr>
                                    <td class="ps-4 text-muted small">{{ $mv->created_at->format('M d, Y H:i') }}</td>
                                    <td>
                                        <span class="fw-bold text-dark">{{ $mv->medicine->name ?? 'N/A' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">{{ $mv->batch->batch_number ?? 'N/A' }}</span>
                                    </td>
                                    <td class="text-center fw-bold text-danger">
                                        -{{ number_format($mv->quantity) }}
                                    </td>
                                    <td class="pe-4 small text-muted">
                                        {{ $mv->notes ?: 'Damaged write-off' }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        No damaged stock movements recorded yet.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($damagedMovements->hasPages())
                <div class="card-footer bg-transparent border-0 py-3">
                    {{ $damagedMovements->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
