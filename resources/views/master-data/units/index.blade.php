@extends('layouts.app')

@section('title', 'Packaging Units')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('master-data.index') }}" class="text-decoration-none">Master Data</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Units</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Packaging &amp; Dispensary Units</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">UOM Catalog</span>
            </div>
            <p class="text-muted small mb-0">Base dispensing units and packaging measures: Box, Strip, Tablet, Capsule, Piece, Bottle, Vial, Ampoule, Tube, Sachet.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('master-data.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Master Data Hub</span>
            </a>
            <button type="button" class="btn btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#createUnitModal">
                <i class="bi bi-plus-lg"></i>
                <span>Add Unit</span>
            </button>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Units</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $stats['total'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Units</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $stats['active'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Inactive Units</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $stats['inactive'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-pause-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER / SEARCH PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('master-data.units.index') }}" class="row g-2 align-items-center">
            <div class="col-md-6 col-lg-7">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search packaging units by name or symbol..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3 col-lg-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                </select>
            </div>
            <div class="col-md-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('master-data.units.index') }}" class="btn btn-pharmacy-secondary px-3" title="Reset Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- DATA TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 60px;">#</th>
                        <th>Unit Name</th>
                        <th>Short Code / Symbol</th>
                        <th class="text-center">Base Unit Usage</th>
                        <th class="text-center">Conversion Multipliers</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($units as $unit)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($units->currentPage() - 1) * $units->perPage() }}</td>
                            <td>
                                <div class="fw-semibold text-body">{{ $unit->name }}</div>
                            </td>
                            <td>
                                @if($unit->symbol)
                                    <span class="badge bg-body-secondary text-body font-monospace">{{ $unit->symbol }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3">
                                    {{ $unit->medicines_count }} medicines
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info rounded-pill px-3">
                                    {{ $unit->unit_conversions_count }} rules
                                </span>
                            </td>
                            <td class="text-center">
                                @if($unit->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-check2-circle me-1"></i>Active
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-pause-fill me-1"></i>Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editUnitModal{{ $unit->id }}" 
                                        title="Edit Unit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteUnitModal{{ $unit->id }}" 
                                        title="Delete Unit">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <!-- EDIT MODAL -->
                                <div class="modal fade text-start" id="editUnitModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content shadow-lg border">
                                            <form method="POST" action="{{ route('master-data.units.update', $unit) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Packaging Unit</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Unit Name <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ old('name', $unit->name) }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Short Symbol / Abbreviation</label>
                                                        <input type="text" name="symbol" class="form-control" value="{{ old('symbol', $unit->symbol) }}" placeholder="e.g., bx, stp, tab, btl">
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeUnitEdit{{ $unit->id }}" {{ $unit->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label fw-semibold" for="activeUnitEdit{{ $unit->id }}">Unit is Active</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-pharmacy-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-pharmacy-primary">Update Unit</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- DELETE CONFIRMATION MODAL -->
                                <div class="modal fade text-start" id="deleteUnitModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content shadow-lg border">
                                            <div class="modal-header border-0 pb-0">
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body text-center pt-0 px-4">
                                                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                                    <i class="bi bi-exclamation-triangle fs-3"></i>
                                                </div>
                                                <h5 class="fw-bold mb-2">Delete Packaging Unit?</h5>
                                                <p class="text-muted small mb-3">
                                                    Are you sure you want to remove <strong>"{{ $unit->name }}"</strong>?
                                                </p>
                                                @if($unit->medicines_count > 0 || $unit->unit_conversions_count > 0)
                                                    <div class="alert alert-warning small text-start mb-0">
                                                        <i class="bi bi-info-circle me-1"></i> Notice: In use by <strong>{{ $unit->medicines_count }}</strong> medicine(s) as base unit and <strong>{{ $unit->unit_conversions_count }}</strong> conversion rule(s). Deletion will be blocked.
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="modal-footer border-0 justify-content-center pt-0 pb-4">
                                                <button type="button" class="btn btn-pharmacy-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                                                <form method="POST" action="{{ route('master-data.units.destroy', $unit) }}" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger px-4">Confirm Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="bi bi-box-seam fs-1"></i></div>
                                <h6 class="fw-semibold text-body">No Packaging Units Found</h6>
                                <p class="text-muted small mb-3">Define units of measurement for sales, purchases, and packaging tiers.</p>
                                <button type="button" class="btn btn-sm btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#createUnitModal">
                                    <i class="bi bi-plus-lg"></i> Add Unit
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($units->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $units->links() }}
            </div>
        @endif
    </div>
</div>

<!-- CREATE UNIT MODAL -->
<div class="modal fade" id="createUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border">
            <form method="POST" action="{{ route('master-data.units.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Add Packaging Unit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Unit Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., Box, Strip, Tablet, Piece, Bottle, Vial" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Short Symbol / Abbreviation</label>
                        <input type="text" name="symbol" class="form-control" placeholder="e.g., bx, stp, tab, pcs">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeUnitCreate" checked>
                        <label class="form-check-label fw-semibold" for="activeUnitCreate">Unit is Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-pharmacy-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pharmacy-primary">Save Packaging Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
