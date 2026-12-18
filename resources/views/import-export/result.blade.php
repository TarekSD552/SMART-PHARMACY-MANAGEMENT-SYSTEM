@extends('layouts.app')

@section('title', 'Import Execution Result')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('import-export') }}" class="text-decoration-none">Import / Export</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Execution Result</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Import Execution Report</h1>
                @if($result['failed'] === 0)
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Success</span>
                @else
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Completed with Warnings</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Entity: <strong class="text-primary text-uppercase">{{ str_replace('_', ' ', $type) }}</strong> | Process completed safely within transactional boundary.</p>
        </div>
        <div>
            <a href="{{ route('import-export') }}" class="btn btn-primary">
                <i class="bi bi-arrow-left me-1"></i> Back to Import / Export Hub
            </a>
        </div>
    </div>

    <!-- RESULT KPI CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Processed</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($result['total'] ?? $result['total_processed'] ?? 0) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-list-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Successfully Created</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($result['imported']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-plus-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Updated Existing</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($result['updated']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-arrow-repeat fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl">
            <div class="card-variant-a card-theme-amber p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Skipped Duplicates</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($result['skipped']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-skip-forward fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl">
            <div class="card-variant-a card-theme-danger p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Failed Rows</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($result['failed']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-x-octagon fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ERROR DETAILS IF ANY -->
    @if(!empty($result['errors']))
    <div class="card-variant-d p-4 mb-4">
        <h5 class="fw-bold text-danger mb-3"><i class="bi bi-exclamation-triangle-fill me-2"></i>Failed Rows Breakdown</h5>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 120px;">Row Number</th>
                        <th>Error Description</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($result['errors'] as $idx => $err)
                        <tr>
                            <td class="fw-bold text-danger">#{{ is_array($err) ? ($err['row'] ?? ($idx + 1)) : ($idx + 1) }}</td>
                            <td>{{ is_array($err) ? ($err['error'] ?? json_encode($err)) : $err }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="text-center py-4">
        <a href="{{ route('import-export') }}" class="btn btn-primary px-4 py-2 fw-semibold">
            <i class="bi bi-arrow-left-circle me-1"></i> Return to Import &amp; Export Center
        </a>
    </div>
</div>
@endsection
