@extends('layouts.app')

@section('title', 'Preview & Map Ingestion')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('import-export') }}" class="text-decoration-none">Import / Export</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Preview &amp; Mapping</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Verify Columns &amp; Data Preview</h1>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Step 2: Dry Validation</span>
            </div>
            <p class="text-muted small mb-0">Entity: <strong class="text-primary text-uppercase">{{ str_replace('_', ' ', $type) }}</strong> | Total File Rows: <strong>{{ number_format($previewData['total_rows']) }}</strong> | Duplication Policy: <strong>{{ strtoupper($duplicateStrategy) }}</strong></p>
        </div>
        <div>
            <a href="{{ route('import-export') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i> Cancel Ingestion
            </a>
        </div>
    </div>

    <!-- VALIDATION SUMMARY -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Rows Detected</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($previewData['total_rows'] ?? count($previewData['preview_rows'] ?? [])) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-list-ol fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Valid Sample Rows</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($previewData['valid_count'] ?? count($previewData['preview_rows'] ?? [])) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-danger p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Validation Warnings / Errors</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ count($previewData['errors'] ?? []) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(!empty($previewData['errors']))
    <div class="alert alert-warning mb-4">
        <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-circle-fill me-1"></i>Detected Pre-Import Validation Warnings:</h6>
        <ul class="mb-0 small">
            @foreach(array_slice($previewData['errors'], 0, 10) as $err)
                <li>{{ $err }}</li>
            @endforeach
            @if(count($previewData['errors']) > 10)
                <li>... and {{ count($previewData['errors']) - 10 }} more issues.</li>
            @endif
        </ul>
    </div>
    @endif

    <form action="{{ route('import.process') }}" method="POST">
        @csrf
        <input type="hidden" name="filepath" value="{{ $filepath }}">
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="duplicate_strategy" value="{{ $duplicateStrategy }}">

        <!-- 1. COLUMN MAPPING CARD -->
        <div class="card-variant-d p-4 mb-4">
            <h5 class="fw-bold text-primary mb-3"><i class="bi bi-columns-gap me-2"></i>Map Spreadsheet Columns to System Attributes</h5>
            <p class="text-muted small mb-3">Our intelligent auto-matcher paired the best-matching headers. You can manually adjust any mapping below before committing.</p>

            <div class="row g-3">
                @foreach($systemFields as $field => $label)
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label fw-semibold small text-body mb-1">
                            {{ $label }}
                            @if(in_array($field, ['name', 'category', 'sku', 'selling_price', 'medicine_sku', 'batch_number', 'quantity', 'purchase_cost', 'expiry_date']))
                                <span class="text-danger">*</span>
                            @endif
                        </label>
                        <select name="mapping[{{ $field }}]" class="form-select form-select-sm">
                            <option value="">-- Do Not Map --</option>
                            @foreach($headers as $h)
                                <option value="{{ $h }}" {{ ($currentMapping[$field] ?? '') === $h ? 'selected' : '' }}>
                                    {{ $h }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 2. DATA PREVIEW TABLE -->
        <div class="card-variant-d p-4 mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0 text-body"><i class="bi bi-table me-2"></i>First Sample Records (First {{ count($previewData['preview_rows']) }} Rows)</h5>
                <span class="badge bg-secondary-subtle text-secondary">Verified Schema</span>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 0.825rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            @foreach($headers as $col)
                                <th>{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($previewData['preview_rows'] as $idx => $row)
                            <tr>
                                <td class="fw-bold text-muted">{{ $idx + 1 }}</td>
                                @foreach($headers as $col)
                                    <td>{{ $row[$col] ?? '-' }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($headers) + 1 }}" class="text-center text-muted py-3">No preview rows available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- CONFIRM EXECUTION BAR -->
        <div class="d-flex align-items-center justify-content-between p-3 bg-body-tertiary rounded-3 border">
            <div>
                <span class="fw-semibold text-body">Ready to commit transactional import?</span>
                <p class="text-muted small mb-0">Records will be executed in chunks of 100 within a database transaction.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('import-export') }}" class="btn btn-outline-secondary">Discard &amp; Cancel</a>
                <button type="submit" class="btn btn-success px-4 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Execute Import
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
