@extends('layouts.app')

@section('title', 'Quarantined & Blocked Stock')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Quarantine & Blocked Batches</h2>
            <p class="text-muted small mb-0">Quarantined stock physically exists on shelves but is strictly blocked from dispensing and POS</p>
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
        <!-- Quarantine Action Card -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0 text-warning text-dark"><i class="bi bi-shield-slash me-2"></i>Quarantine a Batch</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('inventory.quarantine.block') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Target Batch <span class="text-danger">*</span></label>
                            <select name="batch_id" class="form-select @error('batch_id') is-invalid @enderror" required>
                                <option value="">-- Choose Batch --</option>
                                @foreach($batches as $batch)
                                    <option value="{{ $batch->id }}" {{ old('batch_id') == $batch->id ? 'selected' : '' }}>
                                        {{ $batch->medicine->name ?? 'Unknown' }} &bull; Batch: {{ $batch->batch_number }} (Avail: {{ number_format($batch->available_quantity) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('batch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Quarantine Reason <span class="text-danger">*</span></label>
                            <select name="reason" class="form-select @error('reason') is-invalid @enderror" required>
                                <option value="Quality investigation">Quality investigation</option>
                                <option value="Supplier issue">Supplier issue</option>
                                <option value="Recall investigation">Recall investigation</option>
                                <option value="Damage inspection">Damage inspection</option>
                                <option value="Regulatory hold">Regulatory hold</option>
                                <option value="Other">Other</option>
                            </select>
                            @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Audit Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Provide reason and regulatory or inspection context...">{{ old('notes') }}</textarea>
                        </div>

                        @can('quarantine.manage')
                        <button type="submit" class="btn btn-warning w-100 py-2 fw-semibold text-dark" onclick="return confirm('Place this batch into quarantine? It will immediately disappear from POS dispensing.');">
                            <i class="bi bi-lock-fill me-1"></i> Place Batch in Quarantine
                        </button>
                        @endcan
                    </form>
                </div>
            </div>
        </div>

        <!-- Quarantined Batches List -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Currently Quarantined / Blocked Batches</h5>
                    <span class="badge bg-warning text-dark">{{ $quarantinedBatches->total() }} batches</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4">Medicine</th>
                                    <th>Batch</th>
                                    <th>Physical Qty</th>
                                    <th>Reason</th>
                                    <th>Blocked By</th>
                                    <th class="text-end pe-4">Release</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($quarantinedBatches as $qBatch)
                                <tr>
                                    <td class="ps-4">
                                        <span class="fw-bold text-dark d-block">{{ $qBatch->medicine->name ?? 'N/A' }}</span>
                                        <small class="text-muted">{{ $qBatch->medicine->generic_name ?? '' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">{{ $qBatch->batch_number }}</span>
                                    </td>
                                    <td class="fw-bold text-dark">
                                        {{ number_format($qBatch->available_quantity) }} {{ $qBatch->medicine->unit->name ?? 'units' }}
                                    </td>
                                    <td>
                                        <span class="badge bg-danger-subtle text-danger">{{ $qBatch->blocked_reason ?? 'Quarantined' }}</span>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $qBatch->blockedBy->name ?? 'System' }}<br>
                                        {{ $qBatch->blocked_at ? $qBatch->blocked_at->format('M d, Y') : '' }}
                                    </td>
                                    <td class="text-end pe-4">
                                        @can('quarantine.manage')
                                        <form action="{{ route('inventory.quarantine.release', $qBatch) }}" method="POST" onsubmit="return confirm('Release this batch back to sellable stock? It will only be sellable if not expired or recalled.');">
                                            @csrf
                                            <input type="hidden" name="reason" value="Inspection cleared / released by supervisor">
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-unlock"></i> Release
                                            </button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-check-circle display-6 d-block mb-2 text-success opacity-50"></i>
                                        No batches are currently in quarantine.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($quarantinedBatches->hasPages())
                <div class="card-footer bg-transparent border-0 py-3">
                    {{ $quarantinedBatches->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
