@extends('layouts.app')

@section('title', 'Edit Medicine: ' . $medicine->name)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('medicines.index') }}" class="text-decoration-none">Medicines</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('medicines.show', $medicine) }}" class="text-decoration-none">{{ $medicine->name }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Edit: {{ $medicine->name }}</h1>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">{{ $medicine->sku }}</span>
            </div>
            <p class="text-muted small mb-0">Update medicinal product specifications, clinical indications, base unit, pricing and thresholds.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('medicines.show', $medicine) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Cancel &amp; View Details</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('medicines.update', $medicine) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- LEFT COLUMN (FORM SECTIONS) -->
            <div class="col-lg-8">
                <!-- SECTION A: BASIC INFORMATION (BLUE THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-blue);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-capsule fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Section A &bull; Basic Information</h5>
                            <span class="text-muted small">Brand name, pharmacological generic, and physical formulation</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Medicine Brand Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $medicine->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Dosage Strength</label>
                            <input type="text" name="strength" class="form-control @error('strength') is-invalid @enderror" value="{{ old('strength', $medicine->strength) }}">
                            @error('strength')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Therapeutic Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                <option value="">Select Category...</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id', $medicine->category_id) == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Generic Formulation</label>
                            <select name="generic_id" class="form-select @error('generic_id') is-invalid @enderror">
                                <option value="">Select Generic (optional)...</option>
                                @foreach($generics as $generic)
                                    <option value="{{ $generic->id }}" {{ old('generic_id', $medicine->generic_id) == $generic->id ? 'selected' : '' }}>
                                        {{ $generic->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('generic_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Manufacturer</label>
                            <select name="manufacturer_id" class="form-select @error('manufacturer_id') is-invalid @enderror">
                                <option value="">Select Manufacturer (optional)...</option>
                                @foreach($manufacturers as $manufacturer)
                                    <option value="{{ $manufacturer->id }}" {{ old('manufacturer_id', $medicine->manufacturer_id) == $manufacturer->id ? 'selected' : '' }}>
                                        {{ $manufacturer->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('manufacturer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Dosage Form</label>
                            <select name="dosage_form_id" class="form-select @error('dosage_form_id') is-invalid @enderror">
                                <option value="">Select Dosage Format...</option>
                                @foreach($dosageForms as $dosage)
                                    <option value="{{ $dosage->id }}" {{ old('dosage_form_id', $medicine->dosage_form_id) == $dosage->id ? 'selected' : '' }}>
                                        {{ $dosage->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('dosage_form_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- SECTION B: IDENTIFICATION (PURPLE THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-purple);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-purple-subtle text-purple p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-upc-scan fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Section B &bull; Identification &amp; Barcode</h5>
                            <span class="text-muted small">Unique SKU, internal tracking codes, and primary barcode</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Medicine SKU <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control font-monospace @error('sku') is-invalid @enderror" value="{{ old('sku', $medicine->sku) }}" required>
                            @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Primary Barcode</label>
                            <input type="text" name="barcode" class="form-control font-monospace @error('barcode') is-invalid @enderror" value="{{ old('barcode', $medicine->barcode) }}">
                            @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Internal Dispensary Code</label>
                            <input type="text" name="internal_code" class="form-control font-monospace @error('internal_code') is-invalid @enderror" value="{{ old('internal_code', $medicine->internal_code) }}">
                            @error('internal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- SECTION C: INVENTORY & PRICING (GREEN THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-emerald);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-cash-stack fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Section C &bull; Pricing &amp; Inventory Settings</h5>
                            <span class="text-muted small">Standard purchase cost, selling price, base dispensary unit and stock alerts</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Base Dispensary Unit <span class="text-danger">*</span></label>
                            <select name="base_unit_id" class="form-select @error('base_unit_id') is-invalid @enderror" required>
                                <option value="">Select Base Unit...</option>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}" {{ old('base_unit_id', $medicine->base_unit_id) == $unit->id ? 'selected' : '' }}>
                                        {{ $unit->name }} ({{ $unit->symbol ?? $unit->name }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small">Smallest unit sold (e.g., Tablet, Piece, Capsule).</div>
                            @error('base_unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Purchase Price (Per Base Unit) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="purchase_price" class="form-control @error('purchase_price') is-invalid @enderror" value="{{ old('purchase_price', $medicine->purchase_price) }}" required>
                            </div>
                            @error('purchase_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Selling Price (Per Base Unit) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="selling_price" class="form-control @error('selling_price') is-invalid @enderror" value="{{ old('selling_price', $medicine->selling_price) }}" required>
                            </div>
                            @error('selling_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">MRP (Max Retail Price)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="mrp" class="form-control @error('mrp') is-invalid @enderror" value="{{ old('mrp', $medicine->mrp) }}">
                            </div>
                            @error('mrp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Reorder Alert Level <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="reorder_level" class="form-control @error('reorder_level') is-invalid @enderror" value="{{ old('reorder_level', $medicine->reorder_level) }}" required>
                            @error('reorder_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Min Stock <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="min_stock" class="form-control @error('min_stock') is-invalid @enderror" value="{{ old('min_stock', $medicine->min_stock) }}" required>
                            @error('min_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Max Stock</label>
                            <input type="number" step="0.01" min="0" name="max_stock" class="form-control @error('max_stock') is-invalid @enderror" value="{{ old('max_stock', $medicine->max_stock) }}">
                            @error('max_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- SECTION D: REGULATORY & SALES (ORANGE THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-orange);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-warning-subtle text-warning p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-shield-check fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Section D &bull; Regulatory &amp; Dispensary Settings</h5>
                            <span class="text-muted small">Prescription rules, VAT applicability, shelf location and status</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Shelf / Bin Location</label>
                            <input type="text" name="shelf_location" class="form-control @error('shelf_location') is-invalid @enderror" value="{{ old('shelf_location', $medicine->shelf_location) }}">
                            @error('shelf_location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Tax / VAT Rate (%) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" max="100" name="tax_rate" class="form-control @error('tax_rate') is-invalid @enderror" value="{{ old('tax_rate', $medicine->tax_rate) }}" required>
                                <span class="input-group-text">%</span>
                            </div>
                            @error('tax_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Catalog Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="active" {{ old('status', $medicine->status) === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $medicine->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="discontinued" {{ old('status', $medicine->status) === 'discontinued' ? 'selected' : '' }}>Discontinued</option>
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <div class="d-flex flex-wrap gap-4 pt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_prescription_required" value="1" id="isRxEdit" {{ old('is_prescription_required', $medicine->is_prescription_required) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="isRxEdit">
                                        <i class="bi bi-prescription text-danger me-1"></i>Prescription Required (Rx Only)
                                    </label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_taxable" value="1" id="isTaxableEdit" {{ old('is_taxable', $medicine->is_taxable) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="isTaxableEdit">
                                        <i class="bi bi-receipt text-primary me-1"></i>Subject to Sales Tax
                                    </label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_narcotic" value="1" id="isNarcoticEdit" {{ old('is_narcotic', $medicine->is_narcotic) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="isNarcoticEdit">
                                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>Controlled / Narcotic Substance
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION E: CLINICAL NOTES & IMAGE -->
                <div class="card-variant-d p-4 mb-4">
                    <h5 class="fw-bold mb-3 text-body">Section E &bull; Notes &amp; Product Image</h5>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Clinical &amp; Storage Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $medicine->notes) }}</textarea>
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Product Packaging Image</label>
                        @if($medicine->image)
                            <div class="mb-2">
                                <img src="{{ asset('storage/' . $medicine->image) }}" alt="{{ $medicine->name }}" class="rounded-3 border" style="max-height: 100px;">
                            </div>
                        @endif
                        <input type="file" name="image" class="form-control @error('image') is-invalid @enderror" accept="image/*">
                        <div class="form-text small">Upload a new image to replace current packaging photo.</div>
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN (SUMMARY & SUBMIT ACTIONS) -->
            <div class="col-lg-4">
                <div class="card-variant-d p-4 sticky-top" style="top: 90px;">
                    <h5 class="fw-bold mb-3 text-body"><i class="bi bi-check2-circle text-primary me-2"></i>Update Product</h5>
                    <p class="text-muted small mb-4">
                        Modifying specifications will be logged to the immutable audit trail.
                    </p>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-pharmacy-primary py-2 fw-semibold">
                            <i class="bi bi-save me-2"></i>Update Medicine
                        </button>
                        <a href="{{ route('medicines.show', $medicine) }}" class="btn btn-pharmacy-secondary py-2">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
