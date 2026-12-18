@extends('layouts.app')

@section('title', $medicine->name . ' — Details')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('medicines.index') }}" class="text-decoration-none">Medicines</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $medicine->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">{{ $medicine->name }}</h1>
                @if($medicine->strength)
                    <span class="badge bg-body-secondary text-body fs-6">{{ $medicine->strength }}</span>
                @endif
                @if($medicine->is_prescription_required)
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">
                        <i class="bi bi-prescription me-1"></i>Rx Prescription Required
                    </span>
                @endif
                @if($medicine->status === 'active')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                @elseif($medicine->status === 'inactive')
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Discontinued</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-3 text-muted small flex-wrap">
                <span><i class="bi bi-tag me-1"></i>SKU: <strong class="font-monospace text-body">{{ $medicine->sku }}</strong></span>
                @if($medicine->barcode)
                    <span>&bull;</span>
                    <span><i class="bi bi-upc me-1"></i>Barcode: <strong class="font-monospace text-body">{{ $medicine->barcode }}</strong></span>
                @endif
                @if($medicine->shelf_location)
                    <span>&bull;</span>
                    <span><i class="bi bi-geo-alt me-1"></i>Shelf: <strong class="text-body">{{ $medicine->shelf_location }}</strong></span>
                @endif
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('medicines.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i> Catalog
            </a>
            <a href="{{ route('medicines.edit', $medicine) }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-pencil"></i> Edit Medicine
            </a>
            <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#createBatchModal">
                <i class="bi bi-plus-circle"></i> Add Batch Lot
            </button>
        </div>
    </div>

    <!-- QUICK STATS TILES -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Available Dispensary Stock</div>
                        <div class="h3 fw-bold mb-0 text-body">
                            {{ (float)$medicine->batches->sum('available_quantity') }}
                            <small class="fs-6 fw-normal text-muted">{{ $medicine->baseUnit->name ?? 'Units' }}</small>
                        </div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Standard Selling Price</div>
                        <div class="h3 fw-bold mb-0 text-body">${{ number_format($medicine->selling_price, 2) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-currency-dollar fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Batch Lots</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $medicine->batches->count() }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-layers fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Reorder Alert Level</div>
                        <div class="h3 fw-bold mb-0 text-body">
                            {{ (float)$medicine->reorder_level }}
                            <small class="fs-6 fw-normal text-muted">{{ $medicine->baseUnit->name ?? 'Units' }}</small>
                        </div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABS NAVIGATION -->
    @php
        $activeTab = request('tab', 'overview');
    @endphp
    <div class="card-variant-d p-0 overflow-hidden mb-4">
        <ul class="nav nav-tabs border-bottom px-3 pt-2" id="medicineDetailTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'overview' ? 'active fw-bold' : '' }}" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview-pane" type="button" role="tab">
                    <i class="bi bi-info-circle me-1"></i> Specifications
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'conversions' ? 'active fw-bold' : '' }}" id="conversions-tab" data-bs-toggle="tab" data-bs-target="#conversions-pane" type="button" role="tab">
                    <i class="bi bi-box me-1"></i> Packaging Conversions
                    <span class="badge bg-primary-subtle text-primary rounded-pill ms-1">{{ $medicine->unitConversions->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'batches' ? 'active fw-bold' : '' }}" id="batches-tab" data-bs-toggle="tab" data-bs-target="#batches-pane" type="button" role="tab">
                    <i class="bi bi-layers me-1"></i> Inventory Batches
                    <span class="badge bg-success-subtle text-success rounded-pill ms-1">{{ $medicine->batches->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'ledger' ? 'active fw-bold' : '' }}" id="ledger-tab" data-bs-toggle="tab" data-bs-target="#ledger-pane" type="button" role="tab">
                    <i class="bi bi-journal-text me-1"></i> Stock Ledger History
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'sales' ? 'active fw-bold' : '' }}" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales-pane" type="button" role="tab">
                    <i class="bi bi-receipt me-1"></i> Sales History
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'purchases' ? 'active fw-bold' : '' }}" id="purchases-tab" data-bs-toggle="tab" data-bs-target="#purchases-pane" type="button" role="tab">
                    <i class="bi bi-truck me-1"></i> Purchase History
                </button>
            </li>
        </ul>

        <div class="tab-content p-4" id="medicineDetailTabContent">
            <!-- TAB 1: OVERVIEW & SPECIFICATIONS -->
            <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }}" id="overview-pane" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card-variant-d p-3 h-100">
                            <h6 class="fw-bold text-body border-bottom pb-2 mb-3"><i class="bi bi-capsule text-primary me-2"></i>Clinical &amp; Classification Details</h6>
                            <dl class="row mb-0 small">
                                <dt class="col-sm-4 text-muted">Brand Name:</dt>
                                <dd class="col-sm-8 fw-semibold text-body">{{ $medicine->name }}</dd>

                                <dt class="col-sm-4 text-muted">Generic Formulation:</dt>
                                <dd class="col-sm-8 text-body">{{ $medicine->generic->name ?? 'Unassigned' }}</dd>

                                <dt class="col-sm-4 text-muted">Dosage Strength:</dt>
                                <dd class="col-sm-8 text-body">{{ $medicine->strength ?: 'Not specified' }}</dd>

                                <dt class="col-sm-4 text-muted">Dosage Form:</dt>
                                <dd class="col-sm-8 text-body">{{ $medicine->dosageForm->name ?? 'Not specified' }}</dd>

                                <dt class="col-sm-4 text-muted">Category:</dt>
                                <dd class="col-sm-8 text-body"><span class="badge bg-cyan-subtle text-cyan rounded-pill">{{ $medicine->category->name ?? 'Unassigned' }}</span></dd>

                                <dt class="col-sm-4 text-muted">Manufacturer:</dt>
                                <dd class="col-sm-8 text-body">{{ $medicine->manufacturer->name ?? 'Unassigned' }}</dd>

                                <dt class="col-sm-4 text-muted">Controlled Narcotic:</dt>
                                <dd class="col-sm-8 text-body">
                                    @if($medicine->is_narcotic)
                                        <span class="badge bg-warning-subtle text-warning">Yes (Schedule Controlled)</span>
                                    @else
                                        <span class="text-muted">No</span>
                                    @endif
                                </dd>
                            </dl>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card-variant-d p-3 h-100">
                            <h6 class="fw-bold text-body border-bottom pb-2 mb-3"><i class="bi bi-sliders text-success me-2"></i>Inventory &amp; Pricing Parameters</h6>
                            <dl class="row mb-0 small">
                                <dt class="col-sm-4 text-muted">Base Dispensary Unit:</dt>
                                <dd class="col-sm-8 fw-bold text-primary">{{ $medicine->baseUnit->name ?? 'Unit' }}</dd>

                                <dt class="col-sm-4 text-muted">Purchase Cost:</dt>
                                <dd class="col-sm-8 text-body">${{ number_format($medicine->purchase_price, 2) }} / {{ $medicine->baseUnit->name ?? 'Unit' }}</dd>

                                <dt class="col-sm-4 text-muted">Selling Price:</dt>
                                <dd class="col-sm-8 fw-bold text-success">${{ number_format($medicine->selling_price, 2) }} / {{ $medicine->baseUnit->name ?? 'Unit' }}</dd>

                                <dt class="col-sm-4 text-muted">MRP (Max Retail):</dt>
                                <dd class="col-sm-8 text-body">${{ number_format($medicine->mrp, 2) }}</dd>

                                <dt class="col-sm-4 text-muted">Sales Tax / VAT:</dt>
                                <dd class="col-sm-8 text-body">{{ $medicine->is_taxable ? $medicine->tax_rate . '%' : 'Tax Exempt' }}</dd>

                                <dt class="col-sm-4 text-muted">Min / Max Stock:</dt>
                                <dd class="col-sm-8 text-body">{{ $medicine->min_stock }} / {{ $medicine->max_stock ?: 'Unlimited' }} {{ $medicine->baseUnit->name ?? '' }}</dd>

                                <dt class="col-sm-4 text-muted">Reorder Threshold:</dt>
                                <dd class="col-sm-8 text-body"><span class="badge bg-warning-subtle text-warning">{{ $medicine->reorder_level }} {{ $medicine->baseUnit->name ?? '' }}</span></dd>
                            </dl>
                        </div>
                    </div>

                    @if($medicine->notes)
                        <div class="col-12">
                            <div class="card-variant-d p-3">
                                <h6 class="fw-bold text-body mb-2"><i class="bi bi-file-text text-secondary me-2"></i>Clinical Notes &amp; Storage Conditions</h6>
                                <p class="text-muted small mb-0">{{ $medicine->notes }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- TAB 2: PACKAGING & UNIT CONVERSIONS -->
            <div class="tab-pane fade {{ $activeTab === 'conversions' ? 'show active' : '' }}" id="conversions-pane" role="tabpanel">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1 text-body">Multi-Packaging Multiplier Matrix</h6>
                        <p class="text-muted small mb-0">
                            Base Dispensary Unit: <strong class="text-primary">{{ $medicine->baseUnit->name ?? 'Unit' }}</strong>. Define packaging multipliers (e.g. 1 Box = 100 Tablets).
                        </p>
                    </div>
                    @if($availableUnits->count() > 0)
                        <button type="button" class="btn btn-sm btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#createConversionModal">
                            <i class="bi bi-plus-lg"></i> Add Conversion Rule
                        </button>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Packaging Unit</th>
                                <th>Conversion Multiplier</th>
                                <th>Selling Price</th>
                                <th>Unit Barcode</th>
                                <th>Sale Unit?</th>
                                <th>Purchase Unit?</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($medicine->unitConversions as $conversion)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-body">{{ $conversion->unit->name }}</div>
                                        <span class="badge bg-body-secondary text-body-secondary font-monospace">{{ $conversion->unit->symbol ?? $conversion->unit->name }}</span>
                                    </td>
                                    <td>
                                        <div class="badge bg-primary-subtle text-primary fs-6 px-3 py-1 font-monospace">
                                            1 {{ $conversion->unit->name }} = {{ (float)$conversion->conversion_factor }} {{ $medicine->baseUnit->name }}
                                        </div>
                                    </td>
                                    <td>
                                        @if($conversion->selling_price)
                                            <span class="fw-semibold text-success">${{ number_format($conversion->selling_price, 2) }}</span>
                                        @else
                                            <span class="text-muted small">Calculated (${{ number_format($medicine->selling_price * $conversion->conversion_factor, 2) }})</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="font-monospace text-body small">{{ $conversion->unit_barcode ?: '—' }}</span>
                                    </td>
                                    <td>
                                        @if($conversion->is_sale_unit)
                                            <span class="badge bg-success-subtle text-success">Yes</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">No</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($conversion->is_purchase_unit)
                                            <span class="badge bg-success-subtle text-success">Yes</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">No</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('medicines.conversions.destroy', [$medicine, $conversion]) }}" onsubmit="return confirm('Remove packaging conversion rule for {{ $conversion->unit->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove rule">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="bi bi-box fs-3 d-block mb-2"></i>
                                        No packaging conversions configured yet. This medicine is currently dispensed strictly in base units ({{ $medicine->baseUnit->name ?? 'Unit' }}).
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: BATCHES & INVENTORY LOTS -->
            <div class="tab-pane fade {{ $activeTab === 'batches' ? 'show active' : '' }}" id="batches-pane" role="tabpanel">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1 text-body">Batch / Lot Registry (FEFO Managed)</h6>
                        <p class="text-muted small mb-0">Track expiration dates, lot quantities, supplier costs and safety quarantine status.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#createBatchModal">
                        <i class="bi bi-plus-lg"></i> Add Batch Lot
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Batch / Lot #</th>
                                <th>Expiry Date</th>
                                <th>Mfg Date</th>
                                <th>Supplier</th>
                                <th>Cost Price</th>
                                <th>Selling Price</th>
                                <th class="text-center">Available Stock</th>
                                <th class="text-center">Lot Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($medicine->batches as $batch)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body font-monospace">{{ $batch->batch_number }}</div>
                                        <div class="text-muted small">Received: {{ (float)$batch->received_quantity }} {{ $medicine->baseUnit->name }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-body">{{ \Carbon\Carbon::parse($batch->expiry_date)->format('M d, Y') }}</div>
                                        @php
                                            $daysLeft = \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($batch->expiry_date), false);
                                        @endphp
                                        @if($daysLeft < 0)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">
                                                Expired ({{ abs($daysLeft) }}d ago)
                                            </span>
                                        @elseif($daysLeft <= 90)
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">
                                                Near Expiry ({{ $daysLeft }}d left)
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                                Healthy ({{ $daysLeft }}d left)
                                            </span>
                                        @endif
                                    </td>
                                    <td>{{ $batch->manufacturing_date ? \Carbon\Carbon::parse($batch->manufacturing_date)->format('M d, Y') : '—' }}</td>
                                    <td>{{ $batch->supplier->company_name ?? 'Direct Opening' }}</td>
                                    <td>${{ number_format($batch->purchase_cost, 2) }}</td>
                                    <td>${{ number_format($batch->selling_price, 2) }}</td>
                                    <td class="text-center">
                                        <div class="h6 mb-0 fw-bold {{ $batch->available_quantity > 0 ? 'text-success' : 'text-danger' }}">
                                            {{ (float)$batch->available_quantity }} {{ $medicine->baseUnit->name }}
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @if($batch->is_recalled)
                                            <span class="badge bg-purple-subtle text-purple border border-purple-subtle rounded-pill px-3 py-1">Recalled</span>
                                        @elseif($batch->is_blocked)
                                            <span class="badge bg-danger text-white rounded-pill px-3 py-1">Blocked</span>
                                        @elseif($batch->status->value === 'expired')
                                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1">Expired</span>
                                        @elseif($batch->status->value === 'near_expiry')
                                            <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-1">Near Expiry</span>
                                        @elseif($batch->available_quantity <= 0)
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">Depleted</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        <i class="bi bi-layers fs-3 d-block mb-2"></i>
                                        No active batches found for this product. Click "Add Batch Lot" above to create an initial batch lot with opening stock.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: STOCK MOVEMENT / LEDGER -->
            <div class="tab-pane fade {{ $activeTab === 'ledger' ? 'show active' : '' }}" id="ledger-pane" role="tabpanel">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold mb-1 text-body">Audit Trail &bull; Stock Ledger Deltas</h6>
                        <p class="text-muted small mb-0">Real-time inventory changes recorded for this medicine.</p>
                    </div>
                    <a href="{{ route('stock-movements.index', ['medicine_id' => $medicine->id]) }}" class="btn btn-sm btn-pharmacy-secondary">
                        <i class="bi bi-box-arrow-up-right me-1"></i> View Full Stock Ledger
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Batch Lot</th>
                                <th>Movement Type</th>
                                <th>Quantity In</th>
                                <th>Quantity Out</th>
                                <th>Base Quantity</th>
                                <th>Balance Snapshot</th>
                                <th>Recorded By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($medicine->stockMovements as $movement)
                                <tr>
                                    <td class="small text-muted">{{ $movement->created_at->format('M d, Y H:i') }}</td>
                                    <td><span class="font-monospace text-body">{{ $movement->batch->batch_number ?? '—' }}</span></td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-1">
                                            {{ str_replace('_', ' ', strtoupper($movement->movement_type)) }}
                                        </span>
                                    </td>
                                    <td class="text-success fw-semibold">{{ $movement->quantity_in > 0 ? '+' . (float)$movement->quantity_in : '—' }}</td>
                                    <td class="text-danger fw-semibold">{{ $movement->quantity_out > 0 ? '-' . (float)$movement->quantity_out : '—' }}</td>
                                    <td><span class="badge bg-body-secondary text-body font-monospace">{{ (float)$movement->base_quantity }}</span></td>
                                    <td class="fw-bold text-body">{{ (float)$movement->balance_after }} {{ $medicine->baseUnit->name }}</td>
                                    <td class="small text-muted">{{ $movement->user->name ?? 'System' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        No stock ledger movements logged yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 5: SALES HISTORY (PHASE 2 DB VERIFIED, PHASE 4 WORKFLOW READY) -->
            <div class="tab-pane fade {{ $activeTab === 'sales' ? 'show active' : '' }}" id="sales-pane" role="tabpanel">
                <div class="text-center py-5">
                    <div class="rounded-circle bg-primary-subtle text-primary mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                        <i class="bi bi-cart-check fs-2"></i>
                    </div>
                    <h5 class="fw-bold text-body">POS &amp; Dispensary Sales History</h5>
                    <p class="text-muted small mx-auto" style="max-width: 480px;">
                        Sales transaction logs and FEFO batch deductions will appear here once the POS &amp; Dispensary Sales workflow is activated in upcoming Phase 4.
                    </p>
                    <span class="badge bg-body-secondary text-body-secondary border px-3 py-1">Database Relations Verified &bull; POS Phase Upcoming</span>
                </div>
            </div>

            <!-- TAB 6: PURCHASES HISTORY (PHASE 2 DB VERIFIED, PHASE 5 WORKFLOW READY) -->
            <div class="tab-pane fade {{ $activeTab === 'purchases' ? 'show active' : '' }}" id="purchases-pane" role="tabpanel">
                <div class="text-center py-5">
                    <div class="rounded-circle bg-success-subtle text-success mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                        <i class="bi bi-truck fs-2"></i>
                    </div>
                    <h5 class="fw-bold text-body">Supplier Purchases &amp; Inbound GRN History</h5>
                    <p class="text-muted small mx-auto" style="max-width: 480px;">
                        Procurement records, purchase orders and Goods Received Notes will appear here once the Supplier Invoicing workflow is activated in upcoming Phase 5.
                    </p>
                    <span class="badge bg-body-secondary text-body-secondary border px-3 py-1">Database Relations Verified &bull; Purchases Phase Upcoming</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: ADD CONVERSION RULE -->
<div class="modal fade" id="createConversionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border">
            <form method="POST" action="{{ route('medicines.conversions.store', $medicine) }}">
                @csrf
                <input type="hidden" name="medicine_id" value="{{ $medicine->id }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-box text-primary me-2"></i>Add Packaging Unit Multiplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Base Unit for this medicine is <strong>{{ $medicine->baseUnit->name }}</strong>. Specify how many base units make up 1 of the chosen packaging unit.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Packaging Unit <span class="text-danger">*</span></label>
                        <select name="unit_id" class="form-select" required>
                            <option value="">Select Packaging Unit...</option>
                            @foreach($availableUnits as $u)
                                <option value="{{ $u->id }}">1 {{ $u->name }} ({{ $u->symbol ?? $u->name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Multiplier to {{ $medicine->baseUnit->name }} <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">=</span>
                            <input type="number" step="0.0001" min="0.0001" name="conversion_factor" class="form-control" placeholder="e.g., 10 for Strip of 10, 100 for Box of 100" required>
                            <span class="input-group-text">{{ $medicine->baseUnit->name }}</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Packaging Unit Selling Price ($)</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" min="0" name="selling_price" class="form-control" placeholder="Leave empty to auto-multiply base selling price">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Packaging Unit Barcode</label>
                        <input type="text" name="unit_barcode" class="form-control font-monospace" placeholder="Optional barcode printed on outer box/strip">
                    </div>

                    <div class="d-flex gap-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_sale_unit" value="1" id="isSaleUnit" checked>
                            <label class="form-check-label fw-semibold" for="isSaleUnit">Available for POS Sale</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_purchase_unit" value="1" id="isPurUnit" checked>
                            <label class="form-check-label fw-semibold" for="isPurUnit">Available for Purchase</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-pharmacy-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pharmacy-primary">Save Multiplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: ADD BATCH LOT (WITH ATOMIC OPENING STOCK) -->
<div class="modal fade" id="createBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border">
            <form method="POST" action="{{ route('medicines.batches.store', $medicine) }}">
                @csrf
                <input type="hidden" name="medicine_id" value="{{ $medicine->id }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-success me-2"></i>Add Inventory Batch &amp; Opening Stock</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-primary small mb-3">
                        <i class="bi bi-shield-lock me-1"></i> Creating this batch with an opening stock quantity will automatically execute an <strong>atomic database transaction</strong> creating both the batch and an immutable <strong>Stock Ledger opening movement</strong>.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Batch / Lot Number <span class="text-danger">*</span></label>
                            <input type="text" name="batch_number" class="form-control font-monospace" placeholder="e.g., LOT-2026-A109" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Supplier Source</label>
                            <select name="supplier_id" class="form-select">
                                <option value="">Select Supplier (optional)...</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->company_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Manufacturing Date</label>
                            <input type="date" name="manufacturing_date" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Expiry Date <span class="text-danger">*</span></label>
                            <input type="date" name="expiry_date" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Batch Purchase Cost <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="purchase_cost" class="form-control" value="{{ $medicine->purchase_price }}" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Batch Selling Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="selling_price" class="form-control" value="{{ $medicine->selling_price }}" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">MRP (Retail Cap)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="mrp" class="form-control" value="{{ $medicine->mrp }}">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Initial Opening Stock Quantity <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="quantity" class="form-control" placeholder="0.00" value="0.00" required>
                                <span class="input-group-text">{{ $medicine->baseUnit->name ?? 'Units' }}</span>
                            </div>
                            <div class="form-text small">Enter available physical quantity currently on dispensary shelf.</div>
                        </div>

                        <div class="col-md-6 d-flex align-items-center gap-4 pt-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_blocked" value="1" id="isBatchBlocked">
                                <label class="form-check-label fw-semibold text-danger" for="isBatchBlocked">Block Batch</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_recalled" value="1" id="isBatchRecalled">
                                <label class="form-check-label fw-semibold text-purple" for="isBatchRecalled">Quarantine / Recall</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-pharmacy-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pharmacy-primary">Create Batch &amp; Record Opening Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
