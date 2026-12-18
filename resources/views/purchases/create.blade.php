@extends('layouts.app')

@section('title', 'New Purchase Entry')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}" class="text-decoration-none">Purchases</a></li>
                    <li class="breadcrumb-item active" aria-current="page">New Purchase</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1 text-body" style="letter-spacing: -0.025em;">New Purchase &amp; Inbound Goods Receipt</h1>
            <p class="text-muted small mb-0">Record supplier invoice, medicine batch lot details, unit conversions, and incoming stock.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('purchases.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Purchases
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <strong class="fw-semibold">Please correct the following errors:</strong>
            </div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('purchases.store') }}" method="POST" id="purchaseForm">
        @csrf

        <!-- 1. HEADER SECTION -->
        <div class="card-variant-d p-4 mb-4">
            <h5 class="fw-bold mb-3 text-body d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-primary"></i> Purchase Invoice Details
            </h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Purchase Order # <span class="text-danger">*</span></label>
                    <input type="text" name="purchase_number" class="form-control font-monospace bg-light" value="{{ old('purchase_number', $suggestedNumber) }}" required readonly>
                    <div class="form-text" style="font-size: 0.75rem;">Concurrency-safe generated identifier.</div>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                </div>

                <div class="col-md-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold text-muted mb-0">Supplier <span class="text-danger">*</span></label>
                        <button type="button" class="btn btn-link p-0 text-decoration-none small text-primary" data-bs-toggle="modal" data-bs-target="#quickSupplierModal">
                            <i class="bi bi-plus-circle me-1"></i>Quick Add
                        </button>
                    </div>
                    <select name="supplier_id" id="supplierSelect" class="form-select" required>
                        <option value="">Select Supplier...</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>
                                {{ $sup->company_name }} ({{ $sup->supplier_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Supplier Invoice / Challan #</label>
                    <input type="text" name="invoice_number" class="form-control" placeholder="e.g. INV-2026-908" value="{{ old('invoice_number') }}">
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-muted">Notes / Procurement Remarks</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Optional notes, delivery condition, payment terms, or shipping notes...">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <!-- 2. MEDICINE ITEMS ENTRY TABLE -->
        <div class="card-variant-d p-4 mb-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-body d-flex align-items-center gap-2">
                        <i class="bi bi-capsule text-teal"></i> Medicine Items &amp; Batches
                    </h5>
                    <div class="small text-muted">Multiple batches and unit conversions are automatically traced and calculated.</div>
                </div>
                <button type="button" class="btn btn-sm btn-pharmacy-secondary" id="addItemBtn">
                    <i class="bi bi-plus-circle me-1"></i> Add Another Medicine
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" id="itemsTable" style="font-size: 0.85rem; min-width: 1100px;">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th style="width: 25%;">Medicine &amp; Details <span class="text-danger">*</span></th>
                            <th style="width: 12%;">Batch # <span class="text-danger">*</span></th>
                            <th style="width: 11%;">Expiry Date <span class="text-danger">*</span></th>
                            <th style="width: 11%;">Unit <span class="text-danger">*</span></th>
                            <th style="width: 8%;">Quantity <span class="text-danger">*</span></th>
                            <th style="width: 7%;">Free Qty</th>
                            <th style="width: 9%;">Cost / Unit <span class="text-danger">*</span></th>
                            <th style="width: 8%;">Selling Price</th>
                            <th style="width: 7%;">Disc %</th>
                            <th style="width: 7%;">Tax %</th>
                            <th style="width: 10%;" class="text-end">Line Total</th>
                            <th style="width: 4%;" class="text-center"><i class="bi bi-trash"></i></th>
                        </tr>
                    </thead>
                    <tbody id="itemsContainer">
                        <!-- Dynamic Item Rows Will Be Rendered Here -->
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                <button type="button" class="btn btn-sm btn-outline-primary" id="addAnotherItemBtn">
                    <i class="bi bi-plus-lg me-1"></i> Add Item Row
                </button>
            </div>
        </div>

        <!-- 3. FINANCIAL SUMMARY & PAYMENT SECTION -->
        <div class="row g-4 mb-4">
            <!-- Left: Notes & Payment Settlement -->
            <div class="col-lg-7">
                <div class="card-variant-d p-4 h-100">
                    <h5 class="fw-bold mb-3 text-body d-flex align-items-center gap-2">
                        <i class="bi bi-wallet2 text-success"></i> Immediate Payment Settlement (Optional)
                    </h5>
                    <p class="text-muted small">You can record full or partial settlement right now upon receiving, or leave it due to settle via Supplier Payments module later.</p>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="pay_now" value="1" id="payNowSwitch" {{ old('pay_now') ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="payNowSwitch">Record Payment Now</label>
                    </div>

                    <div id="paymentFields" class="{{ old('pay_now') ? '' : 'd-none' }} border rounded-3 p-3 bg-light">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method_id" id="paymentMethodSelect" class="form-select form-select-sm">
                                    <option value="">Select Method...</option>
                                    @foreach($paymentMethods as $pm)
                                        <option value="{{ $pm->id }}" data-account="{{ $pm->account_id }}" {{ old('payment_method_id') == $pm->id ? 'selected' : '' }}>
                                            {{ $pm->name }} ({{ ucfirst($pm->type) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Paid From Account</label>
                                <select name="account_id" id="accountSelect" class="form-select form-select-sm">
                                    <option value="">Select Financial Account...</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->name }} (${{ number_format($acc->current_balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Payment Amount ($) <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="0" name="payment_amount" id="paymentAmountInput" class="form-control" value="{{ old('payment_amount', '0.00') }}">
                                </div>
                                <div class="d-flex gap-2 mt-1">
                                    <button type="button" class="btn btn-link p-0 small text-decoration-none" id="payFullBtn">Pay Full Amount</button>
                                    <span class="text-muted">•</span>
                                    <button type="button" class="btn btn-link p-0 small text-decoration-none text-muted" id="clearPayBtn">Clear</button>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Reference / Transaction ID</label>
                                <input type="text" name="payment_reference" class="form-control form-control-sm" placeholder="Check #, TRx ID, Slip #" value="{{ old('payment_reference') }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold text-muted">Payment Remarks</label>
                                <input type="text" name="payment_notes" class="form-control form-control-sm" placeholder="Settlement note..." value="{{ old('payment_notes') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Calculation Breakdown -->
            <div class="col-lg-5">
                <div class="card-variant-d p-4 h-100">
                    <h5 class="fw-bold mb-3 text-body d-flex align-items-center gap-2">
                        <i class="bi bi-calculator text-primary"></i> Costing &amp; Payable Summary
                    </h5>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Items Subtotal:</span>
                        <span class="fw-semibold font-monospace" id="calcSubtotal">$0.00</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Order Discount ($):</span>
                        <div style="width: 140px;">
                            <input type="number" step="0.01" min="0" name="discount_amount" id="orderDiscountInput" class="form-control form-control-sm text-end font-monospace" value="{{ old('discount_amount', '0.00') }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Order Tax ($):</span>
                        <div style="width: 140px;">
                            <input type="number" step="0.01" min="0" name="tax_amount" id="orderTaxInput" class="form-control form-control-sm text-end font-monospace" value="{{ old('tax_amount', '0.00') }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Shipping / Freight ($):</span>
                        <div style="width: 140px;">
                            <input type="number" step="0.01" min="0" name="shipping_cost" id="orderShippingInput" class="form-control form-control-sm text-end font-monospace" value="{{ old('shipping_cost', '0.00') }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                        <span class="h5 fw-bold mb-0 text-body">Grand Total:</span>
                        <span class="h4 fw-bold mb-0 text-primary font-monospace" id="calcGrandTotal">$0.00</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom text-success">
                        <span>Paid Now:</span>
                        <span class="fw-semibold font-monospace" id="calcPaidAmount">$0.00</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 text-danger">
                        <span class="fw-bold">Payable Due:</span>
                        <span class="fw-bold font-monospace fs-5" id="calcDueAmount">$0.00</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. SUBMIT ACTION BUTTONS -->
        <div class="card-variant-d p-3 mb-5 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">
                    Cancel
                </a>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="submit" name="action" value="draft" class="btn btn-secondary px-4">
                    <i class="bi bi-save me-1"></i> Save as Draft
                </button>
                <button type="submit" name="action" value="receive" class="btn btn-success px-4" id="receiveSubmitBtn" onclick="return confirm('Confirm and receive purchase? This will atomically update stock ledger and supplier payables.');">
                    <i class="bi bi-box-seam me-1"></i> Receive &amp; Update Stock
                </button>
            </div>
        </div>
    </form>
</div>

<!-- QUICK ADD SUPPLIER MODAL -->
<div class="modal fade" id="quickSupplierModal" tabindex="-1" aria-labelledby="quickSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="quickSupplierModalLabel"><i class="bi bi-truck me-2 text-primary"></i>Quick Add Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="quickSupplierForm">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Company / Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" class="form-control" required placeholder="e.g. Acme Pharmaceuticals">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control" placeholder="Representative name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" required placeholder="Phone number">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="vendor@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Opening Balance ($)</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="0.00">
                    </div>
                    <div id="quickSupplierError" class="alert alert-danger d-none py-2 small"></div>
                    <div class="text-end">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary btn-sm px-3" id="saveQuickSupplierBtn">Save Supplier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let rowIndex = 0;
    const itemsContainer = document.getElementById('itemsContainer');
    const searchUrl = "{{ route('api.medicines.search') }}";
    const conversionUrl = "{{ route('api.medicines.conversion') }}";

    // Add row function
    function createRow(data = {}) {
        const i = rowIndex++;
        const tr = document.createElement('tr');
        tr.id = `row-${i}`;
        tr.innerHTML = `
            <td>
                <div class="position-relative">
                    <input type="text" class="form-control form-control-sm med-search-input" placeholder="Type name, generic, SKU, barcode..." autocomplete="off" value="${data.med_name || ''}" required>
                    <input type="hidden" name="items[${i}][medicine_id]" class="med-id-input" value="${data.medicine_id || ''}" required>
                    <div class="med-details small text-muted mt-1 ${data.med_details ? '' : 'd-none'}">${data.med_details || ''}</div>
                    <div class="dropdown-menu search-dropdown-menu w-100 shadow border-0 p-1" style="max-height: 250px; overflow-y: auto; display: none; position: absolute; z-index: 1050;"></div>
                </div>
            </td>
            <td>
                <input type="text" name="items[${i}][batch_number]" class="form-control form-control-sm font-monospace text-uppercase" placeholder="LOT-XXXX" value="${data.batch_number || ''}" required>
            </td>
            <td>
                <input type="date" name="items[${i}][expiry_date]" class="form-control form-control-sm expiry-input" value="${data.expiry_date || ''}" required>
                <div class="expiry-feedback small mt-1 font-monospace" style="font-size: 0.7rem;"></div>
            </td>
            <td>
                <select name="items[${i}][unit_id]" class="form-select form-select-sm unit-select" required>
                    <option value="">Select...</option>
                </select>
                <div class="conversion-preview-badge badge bg-info-subtle text-info border border-info-subtle mt-1 text-wrap d-none" style="font-size: 0.68rem;"></div>
            </td>
            <td>
                <input type="number" step="0.01" min="0.01" name="items[${i}][quantity]" class="form-control form-control-sm text-end qty-input" value="${data.quantity || '1'}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${i}][free_quantity]" class="form-control form-control-sm text-end free-qty-input" value="${data.free_quantity || '0'}" title="Supplier bonus free units. Increases stock but does not add to payable.">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${i}][unit_cost]" class="form-control form-control-sm text-end cost-input font-monospace" value="${data.unit_cost || '0.00'}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${i}][selling_price]" class="form-control form-control-sm text-end sell-input font-monospace" value="${data.selling_price || '0.00'}" placeholder="Sell price">
            </td>
            <td>
                <input type="number" step="0.01" min="0" max="100" name="items[${i}][discount_percent]" class="form-control form-control-sm text-end disc-input" value="${data.discount_percent || '0'}">
            </td>
            <td>
                <input type="number" step="0.01" min="0" max="100" name="items[${i}][tax_percent]" class="form-control form-control-sm text-end tax-input" value="${data.tax_percent || '0'}">
            </td>
            <td class="text-end font-monospace fw-semibold line-total-cell text-body">
                $0.00
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-icon btn-ghost-danger rounded-circle remove-row-btn" title="Remove Item">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        `;

        itemsContainer.appendChild(tr);
        bindRowEvents(tr);
        recalcTotals();
    }

    function bindRowEvents(tr) {
        const searchInput = tr.querySelector('.med-search-input');
        const medIdInput = tr.querySelector('.med-id-input');
        const detailsDiv = tr.querySelector('.med-details');
        const dropdownMenu = tr.querySelector('.search-dropdown-menu');
        const unitSelect = tr.querySelector('.unit-select');
        const conversionBadge = tr.querySelector('.conversion-preview-badge');
        const expiryInput = tr.querySelector('.expiry-input');
        const expiryFeedback = tr.querySelector('.expiry-feedback');

        const qtyInput = tr.querySelector('.qty-input');
        const freeQtyInput = tr.querySelector('.free-qty-input');
        const costInput = tr.querySelector('.cost-input');
        const sellInput = tr.querySelector('.sell-input');
        const discInput = tr.querySelector('.disc-input');
        const taxInput = tr.querySelector('.tax-input');
        const removeBtn = tr.querySelector('.remove-row-btn');

        // Expiry feedback
        expiryInput.addEventListener('change', function () {
            if (!this.value) {
                expiryFeedback.textContent = '';
                return;
            }
            const exp = new Date(this.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const diffTime = exp - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            if (diffDays <= 0) {
                expiryFeedback.innerHTML = '<span class="text-danger fw-bold"><i class="bi bi-exclamation-octagon"></i> Expired! Blocked</span>';
                this.classList.add('is-invalid');
            } else if (diffDays <= 90) {
                expiryFeedback.innerHTML = `<span class="text-warning"><i class="bi bi-exclamation-triangle"></i> Near Expiry (${diffDays}d)</span>`;
                this.classList.remove('is-invalid');
            } else {
                expiryFeedback.innerHTML = `<span class="text-success"><i class="bi bi-check-circle"></i> Good (${diffDays}d)</span>`;
                this.classList.remove('is-invalid');
            }
        });

        // Search debounce
        let searchTimeout = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);
            const q = this.value.trim();
            if (q.length < 1) {
                dropdownMenu.style.display = 'none';
                return;
            }

            searchTimeout = setTimeout(() => {
                fetch(`${searchUrl}?q=${encodeURIComponent(q)}`)
                    .then(res => res.json())
                    .then(data => {
                        dropdownMenu.innerHTML = '';
                        if (data.length === 0) {
                            dropdownMenu.innerHTML = '<div class="p-2 text-muted small">No medicines found.</div>';
                        } else {
                            data.forEach(item => {
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.className = 'dropdown-item p-2 border-bottom text-start';
                                btn.innerHTML = `
                                    <div class="fw-bold">${item.name} <span class="badge bg-secondary-subtle text-secondary small font-monospace">${item.strength || ''}</span></div>
                                    <div class="small text-muted">${item.generic || 'No Generic'} • ${item.manufacturer || ''}</div>
                                `;
                                btn.addEventListener('click', () => {
                                    searchInput.value = item.name;
                                    medIdInput.value = item.id;
                                    detailsDiv.textContent = `${item.generic || ''} | ${item.dosage_form || ''} | Base: ${item.base_unit || ''}`;
                                    detailsDiv.classList.remove('d-none');
                                    dropdownMenu.style.display = 'none';

                                    // Populate units
                                    unitSelect.innerHTML = '';
                                    if (item.units && item.units.length > 0) {
                                        item.units.forEach(u => {
                                            const opt = document.createElement('option');
                                            opt.value = u.id;
                                            opt.textContent = u.name + (u.is_base ? ' (Base)' : ` (x${u.conversion_factor})`);
                                            opt.dataset.factor = u.conversion_factor;
                                            opt.dataset.base = u.is_base ? '1' : '0';
                                            unitSelect.appendChild(opt);
                                        });
                                    }

                                    // Defaults
                                    if (item.purchase_price > 0 && (!costInput.value || parseFloat(costInput.value) === 0)) {
                                        costInput.value = item.purchase_price.toFixed(2);
                                    }
                                    if (item.selling_price > 0 && (!sellInput.value || parseFloat(sellInput.value) === 0)) {
                                        sellInput.value = item.selling_price.toFixed(2);
                                    }

                                    updateConversionPreview(tr);
                                    recalcTotals();
                                });
                                dropdownMenu.appendChild(btn);
                            });
                        }
                        dropdownMenu.style.display = 'block';
                    });
            }, 250);
        });

        // Hide dropdown when clicking outside
        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.style.display = 'none';
            }
        });

        // Unit change preview
        unitSelect.addEventListener('change', () => updateConversionPreview(tr));
        qtyInput.addEventListener('input', () => { updateConversionPreview(tr); recalcTotals(); });
        freeQtyInput.addEventListener('input', () => { updateConversionPreview(tr); recalcTotals(); });
        costInput.addEventListener('input', recalcTotals);
        discInput.addEventListener('input', recalcTotals);
        taxInput.addEventListener('input', recalcTotals);

        // Remove row
        removeBtn.addEventListener('click', function () {
            if (document.querySelectorAll('#itemsContainer tr').length <= 1) {
                alert('At least one medicine item is required.');
                return;
            }
            tr.remove();
            recalcTotals();
        });
    }

    function updateConversionPreview(tr) {
        const medId = tr.querySelector('.med-id-input').value;
        const unitSelect = tr.querySelector('.unit-select');
        const unitId = unitSelect.value;
        const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
        const freeQty = parseFloat(tr.querySelector('.free-qty-input').value) || 0;
        const badge = tr.querySelector('.conversion-preview-badge');

        if (!medId || !unitId) {
            badge.classList.add('d-none');
            return;
        }

        const totalQty = qty + freeQty;
        fetch(`${conversionUrl}?medicine_id=${medId}&unit_id=${unitId}&quantity=${totalQty}`)
            .then(res => res.json())
            .then(data => {
                if (data.configured) {
                    badge.textContent = `⇄ ${data.preview_text}`;
                    badge.className = 'conversion-preview-badge badge bg-info-subtle text-info border border-info-subtle mt-1 text-wrap d-inline-block';
                } else {
                    badge.textContent = data.error || 'Conversion not configured';
                    badge.className = 'conversion-preview-badge badge bg-danger-subtle text-danger border border-danger-subtle mt-1 text-wrap d-inline-block';
                }
            })
            .catch(() => {
                badge.classList.add('d-none');
            });
    }

    function recalcTotals() {
        let subtotal = 0;

        document.querySelectorAll('#itemsContainer tr').forEach(tr => {
            const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
            const cost = parseFloat(tr.querySelector('.cost-input').value) || 0;
            const discP = parseFloat(tr.querySelector('.disc-input').value) || 0;
            const taxP = parseFloat(tr.querySelector('.tax-input').value) || 0;

            const base = qty * cost; // Free qty is NOT billed to payable
            const disc = base * (discP / 100);
            const taxable = Math.max(0, base - disc);
            const tax = taxable * (taxP / 100);
            const lineTotal = taxable + tax;

            tr.querySelector('.line-total-cell').textContent = '$' + lineTotal.toFixed(2);
            subtotal += lineTotal;
        });

        const orderDiscount = parseFloat(document.getElementById('orderDiscountInput').value) || 0;
        const orderTax = parseFloat(document.getElementById('orderTaxInput').value) || 0;
        const orderShipping = parseFloat(document.getElementById('orderShippingInput').value) || 0;

        const grandTotal = Math.max(0, (subtotal - orderDiscount) + orderTax + orderShipping);

        document.getElementById('calcSubtotal').textContent = '$' + subtotal.toFixed(2);
        document.getElementById('calcGrandTotal').textContent = '$' + grandTotal.toFixed(2);

        // Payment calculation
        const payNow = document.getElementById('payNowSwitch').checked;
        const payInput = document.getElementById('paymentAmountInput');
        const paidAmount = payNow ? (parseFloat(payInput.value) || 0) : 0;
        const dueAmount = Math.max(0, grandTotal - paidAmount);

        document.getElementById('calcPaidAmount').textContent = '$' + paidAmount.toFixed(2);
        document.getElementById('calcDueAmount').textContent = '$' + dueAmount.toFixed(2);
    }

    // Header calculation triggers
    document.getElementById('orderDiscountInput').addEventListener('input', recalcTotals);
    document.getElementById('orderTaxInput').addEventListener('input', recalcTotals);
    document.getElementById('orderShippingInput').addEventListener('input', recalcTotals);
    document.getElementById('paymentAmountInput').addEventListener('input', recalcTotals);

    // Pay now switch
    const payNowSwitch = document.getElementById('payNowSwitch');
    const paymentFields = document.getElementById('paymentFields');
    payNowSwitch.addEventListener('change', function () {
        if (this.checked) {
            paymentFields.classList.remove('d-none');
            // Auto fill with grand total if 0
            const grandTotal = parseFloat(document.getElementById('calcGrandTotal').textContent.replace('$', '')) || 0;
            if (parseFloat(document.getElementById('paymentAmountInput').value) === 0) {
                document.getElementById('paymentAmountInput').value = grandTotal.toFixed(2);
            }
        } else {
            paymentFields.classList.add('d-none');
        }
        recalcTotals();
    });

    document.getElementById('payFullBtn').addEventListener('click', function () {
        const grandTotal = parseFloat(document.getElementById('calcGrandTotal').textContent.replace('$', '')) || 0;
        document.getElementById('paymentAmountInput').value = grandTotal.toFixed(2);
        recalcTotals();
    });

    document.getElementById('clearPayBtn').addEventListener('click', function () {
        document.getElementById('paymentAmountInput').value = '0.00';
        recalcTotals();
    });

    // Add buttons
    document.getElementById('addItemBtn').addEventListener('click', () => createRow());
    document.getElementById('addAnotherItemBtn').addEventListener('click', () => createRow());

    // Initialize with 1 empty row
    createRow();

    // Quick Supplier AJAX Submission
    document.getElementById('saveQuickSupplierBtn').addEventListener('click', function () {
        const form = document.getElementById('quickSupplierForm');
        const formData = new FormData(form);
        const errDiv = document.getElementById('quickSupplierError');
        errDiv.classList.add('d-none');
        errDiv.textContent = '';

        fetch("{{ route('suppliers.store') }}", {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: formData,
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Validation error'));
            }
            return data;
        })
        .then(data => {
            if (data.supplier) {
                const sel = document.getElementById('supplierSelect');
                const opt = document.createElement('option');
                opt.value = data.supplier.id;
                opt.textContent = `${data.supplier.company_name} (${data.supplier.supplier_code})`;
                opt.selected = true;
                sel.appendChild(opt);

                const modal = bootstrap.Modal.getInstance(document.getElementById('quickSupplierModal'));
                if (modal) modal.hide();
                form.reset();
            }
        })
        .catch(err => {
            errDiv.textContent = err.message;
            errDiv.classList.remove('d-none');
        });
    });
});
</script>
@endpush
@endsection
