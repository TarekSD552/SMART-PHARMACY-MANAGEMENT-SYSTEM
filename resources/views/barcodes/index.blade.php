@extends('layouts.app')

@section('title', 'Barcode & Labels Management')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Barcode &amp; Labels</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Barcode Catalog &amp; Label Printing</h1>
                <span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle rounded-pill px-3 py-1">Code128 Compliant</span>
            </div>
            <p class="text-muted small mb-0">Generate internal 12-digit barcodes, verify manufacturer codes, and print compact labels for medicine batches.</p>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-indigo p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Catalog Medicines</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['total'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-upc-scan fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Configured Barcodes</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['with_barcode'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-amber p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Missing Barcodes</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['missing_barcode'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-exclamation-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SEARCH & FILTER -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('barcodes.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search medicine name, generic, barcode or SKU..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="barcode_status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="with_barcode" {{ request('barcode_status') === 'with_barcode' ? 'selected' : '' }}>Has Barcode</option>
                    <option value="missing_barcode" {{ request('barcode_status') === 'missing_barcode' ? 'selected' : '' }}>Missing Barcode</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'category_id', 'barcode_status']))
                    <a href="{{ route('barcodes.index') }}" class="btn btn-pharmacy-secondary px-3" title="Reset Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Medicine</th>
                        <th>Category</th>
                        <th>SKU Identifier</th>
                        <th>Barcode Number</th>
                        <th>Active Batches</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($medicines as $med)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($medicines->currentPage() - 1) * $medicines->perPage() }}</td>
                            <td>
                                <div class="fw-semibold text-body">{{ $med->name }}</div>
                                <div class="text-muted small">{{ $med->generic_name }} &bull; {{ $med->strength }}</div>
                            </td>
                            <td>
                                <span class="badge bg-body-secondary text-body">{{ $med->category->name ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-body-secondary text-body font-monospace">{{ $med->sku ?: 'SKU-UNSET' }}</span>
                            </td>
                            <td>
                                @if(!empty($med->barcode))
                                    <span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle font-monospace px-3 py-1">
                                        <i class="bi bi-upc me-1"></i>{{ $med->barcode }}
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                                        <i class="bi bi-exclamation-triangle me-1"></i>No Barcode
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-body-secondary text-body small">{{ $med->batches->count() }} Batches in stock</span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    @if(!empty($med->barcode))
                                        <a href="{{ route('barcodes.print', ['medicine_id' => $med->id]) }}" class="btn btn-outline-primary" title="Print Labels">
                                            <i class="bi bi-printer me-1"></i>Print Labels
                                        </a>
                                    @else
                                        <form method="POST" action="{{ route('barcodes.generate', $med) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-primary" title="Generate internal 12-digit barcode">
                                                <i class="bi bi-magic me-1"></i>Generate Barcode
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editBarcodeModal{{ $med->id }}" title="Assign Manual Barcode">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                </div>

                                <!-- MANUAL ASSIGN MODAL -->
                                <div class="modal fade text-start" id="editBarcodeModal{{ $med->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content card-variant-d">
                                            <form method="POST" action="{{ route('barcodes.manual', $med) }}">
                                                @csrf
                                                <div class="modal-header border-bottom">
                                                    <h5 class="modal-title fw-bold text-body"><i class="bi bi-upc-scan text-primary me-2"></i>Assign Barcode</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-3 small text-muted">Scan manufacturer barcode or input internal barcode number for <strong>{{ $med->name }}</strong>.</p>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Barcode Value <span class="text-danger">*</span></label>
                                                        <input type="text" name="barcode" class="form-control font-monospace" placeholder="e.g. 200000000012 or 890123456789" value="{{ $med->barcode }}" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-pharmacy-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-pharmacy-primary btn-sm px-3">Save Barcode</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-upc-scan fs-2 d-block mb-2 text-muted opacity-50"></i>
                                No medicines found matching filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($medicines->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $medicines->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
