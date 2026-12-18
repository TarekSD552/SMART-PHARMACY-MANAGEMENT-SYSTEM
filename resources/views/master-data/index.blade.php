@extends('layouts.app')

@section('title', 'Master Data Management')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Master Data</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Master Data Management</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Phase 3 Foundation</span>
            </div>
            <p class="text-muted small mb-0">
                Configure foundational pharmaceutical catalogs, generic formulations, packaging units and organizational hierarchies.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('medicines.index') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-capsule"></i>
                <span>Medicines Catalog</span>
            </a>
        </div>
    </div>

    <!-- 7 MASTER DATA TILES (SOFT 3D MULTI-COLOR CARDS) -->
    <div class="row g-3 mb-4">
        <!-- 1. Categories -->
        <div class="col-sm-6 col-xl-4">
            <div class="card-variant-a card-theme-cyan p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon p-3 rounded-4" style="background: var(--icon-bg); color: var(--icon-color);">
                            <i class="bi bi-tags fs-4"></i>
                        </div>
                        <span class="badge bg-cyan-subtle text-cyan rounded-pill px-3 py-1">Catalog</span>
                    </div>
                    <h5 class="fw-bold mb-1 text-body">Medicine Categories</h5>
                    <p class="text-muted small mb-3">Therapeutic categories (e.g., Antibiotics, Analgesics, Antihypertensives).</p>
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="h3 fw-bold mb-0 text-body">{{ $stats['categories_count'] }}</span>
                        <span class="text-muted small">Registered categories</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('master-data.categories.index') }}" class="btn btn-sm btn-pharmacy-secondary w-100">
                        <span>Manage Categories</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. Generic Names -->
        <div class="col-sm-6 col-xl-4">
            <div class="card-variant-a card-theme-blue p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon p-3 rounded-4" style="background: var(--icon-bg); color: var(--icon-color);">
                            <i class="bi bi-bezier2 fs-4"></i>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">Formulations</span>
                    </div>
                    <h5 class="fw-bold mb-1 text-body">Generic Names</h5>
                    <p class="text-muted small mb-3">Active pharmaceutical ingredients, side-effects, and clinical descriptions.</p>
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="h3 fw-bold mb-0 text-body">{{ $stats['generics_count'] }}</span>
                        <span class="text-muted small">Generic formulations</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('master-data.generics.index') }}" class="btn btn-sm btn-pharmacy-secondary w-100">
                        <span>Manage Generic Names</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- 3. Manufacturers -->
        <div class="col-sm-6 col-xl-4">
            <div class="card-variant-a card-theme-purple p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon p-3 rounded-4" style="background: var(--icon-bg); color: var(--icon-color);">
                            <i class="bi bi-buildings fs-4"></i>
                        </div>
                        <span class="badge bg-purple-subtle text-purple rounded-pill px-3 py-1">Pharma Brands</span>
                    </div>
                    <h5 class="fw-bold mb-1 text-body">Manufacturers</h5>
                    <p class="text-muted small mb-3">Pharmaceutical manufacturing companies, contact details and representatives.</p>
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="h3 fw-bold mb-0 text-body">{{ $stats['manufacturers_count'] }}</span>
                        <span class="text-muted small">Pharma manufacturers</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('master-data.manufacturers.index') }}" class="btn btn-sm btn-pharmacy-secondary w-100">
                        <span>Manage Manufacturers</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- 4. Dosage Forms -->
        <div class="col-sm-6 col-xl-4">
            <div class="card-variant-a card-theme-emerald p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon p-3 rounded-4" style="background: var(--icon-bg); color: var(--icon-color);">
                            <i class="bi bi-droplet-half fs-4"></i>
                        </div>
                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">Administration</span>
                    </div>
                    <h5 class="fw-bold mb-1 text-body">Dosage Forms</h5>
                    <p class="text-muted small mb-3">Pharmaceutical delivery formats (Tablet, Capsule, Syrup, Injection, Cream).</p>
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="h3 fw-bold mb-0 text-body">{{ $stats['dosage_forms_count'] }}</span>
                        <span class="text-muted small">Dosage formats</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('master-data.dosage-forms.index') }}" class="btn btn-sm btn-pharmacy-secondary w-100">
                        <span>Manage Dosage Forms</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- 5. Units -->
        <div class="col-sm-6 col-xl-4">
            <div class="card-variant-a card-theme-orange p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon p-3 rounded-4" style="background: var(--icon-bg); color: var(--icon-color);">
                            <i class="bi bi-box-seam fs-4"></i>
                        </div>
                        <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-1">Packaging</span>
                    </div>
                    <h5 class="fw-bold mb-1 text-body">Packaging Units</h5>
                    <p class="text-muted small mb-3">Base &amp; packaging units (Box, Strip, Tablet, Piece, Bottle, Vial, Sachet).</p>
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="h3 fw-bold mb-0 text-body">{{ $stats['units_count'] }}</span>
                        <span class="text-muted small">Registered units</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('master-data.units.index') }}" class="btn btn-sm btn-pharmacy-secondary w-100">
                        <span>Manage Packaging Units</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- 6. Departments -->
        <div class="col-sm-6 col-xl-4">
            <div class="card-variant-a card-theme-indigo p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon p-3 rounded-4" style="background: var(--icon-bg); color: var(--icon-color);">
                            <i class="bi bi-diagram-3 fs-4"></i>
                        </div>
                        <span class="badge bg-indigo-subtle text-indigo rounded-pill px-3 py-1">Organization</span>
                    </div>
                    <h5 class="fw-bold mb-1 text-body">Departments</h5>
                    <p class="text-muted small mb-3">Pharmacy enterprise divisions (Pharmacy, Cash Counter, Inventory, Admin).</p>
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="h3 fw-bold mb-0 text-body">{{ $stats['departments_count'] }}</span>
                        <span class="text-muted small">Departments</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('master-data.departments.index') }}" class="btn btn-sm btn-pharmacy-secondary w-100">
                        <span>Manage Departments</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- 7. Designations -->
        <div class="col-sm-6 col-xl-4">
            <div class="card-variant-a card-theme-violet p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon p-3 rounded-4" style="background: var(--icon-bg); color: var(--icon-color);">
                            <i class="bi bi-award fs-4"></i>
                        </div>
                        <span class="badge bg-purple-subtle text-purple rounded-pill px-3 py-1">Staff Roles</span>
                    </div>
                    <h5 class="fw-bold mb-1 text-body">Staff Designations</h5>
                    <p class="text-muted small mb-3">Job titles (Chief Pharmacist, Pharmacy Manager, Cashier, Inventory Officer).</p>
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="h3 fw-bold mb-0 text-body">{{ $stats['designations_count'] }}</span>
                        <span class="text-muted small">Designations</span>
                    </div>
                </div>
                <div>
                    <a href="{{ route('master-data.designations.index') }}" class="btn btn-sm btn-pharmacy-secondary w-100">
                        <span>Manage Designations</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
