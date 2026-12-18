@extends('layouts.app')

@section('title', 'New Stock Adjustment')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">New Stock Adjustment</h2>
            <p class="text-muted small mb-0">Record controlled manual adjustments with strict batch traceability</p>
        </div>
        <a href="{{ route('inventory.adjustments.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Adjustments
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <form action="{{ route('inventory.adjustments.store') }}" method="POST">
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Adjustment Date <span class="text-danger">*</span></label>
                                <input type="date" name="adjustment_date" class="form-control @error('adjustment_date') is-invalid @enderror" value="{{ old('adjustment_date', date('Y-m-d')) }}" required>
                                @error('adjustment_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Adjustment Type <span class="text-danger">*</span></label>
                                <select name="adjustment_type" class="form-select @error('adjustment_type') is-invalid @enderror" required id="adjustmentType">
                                    <option value="INCREASE" {{ old('adjustment_type') === 'INCREASE' ? 'selected' : '' }}>Adjustment In (+)</option>
                                    <option value="DECREASE" {{ old('adjustment_type', 'DECREASE') === 'DECREASE' ? 'selected' : '' }}>Adjustment Out (-)</option>
                                </select>
                                @error('adjustment_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Select Batch (Medicine) <span class="text-danger">*</span></label>
                                <select name="batch_id" class="form-select @error('batch_id') is-invalid @enderror" required id="batchSelect">
                                    <option value="">-- Choose Batch --</option>
                                    @foreach($batches as $batch)
                                        <option value="{{ $batch->id }}" 
                                            data-medicine-id="{{ $batch->medicine_id }}"
                                            data-available="{{ $batch->available_quantity }}"
                                            data-unit="{{ $batch->medicine->unit->name ?? 'Units' }}"
                                            {{ old('batch_id') == $batch->id ? 'selected' : '' }}>
                                            {{ $batch->medicine->name ?? 'Unknown' }} &mdash; Batch: {{ $batch->batch_number }} (Available: {{ number_format($batch->available_quantity) }} {{ $batch->medicine->unit->name ?? 'units' }}, Exp: {{ $batch->expiry_date ? $batch->expiry_date->format('Y-m-d') : 'N/A' }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('batch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text" id="availableStockDisplay">Select a batch to inspect available stock.</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Quantity <span class="text-danger">*</span></label>
                                <input type="number" step="1" min="1" name="quantity" id="quantityInput" class="form-control @error('quantity') is-invalid @enderror" value="{{ old('quantity') }}" required>
                                @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Unit (Optional Conversion)</label>
                                <select name="unit_id" class="form-select @error('unit_id') is-invalid @enderror" id="unitSelect">
                                    <option value="">Base Unit</option>
                                    @foreach($units as $u)
                                        <option value="{{ $u->id }}" {{ old('unit_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                                @error('unit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                                <select name="reason" class="form-select @error('reason') is-invalid @enderror" required id="reasonSelect">
                                    <option value="Damaged" {{ old('reason') === 'Damaged' ? 'selected' : '' }}>Damaged</option>
                                    <option value="Broken" {{ old('reason') === 'Broken' ? 'selected' : '' }}>Broken</option>
                                    <option value="Expired" {{ old('reason') === 'Expired' ? 'selected' : '' }}>Expired</option>
                                    <option value="Theft/Loss" {{ old('reason') === 'Theft/Loss' ? 'selected' : '' }}>Theft / Missing</option>
                                    <option value="Found Stock" {{ old('reason') === 'Found Stock' ? 'selected' : '' }}>Found Stock</option>
                                    <option value="Data Correction" {{ old('reason') === 'Data Correction' ? 'selected' : '' }}>Data Correction</option>
                                    <option value="Disposal" {{ old('reason') === 'Disposal' ? 'selected' : '' }}>Disposal</option>
                                    <option value="Other" {{ old('reason') === 'Other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">External / Supporting Reference</label>
                                <input type="text" name="reference_number" class="form-control @error('reference_number') is-invalid @enderror" value="{{ old('reference_number') }}" placeholder="e.g. INC-0012, DISP-99">
                                @error('reference_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Detailed Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Provide complete justification for this adjustment...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('inventory.adjustments.index') }}" class="btn btn-light px-4">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i> Save Adjustment Draft
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-shield-check text-primary me-2"></i>Strict Stock Rules</h5>
                    <ul class="text-muted small ps-3 mb-0">
                        <li class="mb-2">Adjustments are created in <strong>Draft</strong> status and will NOT modify inventory stock until explicitly approved and applied.</li>
                        <li class="mb-2">Adjustment Out cannot exceed the batch's currently available physical stock. Negative stock is strictly rejected.</li>
                        <li class="mb-2">If an alternate packaging unit is selected, mathematical unit conversion to base units is strictly enforced. Missing conversion definitions will block the adjustment.</li>
                        <li>Every application generates an atomic stock movement and full immutable audit log.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const batchSelect = document.getElementById('batchSelect');
    const availableStockDisplay = document.getElementById('availableStockDisplay');

    function updateStockDisplay() {
        const selected = batchSelect.options[batchSelect.selectedIndex];
        if (selected && selected.value) {
            const avail = selected.getAttribute('data-available');
            const unit = selected.getAttribute('data-unit');
            availableStockDisplay.innerHTML = `<span class="badge bg-info-subtle text-info border border-info">Batch Available Stock: <strong>${avail} ${unit}</strong></span>`;
        } else {
            availableStockDisplay.textContent = 'Select a batch to inspect available stock.';
        }
    }

    batchSelect.addEventListener('change', updateStockDisplay);
    updateStockDisplay();
});
</script>
@endsection
