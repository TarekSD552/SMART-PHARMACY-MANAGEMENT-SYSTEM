@extends('layouts.app')

@section('title', 'New Physical Stock Count Session')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Start Stock Count Session</h2>
            <p class="text-muted small mb-0">Snapshots current active inventory batches into an immutable reconciliation baseline</p>
        </div>
        <a href="{{ route('inventory.stock-counts.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Counts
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
                    <form action="{{ route('inventory.stock-counts.store') }}" method="POST">
                        @csrf

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Count Date <span class="text-danger">*</span></label>
                                <input type="date" name="count_date" class="form-control @error('count_date') is-invalid @enderror" value="{{ old('count_date', date('Y-m-d')) }}" required>
                                @error('count_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Audit Scope <span class="text-danger">*</span></label>
                                <select name="scope" class="form-select @error('scope') is-invalid @enderror" required id="scopeSelect">
                                    <option value="ALL" {{ old('scope', 'ALL') === 'ALL' ? 'selected' : '' }}>All Active Medicines</option>
                                    <option value="CATEGORY" {{ old('scope') === 'CATEGORY' ? 'selected' : '' }}>Specific Category</option>
                                    <option value="MANUFACTURER" {{ old('scope') === 'MANUFACTURER' ? 'selected' : '' }}>Specific Manufacturer</option>
                                </select>
                                @error('scope') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3" id="scopeIdRow" style="display: none;">
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Scope Identifier (Category or Manufacturer ID)</label>
                                <input type="number" name="scope_id" class="form-control @error('scope_id') is-invalid @enderror" value="{{ old('scope_id') }}" placeholder="Enter Category or Manufacturer ID">
                                @error('scope_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Assigned Staff / Auditor</label>
                                <select name="assigned_staff_id" class="form-select @error('assigned_staff_id') is-invalid @enderror">
                                    <option value="">-- Assign to Me / Unassigned --</option>
                                    @foreach($staff as $member)
                                        <option value="{{ $member->id }}" {{ old('assigned_staff_id') == $member->id ? 'selected' : '' }}>
                                            {{ $member->name }} ({{ $member->email }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('assigned_staff_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Audit Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="e.g. End of Month Shelf Count, Cold Storage Audit...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('inventory.stock-counts.index') }}" class="btn btn-light px-4">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-camera me-1"></i> Snapshot System Stock & Begin Count
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Count Baseline Rule</h5>
                    <p class="text-muted small">
                        When you start a session, the system captures an immutable snapshot of all batches and their active available quantities.
                    </p>
                    <p class="text-muted small mb-0">
                        Staff can record physical counts at any pace. Concurrency protection ensures that any live sales or movements happening during the count are safely accounted for when applying variance.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const scopeSelect = document.getElementById('scopeSelect');
    const scopeIdRow = document.getElementById('scopeIdRow');

    function toggleScopeId() {
        if (scopeSelect.value === 'CATEGORY' || scopeSelect.value === 'MANUFACTURER') {
            scopeIdRow.style.display = 'block';
        } else {
            scopeIdRow.style.display = 'none';
        }
    }

    scopeSelect.addEventListener('change', toggleScopeId);
    toggleScopeId();
});
</script>
@endsection
