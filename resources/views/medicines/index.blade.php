@extends('layouts.app')

@section('title', 'Medicines Management')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Medicines</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Medicines Catalog</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Central Formulary</span>
            </div>
            <p class="text-muted small mb-0">Browse, filter, and manage pharmaceutical catalog products, pricing rules, packaging tiers, and stock thresholds.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('master-data.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-gear"></i>
                <span>Master Data</span>
            </a>
            <a href="{{ route('medicines.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Add Medicine</span>
            </a>
        </div>
    </div>

    <!-- SUMMARY CARDS (DYNAMIC METRICS FROM DATABASE) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Medicines</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['total'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-capsule fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Formulations</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['active'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Inactive / Discontinued</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['inactive'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-pause-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Rx Prescription Required</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['prescription'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-prescription fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER / SEARCH PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('medicines.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4 col-lg-3">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search name, SKU, barcode..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <select name="generic_id" class="form-select">
                    <option value="">All Generics</option>
                    @foreach($generics as $generic)
                        <option value="{{ $generic->id }}" {{ request('generic_id') == $generic->id ? 'selected' : '' }}>
                            {{ $generic->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="discontinued" {{ request('status') === 'discontinued' ? 'selected' : '' }}>Discontinued</option>
                </select>
            </div>
            <div class="col-md-3 col-lg-1">
                <select name="prescription" class="form-select">
                    <option value="">Rx?</option>
                    <option value="yes" {{ request('prescription') === 'yes' ? 'selected' : '' }}>Rx Only</option>
                    <option value="no" {{ request('prescription') === 'no' ? 'selected' : '' }}>OTC</option>
                </select>
            </div>
            <div class="col-md-6 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'category_id', 'generic_id', 'status', 'prescription']))
                    <a href="{{ route('medicines.index') }}" class="btn btn-pharmacy-secondary px-3" title="Clear Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- MEDICINE DATA TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Medicine</th>
                        <th>Generic Formulation</th>
                        <th>Category</th>
                        <th>Manufacturer</th>
                        <th>Dosage &amp; Unit</th>
                        <th>Pricing (Buy/Sell)</th>
                        <th class="text-center">Stock</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($medicines as $medicine)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($medicines->currentPage() - 1) * $medicines->perPage() }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-3 bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                        <i class="bi bi-capsule fs-5"></i>
                                    </div>
                                    <div>
                                        <a href="{{ route('medicines.show', $medicine) }}" class="fw-semibold text-decoration-none text-body hover-primary">
                                            {{ $medicine->name }}
                                        </a>
                                        @if($medicine->strength)
                                            <span class="badge bg-body-secondary text-body-secondary small ms-1">{{ $medicine->strength }}</span>
                                        @endif
                                        @if($medicine->is_prescription_required)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle small ms-1">Rx</span>
                                        @endif
                                        <div class="font-monospace text-muted small">SKU: {{ $medicine->sku }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($medicine->generic)
                                    <span class="text-body fw-medium">{{ $medicine->generic->name }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-cyan-subtle text-cyan rounded-pill px-2 py-1">
                                    {{ $medicine->category->name ?? 'Unassigned' }}
                                </span>
                            </td>
                            <td>
                                <span class="text-body small">{{ $medicine->manufacturer->name ?? '—' }}</span>
                            </td>
                            <td>
                                <div class="small text-body">{{ $medicine->dosageForm->name ?? '—' }}</div>
                                <div class="small text-muted font-monospace">Base: {{ $medicine->baseUnit->name ?? 'Unit' }}</div>
                            </td>
                            <td>
                                <div class="small fw-semibold text-success">${{ number_format($medicine->selling_price, 2) }}</div>
                                <div class="small text-muted">Cost: ${{ number_format($medicine->purchase_price, 2) }}</div>
                            </td>
                            <td class="text-center">
                                @php
                                    $currentStock = (float)($medicine->total_stock ?? 0);
                                @endphp
                                @if($currentStock <= 0)
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1">
                                        0 {{ $medicine->baseUnit->name ?? '' }} (Out)
                                    </span>
                                @elseif($currentStock <= $medicine->reorder_level)
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-2 py-1">
                                        {{ $currentStock }} (Low)
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                        {{ $currentStock }} {{ $medicine->baseUnit->name ?? '' }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($medicine->status === 'active')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                                @elseif($medicine->status === 'inactive')
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Discontinued</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('medicines.show', $medicine) }}" class="btn btn-outline-primary" title="View Medicine Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('medicines.edit', $medicine) }}" class="btn btn-outline-secondary" title="Edit Medicine">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteMedicineModal{{ $medicine->id }}" 
                                        title="Delete Medicine">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <!-- DELETE MODAL -->
                                <div class="modal fade text-start" id="deleteMedicineModal{{ $medicine->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content shadow-lg border">
                                            <div class="modal-header border-0 pb-0">
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body text-center pt-0 px-4">
                                                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                                    <i class="bi bi-exclamation-triangle fs-3"></i>
                                                </div>
                                                <h5 class="fw-bold mb-2">Delete Medicine?</h5>
                                                <p class="text-muted small mb-3">
                                                    Are you sure you want to remove <strong>"{{ $medicine->name }}"</strong> (SKU: {{ $medicine->sku }})?
                                                </p>
                                                <div class="alert alert-info small text-start mb-0">
                                                    <i class="bi bi-shield-check me-1"></i> Medicines with recorded sales, purchase invoices, or active batch stock are safely protected against accidental deletion.
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0 justify-content-center pt-0 pb-4">
                                                <button type="button" class="btn btn-pharmacy-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                                                <form method="POST" action="{{ route('medicines.destroy', $medicine) }}" class="d-inline">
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
                            <td colspan="10" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="bi bi-capsule fs-1"></i></div>
                                <h6 class="fw-semibold text-body">No Medicines Found in Catalog</h6>
                                <p class="text-muted small mb-3">Add pharmaceutical products, strengths, packaging rules, and inventory levels.</p>
                                <a href="{{ route('medicines.create') }}" class="btn btn-sm btn-pharmacy-primary">
                                    <i class="bi bi-plus-lg"></i> Add Medicine
                                </a>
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
