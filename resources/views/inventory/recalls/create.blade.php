@extends('layouts.app')

@section('title', 'Initiate Medicine Recall')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Initiate Batch Recall</h2>
            <p class="text-muted small mb-0">Record formal manufacturer, vendor, or regulatory recall for a specific batch</p>
        </div>
        <a href="{{ route('inventory.recalls.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Recalls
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
                    <form action="{{ route('inventory.recalls.store') }}" method="POST">
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Recall Date <span class="text-danger">*</span></label>
                                <input type="date" name="recall_date" class="form-control @error('recall_date') is-invalid @enderror" value="{{ old('recall_date', date('Y-m-d')) }}" required>
                                @error('recall_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Severity Level <span class="text-danger">*</span></label>
                                <select name="severity" class="form-select @error('severity') is-invalid @enderror" required>
                                    <option value="CRITICAL" {{ old('severity') === 'CRITICAL' ? 'selected' : '' }}>Class I / Critical (Life Threatening)</option>
                                    <option value="MAJOR" {{ old('severity', 'MAJOR') === 'MAJOR' ? 'selected' : '' }}>Class II / Major (Adverse Health Risk)</option>
                                    <option value="MINOR" {{ old('severity') === 'MINOR' ? 'selected' : '' }}>Class III / Minor (Labeling / Minor Defect)</option>
                                </select>
                                @error('severity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Select Target Batch to Recall <span class="text-danger">*</span></label>
                                <select name="batch_id" class="form-select @error('batch_id') is-invalid @enderror" required>
                                    <option value="">-- Choose Target Batch --</option>
                                    @foreach($batches as $b)
                                        <option value="{{ $b->id }}" {{ old('batch_id') == $b->id ? 'selected' : '' }}>
                                            {{ $b->medicine->name ?? 'Unknown' }} &bull; Batch: {{ $b->batch_number }} (On Hand: {{ number_format($b->available_quantity) }}, Exp: {{ $b->expiry_date ? $b->expiry_date->format('Y-m-d') : 'N/A' }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('batch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text text-danger">Targeting a specific batch ensures other valid batches of the medicine remain unaffected.</div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Recall Reason <span class="text-danger">*</span></label>
                                <input type="text" name="reason" class="form-control @error('reason') is-invalid @enderror" value="{{ old('reason') }}" placeholder="e.g. Subpotency, foreign particulate, packaging defect" required>
                                @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Manufacturer / Vendor Reference</label>
                                <input type="text" name="supplier_reference" class="form-control @error('supplier_reference') is-invalid @enderror" value="{{ old('supplier_reference') }}" placeholder="e.g. FDA-RC-2026-90, MFR-NOTIF-44">
                                @error('supplier_reference') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Action Instructions & Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Detail any immediate quarantine actions, customer notification guidelines, or return procedures...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('inventory.recalls.index') }}" class="btn btn-light px-4">Cancel</a>
                            <button type="submit" class="btn btn-danger px-4">
                                <i class="bi bi-save me-1"></i> Register Recall Notice
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3 text-danger"><i class="bi bi-shield-lock me-2"></i>Recall Safety Rules</h5>
                    <p class="text-muted small">
                        Upon <strong>Activation</strong> of a recall, the targeted batch is immediately marked as recalled and quarantined. The POS and dispensary systems will strictly reject sales from this batch.
                    </p>
                    <p class="text-muted small mb-0">
                        Other unaffected batches of the same medicine remain completely sellable. The system traces all past sales of the recalled batch to identify affected patients.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
