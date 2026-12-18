@extends('layouts.app')

@section('title', 'Medicine Lookup & Catalog Directory')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Medicine Lookup &amp; Inventory Directory</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Live Dispensary Catalog</span>
            </div>
            <p class="text-muted small mb-0">
                Instant catalog verification for brand names, active generic molecules, strength, retail pricing, and active batch availability.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('pos') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-cart-plus me-1"></i> POS Checkout
            </a>
            <a href="{{ route('medicines') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-capsule me-1"></i> Manage Catalog
            </a>
        </div>
    </div>

    <!-- Clinical Disclaimer Alert (Requirement 79 & 148) -->
    <div class="alert alert-secondary py-2 px-3 mb-4 d-flex align-items-center gap-2 small">
        <i class="bi bi-shield-check text-primary fs-5"></i>
        <span>
            <strong>Inventory &amp; Catalog Reference:</strong> This directory provides pricing and batch availability details. It does not provide autonomous clinical prescribing advice or clinical substitutions. All dispensing decisions must be validated by a licensed pharmacist or physician.
        </span>
    </div>

    <!-- SEARCH & FILTER BAR -->
    <div class="pharmacy-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('lookup') }}" class="row g-2 align-items-end">
            <!-- Search Text -->
            <div class="col-12 col-md-5 col-lg-5">
                <label class="form-label small text-muted mb-1">Search Brand Name, Generic Molecule, SKU, or Barcode</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Type medicine brand, generic name, barcode..." value="{{ request('search') }}" autofocus>
                </div>
            </div>

            <!-- Category -->
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">Therapeutic Class</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Generic Name -->
            <div class="col-6 col-md-2 col-lg-2">
                <label class="form-label small text-muted mb-1">Generic Molecule</label>
                <select name="generic_id" class="form-select form-select-sm">
                    <option value="">All Molecules</option>
                    @foreach($generics as $gen)
                        <option value="{{ $gen->id }}" {{ request('generic_id') == $gen->id ? 'selected' : '' }}>{{ $gen->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Manufacturer -->
            <div class="col-6 col-md-2 col-lg-2">
                <label class="form-label small text-muted mb-1">Manufacturer</label>
                <select name="manufacturer_id" class="form-select form-select-sm">
                    <option value="">All Manufacturers</option>
                    @foreach($manufacturers as $mfr)
                        <option value="{{ $mfr->id }}" {{ request('manufacturer_id') == $mfr->id ? 'selected' : '' }}>{{ $mfr->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Buttons -->
            <div class="col-6 col-md-2 col-lg-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel"></i></button>
                <a href="{{ route('lookup') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- MEDICINE LOOKUP DIRECTORY TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-search text-primary"></i> Catalog Results ({{ $medicines->total() }} Records)
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Brand &amp; Molecule</th>
                        <th>Therapeutic Category</th>
                        <th>Manufacturer</th>
                        <th class="text-center">Strength &amp; Form</th>
                        <th class="text-end">Retail Price</th>
                        <th class="text-end">Sellable Stock</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($medicines as $med)
                        @php
                            $totalStock = $med->batches->sum('available_quantity');
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-body fs-6">{{ $med->name }}</div>
                                <div class="text-muted small" style="font-size: 0.74rem;">
                                    <i class="bi bi-tag me-1"></i> {{ $med->generic?->name ?? '—' }} &bull; SKU: <code>{{ $med->sku }}</code>
                                </div>
                            </td>
                            <td><span class="category-pill">{{ $med->category?->name ?? 'General' }}</span></td>
                            <td class="small text-body">{{ $med->manufacturer?->name ?? '—' }}</td>
                            <td class="text-center small">
                                <span class="badge badge-soft-secondary">{{ $med->strength ?? '—' }}</span>
                                <div class="text-muted small mt-1" style="font-size: 0.7rem;">{{ $med->dosageForm?->name ?? $med->dosage_form ?? 'Unit' }}</div>
                            </td>
                            <td class="text-end font-monospace fw-bold text-success fs-6">
                                {{ \App\Models\Setting::get('currency_symbol', '$') }}{{ number_format($med->selling_price ?? $med->price ?? 0, 2) }}
                            </td>
                            <td class="text-end font-monospace">
                                @if($totalStock > 0)
                                    <span class="badge badge-soft-success fs-6 fw-bold px-2 py-1">{{ $totalStock }} units</span>
                                    <div class="text-muted small mt-1" style="font-size: 0.7rem;">{{ $med->batches->count() }} active batches</div>
                                @else
                                    <span class="badge badge-soft-danger fs-6 fw-bold px-2 py-1">Out of Stock</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($totalStock > 0)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Available</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Unavailable</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('medicines.show', $med->id) }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-3">
                                    Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-search fs-2 d-block mb-2 opacity-50"></i>
                                No medicines found matching your lookup search term.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($medicines->hasPages())
            <div class="p-3 border-top">
                {{ $medicines->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
