@extends('layouts.app')

@section('title', 'Edit Draft Purchase #' . $purchase->purchase_number)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}" class="text-decoration-none">Purchases</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('purchases.show', $purchase) }}" class="text-decoration-none">{{ $purchase->purchase_number }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit Draft</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Edit Draft Purchase</h1>
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle font-monospace">{{ $purchase->purchase_number }}</span>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Draft</span>
            </div>
            <p class="text-muted small mb-0">Modify unconfirmed purchase details, items, or proceed to receive into active stock.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i> Cancel &amp; View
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

    <form action="{{ route('purchases.update', $purchase) }}" method="POST" id="purchaseEditForm">
        @csrf
        @method('PUT')

        <!-- 1. HEADER SECTION -->
        <div class="card-variant-d p-4 mb-4">
            <h5 class="fw-bold mb-3 text-body d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-primary"></i> Purchase Invoice Details
            </h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Purchase Order #</label>
                    <input type="text" class="form-control font-monospace bg-light" value="{{ $purchase->purchase_number }}" readonly>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', $purchase->purchase_date->format('Y-m-d')) }}" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Supplier <span class="text-danger">*</span></label>
                    <select name="supplier_id" id="supplierSelect" class="form-select" required>
                        <option value="">Select Supplier...</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ old('supplier_id', $purchase->supplier_id) == $sup->id ? 'selected' : '' }}>
                                {{ $sup->company_name }} ({{ $sup->supplier_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Supplier Invoice / Challan #</label>
                    <input type="text" name="invoice_number" class="form-control" placeholder="e.g. INV-2026-908" value="{{ old('invoice_number', $purchase->invoice_number) }}">
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-muted">Notes / Procurement Remarks</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm">{{ old('notes', $purchase->notes) }}</textarea>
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
                    <div class="small text-muted">Update batches, quantities, and pricing.</div>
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
                        <!-- Populated by JS -->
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
            <div class="col-lg-7">
                <div class="card-variant-d p-4 h-100">
                    <h5 class="fw-bold mb-3 text-body d-flex align-items-center gap-2">
                        <i class="bi bi-wallet2 text-success"></i> Immediate Payment Settlement (Upon Receiving)
                    </h5>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="pay_now" value="1" id="payNowSwitch">
                        <label class="form-check-label fw-semibold" for="payNowSwitch">Record Payment Upon Receiving</label>
                    </div>

                    <div id="paymentFields" class="d-none border rounded-3 p-3 bg-light">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Payment Method</label>
                                <select name="payment_method_id" id="paymentMethodSelect" class="form-select form-select-sm">
                                    <option value="">Select Method...</option>
                                    @foreach($paymentMethods as $pm)
                                        <option value="{{ $pm->id }}">{{ $pm->name }} ({{ ucfirst($pm->type) }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Paid From Account</label>
                                <select name="account_id" id="accountSelect" class="form-select form-select-sm">
                                    <option value="">Select Financial Account...</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }} (${{ number_format($acc->current_balance, 2) }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Payment Amount ($)</label>
                                <input type="number" step="0.01" min="0" name="payment_amount" id="paymentAmountInput" class="form-control form-control-sm" value="0.00">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Reference / Transaction ID</label>
                                <input type="text" name="payment_reference" class="form-control form-control-sm" placeholder="Ref #">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card-variant-d p-4 h-100">
                    <h5 class="fw-bold mb-3 text-body d-flex align-items-center gap-2">
                        <i class="bi bi-calculator text-primary"></i> Costing &amp; Payable Summary
                    </h5>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Items Subtotal:</span>
                        <span class="fw-semibold font-monospace" id="calcSubtotal">${{ number_format($purchase->subtotal, 2) }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Order Discount ($):</span>
                        <div style="width: 140px;">
                            <input type="number" step="0.01" min="0" name="discount_amount" id="orderDiscountInput" class="form-control form-control-sm text-end font-monospace" value="{{ old('discount_amount', $purchase->discount_amount) }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Order Tax ($):</span>
                        <div style="width: 140px;">
                            <input type="number" step="0.01" min="0" name="tax_amount" id="orderTaxInput" class="form-control form-control-sm text-end font-monospace" value="{{ old('tax_amount', $purchase->tax_amount) }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="text-muted">Shipping / Freight ($):</span>
                        <div style="width: 140px;">
                            <input type="number" step="0.01" min="0" name="shipping_cost" id="orderShippingInput" class="form-control form-control-sm text-end font-monospace" value="{{ old('shipping_cost', $purchase->shipping_cost) }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-3 border-bottom">
                        <span class="h5 fw-bold mb-0 text-body">Grand Total:</span>
                        <span class="h4 fw-bold mb-0 text-primary font-monospace" id="calcGrandTotal">${{ number_format($purchase->grand_total, 2) }}</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-2 text-danger">
                        <span class="fw-bold">Payable Due:</span>
                        <span class="fw-bold font-monospace fs-5" id="calcDueAmount">${{ number_format($purchase->due_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. ACTION BUTTONS -->
        <div class="card-variant-d p-3 mb-5 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-outline-secondary">
                Cancel
            </a>

            <div class="d-flex align-items-center gap-2">
                <button type="submit" name="action" value="draft" class="btn btn-secondary px-4">
                    <i class="bi bi-save me-1"></i> Update Draft
                </button>
                <button type="submit" name="action" value="receive" class="btn btn-success px-4" onclick="return confirm('Update and receive purchase into active stock?');">
                    <i class="bi bi-box-seam me-1"></i> Update &amp; Receive Stock
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let rowIndex = 0;
    const itemsContainer = document.getElementById('itemsContainer');
    const searchUrl = "{{ route('api.medicines.search') }}";
    const conversionUrl = "{{ route('api.medicines.conversion') }}";

    const initialItems = @json($purchase->items->map(function($it) {
        return [
            'medicine_id' => $it->medicine_id,
            'med_name' => $it->medicine->name ?? '',
            'med_details' => ($it->medicine->generic->name ?? '') . ' | ' . ($it->medicine->strength ?? ''),
            'batch_number' => $it->batch_number,
            'expiry_date' => $it->expiry_date->format('Y-m-d'),
            'unit_id' => $it->unit_id,
            'quantity' => (float)$it->quantity,
            'free_quantity' => (float)$it->free_quantity,
            'unit_cost' => (float)$it->unit_cost,
            'selling_price' => (float)$it->selling_price,
            'discount_percent' => (float)$it->discount_percent,
            'tax_percent' => (float)$it->tax_percent,
            'units' => [
                ['id' => $it->medicine->base_unit_id, 'name' => $it->medicine->baseUnit->name ?? 'Base', 'is_base' => true, 'conversion_factor' => 1.0],
                ...$it->medicine->unitConversions->map(fn($c) => ['id' => $c->unit_id, 'name' => $c->unit->name ?? 'Unit', 'is_base' => false, 'conversion_factor' => (float)$c->conversion_factor]),
            ]
        ];
    }));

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
                <input type="number" step="0.01" min="0" name="items[${i}][free_quantity]" class="form-control form-control-sm text-end free-qty-input" value="${data.free_quantity || '0'}">
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${i}][unit_cost]" class="form-control form-control-sm text-end cost-input font-monospace" value="${data.unit_cost !== undefined ? data.unit_cost : '0.00'}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${i}][selling_price]" class="form-control form-control-sm text-end sell-input font-monospace" value="${data.selling_price !== undefined ? data.selling_price : '0.00'}">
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

        // Prepopulate units if available in data
        if (data.units && data.units.length > 0) {
            const unitSelect = tr.querySelector('.unit-select');
            unitSelect.innerHTML = '';
            data.units.forEach(u => {
                const opt = document.createElement('option');
                opt.value = u.id;
                opt.textContent = u.name + (u.is_base ? ' (Base)' : ` (x${u.conversion_factor})`);
                if (data.unit_id && data.unit_id == u.id) opt.selected = true;
                unitSelect.appendChild(opt);
            });
        }

        bindRowEvents(tr);
        updateConversionPreview(tr);
        recalcTotals();
    }

    function bindRowEvents(tr) {
        const searchInput = tr.querySelector('.med-search-input');
        const medIdInput = tr.querySelector('.med-id-input');
        const detailsDiv = tr.querySelector('.med-details');
        const dropdownMenu = tr.querySelector('.search-dropdown-menu');
        const unitSelect = tr.querySelector('.unit-select');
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
            const diffDays = Math.ceil((exp - today) / (1000 * 60 * 60 * 24));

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

                                    unitSelect.innerHTML = '';
                                    if (item.units && item.units.length > 0) {
                                        item.units.forEach(u => {
                                            const opt = document.createElement('option');
                                            opt.value = u.id;
                                            opt.textContent = u.name + (u.is_base ? ' (Base)' : ` (x${u.conversion_factor})`);
                                            unitSelect.appendChild(opt);
                                        });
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

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.style.display = 'none';
            }
        });

        unitSelect.addEventListener('change', () => updateConversionPreview(tr));
        qtyInput.addEventListener('input', () => { updateConversionPreview(tr); recalcTotals(); });
        freeQtyInput.addEventListener('input', () => { updateConversionPreview(tr); recalcTotals(); });
        costInput.addEventListener('input', recalcTotals);
        discInput.addEventListener('input', recalcTotals);
        taxInput.addEventListener('input', recalcTotals);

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

            const base = qty * cost;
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
        document.getElementById('calcDueAmount').textContent = '$' + grandTotal.toFixed(2);
    }

    document.getElementById('orderDiscountInput').addEventListener('input', recalcTotals);
    document.getElementById('orderTaxInput').addEventListener('input', recalcTotals);
    document.getElementById('orderShippingInput').addEventListener('input', recalcTotals);

    document.getElementById('addItemBtn').addEventListener('click', () => createRow());
    document.getElementById('addAnotherItemBtn').addEventListener('click', () => createRow());

    // Load initial items
    if (initialItems.length > 0) {
        initialItems.forEach(it => createRow(it));
    } else {
        createRow();
    }
});
</script>
@endpush
@endsection
