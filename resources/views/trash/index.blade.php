@extends('layouts.app')

@section('title', 'Trash & Recovery Center')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Trash &amp; Recovery</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Trash &amp; Data Recovery Center</h1>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Soft-Deleted Records</span>
            </div>
            <p class="text-muted small mb-0">Centralized recovery console for soft-deleted master catalogs with conflict-safe restoration and strict retention guards.</p>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Trashed Items</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['total_trashed'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-trash3 fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Medicines</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['medicines_trashed'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-capsule fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Customers</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['customers_trashed'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Suppliers &amp; Catalogs</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['suppliers_trashed'] + $metrics['categories_trashed'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-truck fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER TABS & SEARCH -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('trash.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search by name, code, SKU or identifier..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-5">
                <div class="btn-group w-100" role="group">
                    <a href="{{ route('trash.index', ['module' => 'all', 'search' => request('search')]) }}" class="btn btn-sm {{ $selectedModule === 'all' ? 'btn-pharmacy-primary' : 'btn-outline-secondary' }}">
                        All ({{ $metrics['total_trashed'] }})
                    </a>
                    <a href="{{ route('trash.index', ['module' => 'medicines', 'search' => request('search')]) }}" class="btn btn-sm {{ $selectedModule === 'medicines' ? 'btn-pharmacy-primary' : 'btn-outline-secondary' }}">
                        Medicines ({{ $metrics['medicines_trashed'] }})
                    </a>
                    <a href="{{ route('trash.index', ['module' => 'customers', 'search' => request('search')]) }}" class="btn btn-sm {{ $selectedModule === 'customers' ? 'btn-pharmacy-primary' : 'btn-outline-secondary' }}">
                        Customers ({{ $metrics['customers_trashed'] }})
                    </a>
                    <a href="{{ route('trash.index', ['module' => 'suppliers', 'search' => request('search')]) }}" class="btn btn-sm {{ $selectedModule === 'suppliers' ? 'btn-pharmacy-primary' : 'btn-outline-secondary' }}">
                        Suppliers ({{ $metrics['suppliers_trashed'] }})
                    </a>
                    <a href="{{ route('trash.index', ['module' => 'categories', 'search' => request('search')]) }}" class="btn btn-sm {{ $selectedModule === 'categories' ? 'btn-pharmacy-primary' : 'btn-outline-secondary' }}">
                        Categories ({{ $metrics['categories_trashed'] }})
                    </a>
                </div>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Search
                </button>
                @if(request()->filled('search') || $selectedModule !== 'all')
                    <a href="{{ route('trash.index') }}" class="btn btn-pharmacy-secondary px-3" title="Clear Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- TRASH DATA TABLE -->
    <div class="card-variant-d p-0 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Record Name / Title</th>
                        <th>Module Type</th>
                        <th>Identifier / Code</th>
                        <th>Deleted Timestamp</th>
                        <th class="text-end pe-3">Recovery Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($items->currentPage() - 1) * $items->perPage() }}</td>
                            <td>
                                <div class="fw-semibold text-body">{{ $item['title'] }}</div>
                                <span class="text-muted small">Record ID #{{ $item['id'] }}</span>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary font-monospace">
                                    {{ $item['module_label'] }}
                                </span>
                            </td>
                            <td class="font-monospace text-muted small">
                                {{ $item['identifier'] }}
                            </td>
                            <td class="small">
                                <div class="text-body">{{ $item['deleted_at'] ? $item['deleted_at']->format('M d, Y') : '—' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $item['deleted_at'] ? $item['deleted_at']->diffForHumans() : '' }}</div>
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <!-- RESTORE FORM -->
                                    <form method="POST" action="{{ route('trash.restore', ['module' => $item['module'], 'id' => $item['id']]) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success" title="Restore record to active catalog" onclick="return confirm('Restore this record?')">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Restore
                                        </button>
                                    </form>

                                    <!-- PERMANENT PURGE FORM -->
                                    <form method="POST" action="{{ route('trash.purge', ['module' => $item['module'], 'id' => $item['id']]) }}" class="d-inline" onsubmit="return confirm('WARNING: Are you sure you want to permanently purge this record? This action cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Permanently delete from database">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-trash3 fs-2 d-block mb-2 text-muted opacity-50"></i>
                                <span class="fw-semibold">Trash is clean! No soft-deleted records in the selected view.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    <!-- RETENTION POLICY NOTICE -->
    <div class="alert alert-secondary d-flex align-items-center gap-2 small">
        <i class="bi bi-info-circle fs-5 text-muted"></i>
        <div class="text-muted">
            <strong>Immutable Retention Safeguard:</strong> Medicines with recorded sale or purchase transactions, customers with transaction histories, and suppliers with GRN records cannot be permanently purged to ensure financial integrity.
        </div>
    </div>
</div>
@endsection
