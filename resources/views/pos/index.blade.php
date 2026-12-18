@extends('layouts.app')

@section('title', 'POS Dispensary Terminal')

@section('content')
<div class="container-fluid px-0" id="posApp">
    <!-- TOP HEADER / ACTION BAR -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3 pb-2 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <div class="stat-icon p-2 rounded-3 bg-primary text-white shadow-sm">
                <i class="bi bi-calculator fs-4"></i>
            </div>
            <div>
                <h1 class="h4 fw-bold mb-0 text-body" style="letter-spacing: -0.02em;">POS Dispensary Terminal</h1>
                <div class="text-muted small">
                    Cashier: <span class="fw-semibold text-body">{{ auth()->user()->name }}</span>
                    &bull; <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Active Session</span>
                    &bull; Date: <span class="text-body fw-medium">{{ date('d M Y') }}</span>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnHeldSales" data-bs-toggle="modal" data-bs-target="#heldSalesModal">
                <i class="bi bi-pause-circle me-1"></i> Held Sales (<span id="heldSalesBadge">{{ $heldSalesCount }}</span>) [F9]
            </button>
            <button type="button" class="btn btn-outline-warning btn-sm" id="btnHoldSale">
                <i class="bi bi-clock-history me-1"></i> Hold [F8]
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm" id="btnClearCart">
                <i class="bi bi-trash3 me-1"></i> Clear Cart
            </button>
            <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#shortcutsModal">
                <i class="bi bi-keyboard me-1"></i> Shortcuts [F1]
            </button>
            <a href="{{ route('sales.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-journal-text me-1"></i> Sales Ledger
            </a>
        </div>
    </div>

    <!-- MAIN POS WORKSPACE -->
    <div class="row g-3">
        <!-- LEFT / MAIN WORK AREA: SEARCH & CART -->
        <div class="col-lg-8 col-xl-8 d-flex flex-column gap-3">
            <!-- MEDICINE & BARCODE SEARCH PANEL -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-9 position-relative">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-transparent border-end-0 text-muted">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text"
                                       id="medicineSearchInput"
                                       class="form-control border-start-0 ps-0"
                                       placeholder="Scan barcode or search medicine name, generic, SKU... [F2]"
                                       autocomplete="off"
                                       autofocus>
                                <button class="btn btn-outline-secondary" type="button" id="btnClearSearch" style="display: none;">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>

                            <!-- Live Search Results Dropdown -->
                            <div id="searchResultsDropdown"
                                 class="position-absolute start-0 end-0 bg-body border rounded-3 shadow-lg p-2 mt-1 z-3"
                                 style="display: none; max-height: 420px; overflow-y: auto;">
                                <div id="searchResultsList" class="d-flex flex-column gap-1"></div>
                            </div>
                        </div>

                        <div class="col-12 col-md-3">
                            <div class="form-check form-switch d-flex align-items-center gap-2 p-2 bg-body-tertiary rounded-3 border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="barcodeModeToggle" checked>
                                <label class="form-check-label small fw-medium text-body mb-0" for="barcodeModeToggle">
                                    <i class="bi bi-upc-scan text-primary me-1"></i> Fast Barcode
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Barcode feedback alert banner -->
                    <div id="barcodeAlert" class="alert alert-warning py-2 px-3 mt-2 mb-0 d-flex align-items-center justify-content-between small" style="display: none;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <span id="barcodeAlertText"></span>
                        </div>
                        <button type="button" class="btn-close btn-close-sm" onclick="document.getElementById('barcodeAlert').style.display='none';"></button>
                    </div>
                </div>
            </div>

            <!-- CART ITEMS TABLE PANEL -->
            <div class="card shadow-sm border-0 rounded-3 flex-grow-1">
                <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                    <span class="fw-semibold text-body">
                        <i class="bi bi-cart3 me-1 text-primary"></i> Sale Cart
                        (<span id="cartCountBadge" class="text-primary fw-bold">0</span> items)
                    </span>
                    <span class="text-muted small">Automatic FEFO allocation enabled</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="min-height: 320px; max-height: 520px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0" id="cartTable">
                            <thead class="table-light sticky-top small text-muted text-uppercase" style="letter-spacing: 0.03em;">
                                <tr>
                                    <th style="width: 32%;">Medicine / Details</th>
                                    <th style="width: 16%;">Unit</th>
                                    <th style="width: 14%;">Unit Price</th>
                                    <th style="width: 15%;">Qty</th>
                                    <th style="width: 10%;">Disc %</th>
                                    <th style="width: 13%;" class="text-end">Total</th>
                                    <th style="width: 5%;" class="text-center"></th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody">
                                <tr id="emptyCartRow">
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <div class="py-4">
                                            <i class="bi bi-cart-x fs-1 opacity-50 mb-2"></i>
                                            <div class="fw-medium">Cart is currently empty</div>
                                            <p class="small text-muted mb-0">Scan barcode or search medicine to add items</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-body-tertiary py-2 px-3 d-flex align-items-center justify-content-between small border-top">
                    <span class="text-muted">Total Units in Cart: <strong id="totalCartUnitsText" class="text-body">0</strong></span>
                    <span class="text-muted">Stock re-verified securely inside checkout transaction</span>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE PANEL: CUSTOMER & FINANCIALS & CHECKOUT -->
        <div class="col-lg-4 col-xl-4 d-flex flex-column gap-3">
            <!-- 1. CUSTOMER SELECTOR PANEL -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-transparent py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                    <span class="fw-semibold text-body">
                        <i class="bi bi-person-circle me-1 text-primary"></i> Customer
                    </span>
                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#quickCustomerModal">
                        <i class="bi bi-person-plus-fill me-1"></i> Quick Add
                    </button>
                </div>
                <div class="card-body p-3">
                    <div class="position-relative mb-2">
                        <input type="text"
                               id="customerSearchInput"
                               class="form-control form-control-sm"
                               placeholder="Search customer by name, phone, code... [F3]"
                               autocomplete="off">
                        <!-- Customer Autocomplete Dropdown -->
                        <div id="customerResultsDropdown"
                             class="position-absolute start-0 end-0 bg-body border rounded-3 shadow-lg p-2 mt-1 z-3"
                             style="display: none; max-height: 250px; overflow-y: auto;">
                            <div id="customerResultsList" class="d-flex flex-column gap-1"></div>
                        </div>
                    </div>

                    <!-- Selected Customer Details Card -->
                    <div id="selectedCustomerBanner" class="p-2 rounded-2 bg-body-tertiary border d-flex align-items-center justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <strong id="customerNameDisplay" class="text-body small">Walk-in Customer</strong>
                                <span id="customerWalkInBadge" class="badge bg-secondary-subtle text-secondary small">Walk-in</span>
                            </div>
                            <div id="customerPhoneDisplay" class="text-muted" style="font-size: 0.75rem;">Cash sales only &bull; Credit blocked</div>
                        </div>
                        <button type="button" class="btn btn-link btn-sm text-muted p-0" id="btnResetCustomer" title="Reset to Walk-in" style="display: none;">
                            <i class="bi bi-x-circle fs-6"></i>
                        </button>
                    </div>

                    <!-- Real Customer Financial Details (Hidden for Walk-in) -->
                    <div id="customerFinancialInfo" class="mt-2 pt-2 border-top" style="display: none;">
                        <div class="row g-1 text-center" style="font-size: 0.75rem;">
                            <div class="col-4">
                                <div class="p-1 rounded bg-body border">
                                    <div class="text-muted">Due Balance</div>
                                    <div class="fw-bold text-danger" id="customerDueBadge">৳0.00</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-1 rounded bg-body border">
                                    <div class="text-muted">Credit Limit</div>
                                    <div class="fw-bold text-primary" id="customerCreditLimitBadge">৳0.00</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-1 rounded bg-body border">
                                    <div class="text-muted">Loyalty Pts</div>
                                    <div class="fw-bold text-success" id="customerLoyaltyBadge">0</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. CART TOTALS & FINANCIAL SUMMARY CARD -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-3 d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Cart Subtotal:</span>
                        <span class="fw-semibold text-body" id="subtotalDisplay">৳0.00</span>
                    </div>

                    <!-- Cart / Order Discount -->
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="text-muted small">Order Discount:</span>
                        <div class="d-flex align-items-center gap-1" style="max-width: 140px;">
                            <select id="discountTypeSelect" class="form-select form-select-sm py-0 px-1" style="width: 50px;">
                                <option value="fixed">৳</option>
                                <option value="percentage">%</option>
                            </select>
                            <input type="number"
                                   id="orderDiscountInput"
                                   class="form-control form-control-sm text-end"
                                   placeholder="0.00"
                                   min="0"
                                   step="any"
                                   {{ auth()->user()->hasPermission('pos.discount') || auth()->user()->isSuperAdmin() ? '' : 'disabled title="Requires pos.discount permission"' }}>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between text-muted small">
                        <span>Item Discounts:</span>
                        <span class="text-success" id="itemDiscountsDisplay">-৳0.00</span>
                    </div>

                    <div class="d-flex justify-content-between text-muted small">
                        <span>Tax / VAT:</span>
                        <span class="text-body" id="taxDisplay">+৳0.00</span>
                    </div>

                    <!-- GRAND TOTAL HIGHLIGHT -->
                    <div class="p-3 rounded-3 bg-primary text-white shadow-sm mt-1">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="text-white-50 text-uppercase fw-semibold" style="letter-spacing: 0.05em; font-size: 0.8rem;">Grand Total</span>
                            <span class="h2 fw-bold mb-0" id="grandTotalDisplay">৳0.00</span>
                        </div>
                    </div>

                    <!-- 3. PAYMENT SETTLEMENT SECTION -->
                    <div class="border-top pt-2 mt-1">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-semibold small text-body">Payment Settlement</span>
                            <button type="button" class="btn btn-link btn-sm text-primary p-0 text-decoration-none" id="btnToggleSplitPayment">
                                <i class="bi bi-diagram-2 me-1"></i> Split Tender
                            </button>
                        </div>

                        <!-- Single Payment Method Mode (Default) -->
                        <div id="singlePaymentMode">
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small text-muted mb-1">Method</label>
                                    <select id="primaryPaymentMethodSelect" class="form-select form-select-sm">
                                        @foreach($paymentMethods as $pm)
                                            <option value="{{ $pm->id }}" data-type="{{ $pm->type }}">{{ $pm->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-muted mb-1">Amount Paid [F4]</label>
                                    <input type="number"
                                           id="tenderAmountInput"
                                           class="form-control form-control-sm text-end fw-bold"
                                           placeholder="0.00"
                                           min="0"
                                           step="any">
                                </div>
                            </div>

                            <!-- Quick Cash Bills Bar -->
                            <div class="d-flex gap-1 mb-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm flex-fill py-0 btn-quick-cash" data-cash="exact">Exact</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm flex-fill py-0 btn-quick-cash" data-cash="100">৳100</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm flex-fill py-0 btn-quick-cash" data-cash="500">৳500</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm flex-fill py-0 btn-quick-cash" data-cash="1000">৳1000</button>
                            </div>

                            <!-- Optional Transaction Reference for Digital/Bank -->
                            <div id="primaryRefContainer" class="mb-2" style="display: none;">
                                <input type="text"
                                       id="primaryTxnRefInput"
                                       class="form-control form-control-sm"
                                       placeholder="Transaction / Reference ID...">
                            </div>
                        </div>

                        <!-- Split Payment Mode (Dynamic tenders) -->
                        <div id="splitPaymentMode" style="display: none;">
                            <div id="splitTendersContainer" class="d-flex flex-column gap-2 mb-2"></div>
                            <button type="button" class="btn btn-outline-primary btn-sm w-100 py-1" id="btnAddSplitRow">
                                <i class="bi bi-plus-circle me-1"></i> Add Another Payment Method
                            </button>
                        </div>

                        <!-- Balance Due & Change Indicator -->
                        <div class="row g-2 text-center mt-1">
                            <div class="col-6">
                                <div class="p-2 rounded bg-body-tertiary border">
                                    <div class="text-muted" style="font-size: 0.75rem;">Due Amount</div>
                                    <div class="fw-bold text-danger fs-6" id="dueAmountDisplay">৳0.00</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded bg-body-tertiary border">
                                    <div class="text-muted" style="font-size: 0.75rem;">Change Return</div>
                                    <div class="fw-bold text-success fs-6" id="changeAmountDisplay">৳0.00</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SALE NOTES / PRESCRIPTION NUMBER -->
                    <div class="mt-1">
                        <input type="text"
                               id="saleNotesInput"
                               class="form-control form-control-sm text-muted"
                               placeholder="Order notes / Doctor prescription reference...">
                    </div>

                    <!-- CHECKOUT SUBMIT BUTTON -->
                    <button type="button"
                            class="btn btn-success btn-lg w-100 fw-bold shadow mt-2 py-3"
                            id="btnCompleteCheckout">
                        <i class="bi bi-check2-circle fs-4 me-1"></i> COMPLETE SALE [F10]
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 1. QUICK ADD CUSTOMER MODAL -->
<!-- ========================================== -->
<div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header border-bottom py-2">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-person-plus text-primary me-1"></i> Quick Add Customer
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickCustomerForm">
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label small fw-medium">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="qcName" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-medium">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" id="qcPhone" class="form-control form-control-sm" placeholder="e.g. 01700000000" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small text-muted">Email (Optional)</label>
                            <input type="email" id="qcEmail" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted">Credit Limit (৳)</label>
                            <input type="number" id="qcCreditLimit" class="form-control form-control-sm" min="0" placeholder="0.00">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-muted">Address (Optional)</label>
                        <input type="text" id="qcAddress" class="form-control form-control-sm">
                    </div>
                    <div id="qcErrorAlert" class="alert alert-danger small py-1 px-2 mt-2" style="display: none;"></div>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Save &amp; Select</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. HELD SALES MODAL / DRAWER -->
<!-- ========================================== -->
<div class="modal fade" id="heldSalesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow border-0">
            <div class="modal-header border-bottom py-2">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-clock-history text-warning me-1"></i> Held Sales List
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive" style="max-height: 380px;">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted text-uppercase">
                            <tr>
                                <th>Invoice</th>
                                <th>Held At</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Grand Total</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="heldSalesTableBody">
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Loading held sales...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 3. KEYBOARD SHORTCUTS HELP MODAL -->
<!-- ========================================== -->
<div class="modal fade" id="shortcutsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header border-bottom py-2">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="bi bi-keyboard text-info me-1"></i> POS Keyboard Shortcuts
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <table class="table table-sm table-borderless mb-0">
                    <tbody>
                        <tr>
                            <td><kbd>F2</kbd></td>
                            <td>Focus Medicine / Barcode Search</td>
                        </tr>
                        <tr>
                            <td><kbd>F3</kbd></td>
                            <td>Focus Customer Search</td>
                        </tr>
                        <tr>
                            <td><kbd>F4</kbd></td>
                            <td>Focus Payment Tender Input</td>
                        </tr>
                        <tr>
                            <td><kbd>F8</kbd></td>
                            <td>Hold Current Cart</td>
                        </tr>
                        <tr>
                            <td><kbd>F9</kbd></td>
                            <td>Open Held Sales Drawer</td>
                        </tr>
                        <tr>
                            <td><kbd>F10</kbd></td>
                            <td>Complete Sale &amp; Checkout</td>
                        </tr>
                        <tr>
                            <td><kbd>Esc</kbd></td>
                            <td>Close Search Dropdown / Clear Search</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Got It</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 4. SALE COMPLETED / INVOICE PRINT MODAL -->
<!-- ========================================== -->
<div class="modal fade" id="saleSuccessModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0 text-center p-4">
            <div class="mb-3">
                <div class="d-inline-flex p-3 rounded-circle bg-success-subtle text-success fs-1">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
            <h4 class="fw-bold mb-1 text-body">Sale Completed Successfully!</h4>
            <p class="text-muted small mb-3">Invoice Number: <strong id="successInvoiceNo" class="text-body"></strong></p>

            <div class="d-flex flex-column gap-2 mb-3">
                <a href="#" id="btnThermalPrint" target="_blank" class="btn btn-primary btn-lg fw-bold">
                    <i class="bi bi-printer-fill me-1"></i> Print Thermal Receipt (80mm)
                </a>
                <a href="#" id="btnA4Print" target="_blank" class="btn btn-outline-secondary">
                    <i class="bi bi-file-earmark-text me-1"></i> View / Print A4 Invoice
                </a>
            </div>

            <button type="button" class="btn btn-outline-dark" id="btnNextSale" data-bs-dismiss="modal">
                <i class="bi bi-arrow-repeat me-1"></i> Start New Sale [Enter]
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Master State
    let cart = [];
    let selectedCustomer = null;
    let isSplitPayment = false;
    let splitTenders = [];
    let csrfToken = '{{ csrf_token() }}';
    let hasDiscountPermission = {{ auth()->user()->hasPermission('pos.discount') || auth()->user()->isSuperAdmin() ? 'true' : 'false' }};
    let hasPriceOverridePermission = {{ auth()->user()->hasPermission('pos.price-override') || auth()->user()->isSuperAdmin() ? 'true' : 'false' }};
    let hasManualBatchPermission = {{ auth()->user()->hasPermission('pos.manual-batch') || auth()->user()->isSuperAdmin() ? 'true' : 'false' }};

    // DOM Elements
    const searchInput = document.getElementById('medicineSearchInput');
    const searchDropdown = document.getElementById('searchResultsDropdown');
    const searchResultsList = document.getElementById('searchResultsList');
    const barcodeToggle = document.getElementById('barcodeModeToggle');
    const barcodeAlert = document.getElementById('barcodeAlert');
    const barcodeAlertText = document.getElementById('barcodeAlertText');
    const cartTableBody = document.getElementById('cartTableBody');
    const emptyCartRow = document.getElementById('emptyCartRow');
    const cartCountBadge = document.getElementById('cartCountBadge');
    const totalCartUnitsText = document.getElementById('totalCartUnitsText');

    // Customer Elements
    const customerSearchInput = document.getElementById('customerSearchInput');
    const customerDropdown = document.getElementById('customerResultsDropdown');
    const customerResultsList = document.getElementById('customerResultsList');
    const customerNameDisplay = document.getElementById('customerNameDisplay');
    const customerPhoneDisplay = document.getElementById('customerPhoneDisplay');
    const customerWalkInBadge = document.getElementById('customerWalkInBadge');
    const btnResetCustomer = document.getElementById('btnResetCustomer');
    const customerFinancialInfo = document.getElementById('customerFinancialInfo');
    const customerDueBadge = document.getElementById('customerDueBadge');
    const customerCreditLimitBadge = document.getElementById('customerCreditLimitBadge');
    const customerLoyaltyBadge = document.getElementById('customerLoyaltyBadge');

    // Financial Displays
    const subtotalDisplay = document.getElementById('subtotalDisplay');
    const itemDiscountsDisplay = document.getElementById('itemDiscountsDisplay');
    const taxDisplay = document.getElementById('taxDisplay');
    const grandTotalDisplay = document.getElementById('grandTotalDisplay');
    const dueAmountDisplay = document.getElementById('dueAmountDisplay');
    const changeAmountDisplay = document.getElementById('changeAmountDisplay');
    const discountTypeSelect = document.getElementById('discountTypeSelect');
    const orderDiscountInput = document.getElementById('orderDiscountInput');

    // Payment Elements
    const singlePaymentMode = document.getElementById('singlePaymentMode');
    const splitPaymentMode = document.getElementById('splitPaymentMode');
    const primaryMethodSelect = document.getElementById('primaryPaymentMethodSelect');
    const tenderAmountInput = document.getElementById('tenderAmountInput');
    const primaryRefContainer = document.getElementById('primaryRefContainer');
    const primaryTxnRefInput = document.getElementById('primaryTxnRefInput');
    const btnToggleSplit = document.getElementById('btnToggleSplitPayment');
    const splitContainer = document.getElementById('splitTendersContainer');
    const btnAddSplit = document.getElementById('btnAddSplitRow');
    const btnCompleteCheckout = document.getElementById('btnCompleteCheckout');
    const btnHoldSale = document.getElementById('btnHoldSale');
    const btnClearCart = document.getElementById('btnClearCart');
    const saleNotesInput = document.getElementById('saleNotesInput');

    // ==========================================
    // 1. MEDICINE & BARCODE SEARCH
    // ==========================================
    let searchTimeout = null;

    searchInput.addEventListener('input', function () {
        const val = this.value.trim();
        if (!val) {
            searchDropdown.style.display = 'none';
            return;
        }

        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            fetchMedicines(val, false);
        }, 250);
    });

    // Barcode scanner auto-enter handler
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const val = this.value.trim();
            if (val) {
                // If barcode mode is active or scanned value, trigger barcode scan
                fetchMedicines(val, true);
            }
        } else if (e.key === 'Escape') {
            searchDropdown.style.display = 'none';
        }
    });

    function fetchMedicines(query, isBarcode) {
        const url = isBarcode
            ? `/pos/medicines/search?barcode=${encodeURIComponent(query)}`
            : `/pos/medicines/search?q=${encodeURIComponent(query)}`;

        fetch(url, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json().then(data => ({ status: res.status, body: data })))
        .then(response => {
            if (isBarcode) {
                if (response.status === 200 && response.body.found) {
                    addMedicineToCart(response.body, response.body.default_unit_id);
                    searchInput.value = '';
                    searchDropdown.style.display = 'none';
                    showBarcodeAlert(null);
                } else {
                    const msg = response.body.message || 'Medicine not found for this barcode.';
                    showBarcodeAlert(msg);
                }
            } else {
                renderSearchResults(response.body);
            }
        })
        .catch(err => {
            console.error('Search error:', err);
        });
    }

    function showBarcodeAlert(msg) {
        if (msg) {
            barcodeAlertText.textContent = msg;
            barcodeAlert.style.display = 'flex';
        } else {
            barcodeAlert.style.display = 'none';
        }
    }

    function renderSearchResults(items) {
        searchResultsList.innerHTML = '';
        if (!items || items.length === 0) {
            searchResultsList.innerHTML = '<div class="p-3 text-center text-muted small">No medicines found matching query</div>';
            searchDropdown.style.display = 'block';
            return;
        }

        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'p-2 rounded-2 border-bottom d-flex align-items-center justify-content-between hover-bg cursor-pointer';
            row.style.cursor = 'pointer';

            const isRx = item.is_prescription_required ? '<span class="badge bg-danger-subtle text-danger small">Rx Required</span>' : '';
            const stockColor = item.available_base_stock > 10 ? 'text-success' : (item.available_base_stock > 0 ? 'text-warning' : 'text-danger');

            row.innerHTML = `
                <div>
                    <div class="fw-semibold text-body small d-flex align-items-center gap-1">
                        ${escapeHtml(item.name)} ${item.strength ? '<span class="text-muted">(' + escapeHtml(item.strength) + ')</span>' : ''}
                        ${isRx}
                    </div>
                    <div class="text-muted" style="font-size: 0.75rem;">
                        ${escapeHtml(item.generic_name || '')} &bull; ${escapeHtml(item.manufacturer_name || '')}
                        &bull; SKU: ${escapeHtml(item.sku || '')}
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-bold text-primary">৳${item.units[0] ? item.units[0].selling_price.toFixed(2) : '0.00'}</div>
                    <div class="small ${stockColor}">Avail: ${item.available_base_stock} base units</div>
                </div>
            `;

            row.addEventListener('click', () => {
                addMedicineToCart(item, item.default_unit_id);
                searchInput.value = '';
                searchDropdown.style.display = 'none';
            });

            searchResultsList.appendChild(row);
        });

        searchDropdown.style.display = 'block';
    }

    // ==========================================
    // 2. CART MANAGEMENT & DUPLICATE INCREMENT
    // ==========================================
    function addMedicineToCart(medicine, unitId) {
        unitId = parseInt(unitId);
        const selectedUnit = medicine.units.find(u => u.id === unitId) || medicine.units[0];

        // Requirement 21: Duplicate Cart Item -> increment quantity if same medicine + unit
        const existingIndex = cart.findIndex(c => c.medicine_id === medicine.id && c.unit_id === selectedUnit.id);

        if (existingIndex > -1) {
            cart[existingIndex].quantity += 1;
        } else {
            cart.push({
                medicine_id: medicine.id,
                name: medicine.name,
                strength: medicine.strength,
                sku: medicine.sku,
                generic: medicine.generic_name,
                is_prescription_required: medicine.is_prescription_required,
                is_taxable: medicine.is_taxable,
                tax_rate: medicine.tax_rate,
                available_base_stock: medicine.available_base_stock,
                units: medicine.units,
                batches: medicine.batches || [],
                unit_id: selectedUnit.id,
                conversion_factor: selectedUnit.conversion_factor,
                unit_price: selectedUnit.selling_price,
                standard_unit_price: selectedUnit.selling_price,
                quantity: 1,
                discount_percent: 0,
                discount_amount: 0,
                batch_id: null, // Default auto-FEFO
            });
        }

        renderCart();
        recalculateCart();
    }

    function renderCart() {
        cartTableBody.innerHTML = '';

        if (cart.length === 0) {
            cartTableBody.appendChild(emptyCartRow);
            cartCountBadge.textContent = '0';
            totalCartUnitsText.textContent = '0';
            return;
        }

        let totalUnitsCount = 0;

        cart.forEach((item, index) => {
            totalUnitsCount += item.quantity;
            const tr = document.createElement('tr');

            // Rx badge
            const rxBadge = item.is_prescription_required
                ? '<span class="badge bg-danger-subtle text-danger" style="font-size: 0.65rem;" title="Prescription Required">Rx</span>'
                : '';

            // Unit dropdown options
            let unitOptions = '';
            item.units.forEach(u => {
                unitOptions += `<option value="${u.id}" ${u.id === item.unit_id ? 'selected' : ''}>${escapeHtml(u.name)}</option>`;
            });

            // Batch selection (Auto FEFO or manual if allowed)
            let batchHtml = '';
            if (hasManualBatchPermission && item.batches && item.batches.length > 0) {
                let batchOptions = '<option value="">Auto FEFO (Recommended)</option>';
                item.batches.forEach(b => {
                    const nearExp = b.is_near_expiry ? '⚠️ Near Expiry' : '';
                    batchOptions += `<option value="${b.id}" ${item.batch_id === b.id ? 'selected' : ''}>${b.batch_number} (Exp: ${b.expiry_date}) [Stock: ${b.available_quantity}] ${nearExp}</option>`;
                });
                batchHtml = `
                    <div class="mt-1">
                        <select class="form-select form-select-sm batch-select text-muted py-0 px-1" style="font-size: 0.7rem;" data-index="${index}">
                            ${batchOptions}
                        </select>
                    </div>
                `;
            }

            const lineGross = (item.unit_price * item.quantity);
            const lineDisc = (lineGross * (item.discount_percent / 100));
            const lineTotal = lineGross - lineDisc;

            tr.innerHTML = `
                <td>
                    <div class="fw-semibold text-body small d-flex align-items-center gap-1">
                        ${escapeHtml(item.name)} ${rxBadge}
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        ${escapeHtml(item.strength || '')} &bull; SKU: ${escapeHtml(item.sku || '')}
                    </div>
                    ${batchHtml}
                </td>
                <td>
                    <select class="form-select form-select-sm unit-select py-0" data-index="${index}">
                        ${unitOptions}
                    </select>
                </td>
                <td>
                    <input type="number"
                           class="form-control form-control-sm text-end unit-price-input py-0"
                           data-index="${index}"
                           value="${item.unit_price.toFixed(2)}"
                           min="0"
                           step="any"
                           ${hasPriceOverridePermission ? '' : 'disabled title="Requires pos.price-override permission"'}>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <button class="btn btn-outline-secondary btn-qty-minus px-1 py-0" data-index="${index}" type="button">-</button>
                        <input type="number"
                               class="form-control text-center qty-input px-1 py-0"
                               data-index="${index}"
                               value="${item.quantity}"
                               min="0.01"
                               step="any">
                        <button class="btn btn-outline-secondary btn-qty-plus px-1 py-0" data-index="${index}" type="button">+</button>
                    </div>
                </td>
                <td>
                    <input type="number"
                           class="form-control form-control-sm text-end disc-input py-0"
                           data-index="${index}"
                           value="${item.discount_percent}"
                           min="0"
                           max="100"
                           step="any"
                           ${hasDiscountPermission ? '' : 'disabled title="Requires pos.discount permission"'}>
                </td>
                <td class="text-end fw-bold text-body">
                    ৳${lineTotal.toFixed(2)}
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-link btn-sm text-danger p-0 btn-remove-item" data-index="${index}" title="Remove item">
                        <i class="bi bi-x-circle fs-6"></i>
                    </button>
                </td>
            `;

            cartTableBody.appendChild(tr);
        });

        cartCountBadge.textContent = cart.length;
        totalCartUnitsText.textContent = totalUnitsCount;

        attachCartRowEvents();
    }

    function attachCartRowEvents() {
        // Quantity Plus / Minus
        document.querySelectorAll('.btn-qty-plus').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.dataset.index);
                cart[idx].quantity += 1;
                renderCart();
                recalculateCart();
            });
        });

        document.querySelectorAll('.btn-qty-minus').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.dataset.index);
                if (cart[idx].quantity > 1) {
                    cart[idx].quantity -= 1;
                    renderCart();
                    recalculateCart();
                }
            });
        });

        // Quantity Direct Edit
        document.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('change', function () {
                const idx = parseInt(this.dataset.index);
                const val = parseFloat(this.value);
                if (val > 0) {
                    cart[idx].quantity = val;
                } else {
                    cart[idx].quantity = 1;
                }
                renderCart();
                recalculateCart();
            });
        });

        // Unit Change
        document.querySelectorAll('.unit-select').forEach(select => {
            select.addEventListener('change', function () {
                const idx = parseInt(this.dataset.index);
                const unitId = parseInt(this.value);
                const u = cart[idx].units.find(un => un.id === unitId);
                if (u) {
                    cart[idx].unit_id = u.id;
                    cart[idx].conversion_factor = u.conversion_factor;
                    cart[idx].unit_price = u.selling_price;
                    cart[idx].standard_unit_price = u.selling_price;
                    renderCart();
                    recalculateCart();
                }
            });
        });

        // Price Override
        document.querySelectorAll('.unit-price-input').forEach(input => {
            input.addEventListener('change', function () {
                const idx = parseInt(this.dataset.index);
                const val = parseFloat(this.value);
                if (val >= 0) {
                    cart[idx].unit_price = val;
                    renderCart();
                    recalculateCart();
                }
            });
        });

        // Discount Percent
        document.querySelectorAll('.disc-input').forEach(input => {
            input.addEventListener('change', function () {
                const idx = parseInt(this.dataset.index);
                const val = parseFloat(this.value) || 0;
                cart[idx].discount_percent = Math.min(100, Math.max(0, val));
                renderCart();
                recalculateCart();
            });
        });

        // Batch Select
        document.querySelectorAll('.batch-select').forEach(select => {
            select.addEventListener('change', function () {
                const idx = parseInt(this.dataset.index);
                cart[idx].batch_id = this.value ? parseInt(this.value) : null;
            });
        });

        // Remove Item
        document.querySelectorAll('.btn-remove-item').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.dataset.index);
                cart.splice(idx, 1);
                renderCart();
                recalculateCart();
            });
        });
    }

    btnClearCart.addEventListener('click', function () {
        if (cart.length > 0 && confirm('Are you sure you want to clear all items in the cart?')) {
            cart = [];
            renderCart();
            recalculateCart();
        }
    });

    // ==========================================
    // 3. SERVER-AUTHORITATIVE CALCULATION
    // ==========================================
    function recalculateCart() {
        if (cart.length === 0) {
            subtotalDisplay.textContent = '৳0.00';
            itemDiscountsDisplay.textContent = '-৳0.00';
            taxDisplay.textContent = '+৳0.00';
            grandTotalDisplay.textContent = '৳0.00';
            dueAmountDisplay.textContent = '৳0.00';
            changeAmountDisplay.textContent = '৳0.00';
            return;
        }

        const payload = buildCheckoutPayload();

        fetch('/pos/calculate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            if (res.success && res.calculations) {
                const c = res.calculations;
                subtotalDisplay.textContent = `৳${c.subtotal.toFixed(2)}`;
                itemDiscountsDisplay.textContent = `-৳${c.item_discounts.toFixed(2)}`;
                taxDisplay.textContent = `+৳${c.tax_amount.toFixed(2)}`;
                grandTotalDisplay.textContent = `৳${c.grand_total.toFixed(2)}`;
                dueAmountDisplay.textContent = `৳${c.due_amount.toFixed(2)}`;
                changeAmountDisplay.textContent = `৳${c.change_amount.toFixed(2)}`;

                // Auto-fill tender amount if single payment tender input is blank
                if (!isSplitPayment && (!tenderAmountInput.value || parseFloat(tenderAmountInput.value) <= 0)) {
                    tenderAmountInput.value = c.grand_total.toFixed(2);
                }
            }
        })
        .catch(err => console.error('Calculation error:', err));
    }

    discountTypeSelect.addEventListener('change', recalculateCart);
    orderDiscountInput.addEventListener('input', recalculateCart);
    tenderAmountInput.addEventListener('input', recalculateCart);

    // Quick cash buttons
    document.querySelectorAll('.btn-quick-cash').forEach(btn => {
        btn.addEventListener('click', function () {
            const type = this.dataset.cash;
            if (type === 'exact') {
                const currentTotal = parseFloat(grandTotalDisplay.textContent.replace('৳', '')) || 0;
                tenderAmountInput.value = currentTotal.toFixed(2);
            } else {
                tenderAmountInput.value = parseFloat(type).toFixed(2);
            }
            recalculateCart();
        });
    });

    // Primary payment method change (toggle reference ID)
    primaryMethodSelect.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const type = opt.dataset.type;
        if (type === 'mobile_banking' || type === 'card' || type === 'bank') {
            primaryRefContainer.style.display = 'block';
        } else {
            primaryRefContainer.style.display = 'none';
        }
    });

    // Toggle Split Payment
    btnToggleSplit.addEventListener('click', function (e) {
        e.preventDefault();
        isSplitPayment = !isSplitPayment;
        if (isSplitPayment) {
            singlePaymentMode.style.display = 'none';
            splitPaymentMode.style.display = 'block';
            this.innerHTML = '<i class="bi bi-wallet2 me-1"></i> Single Tender';
            if (splitTenders.length === 0) {
                addSplitRow();
            }
        } else {
            singlePaymentMode.style.display = 'block';
            splitPaymentMode.style.display = 'none';
            this.innerHTML = '<i class="bi bi-diagram-2 me-1"></i> Split Tender';
        }
        recalculateCart();
    });

    btnAddSplit.addEventListener('click', addSplitRow);

    function addSplitRow() {
        const rowId = Date.now();
        const row = document.createElement('div');
        row.className = 'd-flex align-items-center gap-1 split-row';
        row.id = `split_row_${rowId}`;

        let methodOpts = '';
        @foreach($paymentMethods as $pm)
            methodOpts += `<option value="{{ $pm->id }}">{{ $pm->name }}</option>`;
        @endforeach

        row.innerHTML = `
            <select class="form-select form-select-sm split-method" style="width: 45%;">
                ${methodOpts}
            </select>
            <input type="number" class="form-control form-control-sm text-end split-amount" placeholder="0.00" min="0" step="any" style="width: 45%;">
            <button type="button" class="btn btn-outline-danger btn-sm p-1" onclick="document.getElementById('split_row_${rowId}').remove(); window.recalcPOS();">
                <i class="bi bi-trash"></i>
            </button>
        `;

        splitContainer.appendChild(row);

        row.querySelector('.split-amount').addEventListener('input', recalculateCart);
        row.querySelector('.split-method').addEventListener('change', recalculateCart);
    }

    window.recalcPOS = recalculateCart;

    // ==========================================
    // 4. CUSTOMER SEARCH & SELECTION
    // ==========================================
    customerSearchInput.addEventListener('input', function () {
        const val = this.value.trim();
        if (!val) {
            customerDropdown.style.display = 'none';
            return;
        }

        fetch(`/pos/customers/search?q=${encodeURIComponent(val)}`)
            .then(res => res.json())
            .then(customers => {
                customerResultsList.innerHTML = '';
                if (customers.length === 0) {
                    customerResultsList.innerHTML = '<div class="p-2 text-center text-muted small">No customers found</div>';
                } else {
                    customers.forEach(c => {
                        const item = document.createElement('div');
                        item.className = 'p-2 rounded hover-bg cursor-pointer border-bottom';
                        item.style.cursor = 'pointer';
                        item.innerHTML = `
                            <div class="fw-semibold text-body small">${escapeHtml(c.name)}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">${c.phone} &bull; ${c.customer_code} &bull; Due: ৳${c.outstanding_due.toFixed(2)}</div>
                        `;
                        item.addEventListener('click', () => {
                            selectCustomer(c);
                            customerSearchInput.value = '';
                            customerDropdown.style.display = 'none';
                        });
                        customerResultsList.appendChild(item);
                    });
                }
                customerDropdown.style.display = 'block';
            });
    });

    function selectCustomer(c) {
        selectedCustomer = c;
        customerNameDisplay.textContent = c.name;
        customerPhoneDisplay.textContent = `${c.phone} (${c.customer_code})`;
        customerWalkInBadge.style.display = 'none';
        btnResetCustomer.style.display = 'inline-block';

        customerDueBadge.textContent = `৳${c.outstanding_due.toFixed(2)}`;
        customerCreditLimitBadge.textContent = `৳${c.credit_limit.toFixed(2)}`;
        customerLoyaltyBadge.textContent = c.loyalty_points;
        customerFinancialInfo.style.display = 'block';

        recalculateCart();
    }

    btnResetCustomer.addEventListener('click', function () {
        selectedCustomer = null;
        customerNameDisplay.textContent = 'Walk-in Customer';
        customerPhoneDisplay.textContent = 'Cash sales only • Credit blocked';
        customerWalkInBadge.style.display = 'inline-block';
        btnResetCustomer.style.display = 'none';
        customerFinancialInfo.style.display = 'none';
        recalculateCart();
    });

    // Quick Add Customer Form
    document.getElementById('quickCustomerForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const errDiv = document.getElementById('qcErrorAlert');
        errDiv.style.display = 'none';

        const payload = {
            name: document.getElementById('qcName').value,
            phone: document.getElementById('qcPhone').value,
            email: document.getElementById('qcEmail').value,
            credit_limit: document.getElementById('qcCreditLimit').value,
            address: document.getElementById('qcAddress').value,
        };

        fetch('/pos/customers/quick-add', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json().then(data => ({ status: res.status, body: data })))
        .then(res => {
            if (res.status === 200 && res.body.success) {
                selectCustomer(res.body.customer);
                bootstrap.Modal.getInstance(document.getElementById('quickCustomerModal')).hide();
                document.getElementById('quickCustomerForm').reset();
            } else {
                errDiv.textContent = res.body.message || 'Error creating customer';
                errDiv.style.display = 'block';
            }
        })
        .catch(err => {
            errDiv.textContent = 'Network error. Please try again.';
            errDiv.style.display = 'block';
        });
    });

    // ==========================================
    // 5. CHECKOUT COMPLETION & DOUBLE SUBMIT PROTECTION
    // ==========================================
    let isSubmitting = false;

    btnCompleteCheckout.addEventListener('click', function () {
        if (cart.length === 0) {
            alert('Cart is empty. Please add medicines before checkout.');
            return;
        }

        if (isSubmitting) return;

        const payload = buildCheckoutPayload();
        // Client-side double-submit token
        payload.idempotency_key = 'POS-' + Date.now() + '-' + Math.random().toString(36).substring(2, 7);

        isSubmitting = true;
        btnCompleteCheckout.disabled = true;
        btnCompleteCheckout.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing Sale...';

        fetch('/pos/checkout', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json().then(data => ({ status: res.status, body: data })))
        .then(res => {
            isSubmitting = false;
            btnCompleteCheckout.disabled = false;
            btnCompleteCheckout.innerHTML = '<i class="bi bi-check2-circle fs-4 me-1"></i> COMPLETE SALE [F10]';

            if (res.status === 200 && res.body.success) {
                // Sale successful!
                document.getElementById('successInvoiceNo').textContent = res.body.sale.invoice_number;
                document.getElementById('btnThermalPrint').href = res.body.thermal_url;
                document.getElementById('btnA4Print').href = res.body.a4_url;

                const successModal = new bootstrap.Modal(document.getElementById('saleSuccessModal'));
                successModal.show();

                // Clear cart for next transaction
                cart = [];
                renderCart();
                recalculateCart();
                document.getElementById('saleNotesInput').value = '';
            } else {
                let msg = res.body.message || 'Error processing sale checkout.';
                if (res.body.errors) {
                    const firstErr = Object.values(res.body.errors)[0];
                    msg = Array.isArray(firstErr) ? firstErr[0] : firstErr;
                }
                alert('Checkout Error: ' + msg);
            }
        })
        .catch(err => {
            isSubmitting = false;
            btnCompleteCheckout.disabled = false;
            btnCompleteCheckout.innerHTML = '<i class="bi bi-check2-circle fs-4 me-1"></i> COMPLETE SALE [F10]';
            alert('System / network error during checkout.');
        });
    });

    // ==========================================
    // 6. HOLD & RESUME SALE
    // ==========================================
    btnHoldSale.addEventListener('click', function () {
        if (cart.length === 0) {
            alert('Cannot hold an empty cart.');
            return;
        }

        const payload = buildCheckoutPayload();

        fetch('/pos/hold', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                alert(`Cart held successfully. Invoice reference: ${res.invoice_number}`);
                cart = [];
                renderCart();
                recalculateCart();
                updateHeldCount();
            } else {
                alert(res.message || 'Could not hold sale.');
            }
        });
    });

    // Load Held Sales modal
    document.getElementById('btnHeldSales').addEventListener('click', loadHeldSales);

    function loadHeldSales() {
        const tbody = document.getElementById('heldSalesTableBody');
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Loading held sales...</td></tr>';

        fetch('/pos/held-sales')
            .then(res => res.json())
            .then(sales => {
                tbody.innerHTML = '';
                if (sales.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No sales currently on hold</td></tr>';
                    return;
                }

                sales.forEach(s => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td class="fw-bold text-primary">${escapeHtml(s.invoice_number)}</td>
                        <td>${s.held_at}</td>
                        <td>${escapeHtml(s.customer_name)}</td>
                        <td>${s.item_count} items</td>
                        <td class="fw-bold">৳${s.grand_total.toFixed(2)}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-success py-0 btn-resume-sale" data-id="${s.id}">
                                <i class="bi bi-play-fill me-1"></i> Resume
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 btn-cancel-held" data-id="${s.id}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });

                tbody.querySelectorAll('.btn-resume-sale').forEach(b => {
                    b.addEventListener('click', function () {
                        resumeSale(this.dataset.id);
                    });
                });

                tbody.querySelectorAll('.btn-cancel-held').forEach(b => {
                    b.addEventListener('click', function () {
                        cancelHeldSale(this.dataset.id);
                    });
                });
            });
    }

    function resumeSale(id) {
        fetch(`/pos/held-sales/${id}/resume`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            }
        })
        .then(res => res.json())
        .then(res => {
            if (res.success && res.resumed) {
                bootstrap.Modal.getInstance(document.getElementById('heldSalesModal')).hide();
                const r = res.resumed;

                // Load items back into cart
                cart = [];
                r.items.forEach(it => {
                    cart.push({
                        medicine_id: it.medicine_id,
                        name: it.name,
                        sku: it.sku,
                        unit_id: it.unit_id,
                        units: [{ id: it.unit_id, name: it.unit_name, selling_price: it.unit_price, conversion_factor: 1.0 }],
                        unit_price: it.unit_price,
                        standard_unit_price: it.unit_price,
                        quantity: it.quantity,
                        discount_percent: it.discount_percent,
                        discount_amount: it.discount_amount,
                        batch_id: null,
                    });
                });

                if (r.customer) {
                    selectCustomer(r.customer);
                }

                renderCart();
                recalculateCart();
                updateHeldCount();
            } else {
                alert(res.message || 'Cannot resume this sale.');
            }
        });
    }

    function cancelHeldSale(id) {
        if (!confirm('Are you sure you want to cancel this held sale?')) return;

        fetch(`/pos/held-sales/${id}/cancel`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            }
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                loadHeldSales();
                updateHeldCount();
            } else {
                alert(res.message || 'Could not cancel held sale.');
            }
        });
    }

    function updateHeldCount() {
        fetch('/pos/held-sales')
            .then(res => res.json())
            .then(s => {
                document.getElementById('heldSalesBadge').textContent = s.length;
            });
    }

    // ==========================================
    // 7. PAYLOAD BUILDER
    // ==========================================
    function buildCheckoutPayload() {
        const itemsPayload = cart.map(c => ({
            medicine_id: c.medicine_id,
            unit_id: c.unit_id,
            quantity: c.quantity,
            unit_price: c.unit_price,
            discount_percent: c.discount_percent,
            discount_amount: c.discount_amount,
            batch_id: c.batch_id,
        }));

        let paymentsPayload = [];

        if (isSplitPayment) {
            document.querySelectorAll('.split-row').forEach(row => {
                const methodId = parseInt(row.querySelector('.split-method').value);
                const amt = parseFloat(row.querySelector('.split-amount').value) || 0;
                if (amt > 0) {
                    paymentsPayload.push({
                        payment_method_id: methodId,
                        amount: amt,
                    });
                }
            });
        } else {
            const pMethodId = parseInt(primaryMethodSelect.value);
            const tenderAmt = parseFloat(tenderAmountInput.value) || 0;
            if (tenderAmt > 0) {
                paymentsPayload.push({
                    payment_method_id: pMethodId,
                    amount: tenderAmt,
                    transaction_reference: primaryTxnRefInput.value.trim() || null,
                });
            }
        }

        return {
            customer_id: selectedCustomer ? selectedCustomer.id : null,
            discount_type: discountTypeSelect.value,
            discount_amount: parseFloat(orderDiscountInput.value) || 0,
            notes: saleNotesInput.value.trim() || null,
            items: itemsPayload,
            payments: paymentsPayload,
        };
    }

    // ==========================================
    // 8. KEYBOARD SHORTCUTS LISTENER
    // ==========================================
    document.addEventListener('keydown', function (e) {
        // F1: Shortcuts modal
        if (e.key === 'F1') {
            e.preventDefault();
            const modal = new bootstrap.Modal(document.getElementById('shortcutsModal'));
            modal.show();
        }
        // F2: Focus Medicine Search
        else if (e.key === 'F2') {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
        }
        // F3: Focus Customer Search
        else if (e.key === 'F3') {
            e.preventDefault();
            customerSearchInput.focus();
            customerSearchInput.select();
        }
        // F4: Focus Payment Tender
        else if (e.key === 'F4') {
            e.preventDefault();
            tenderAmountInput.focus();
            tenderAmountInput.select();
        }
        // F8: Hold Sale
        else if (e.key === 'F8') {
            e.preventDefault();
            btnHoldSale.click();
        }
        // F9: Open Held Sales Drawer
        else if (e.key === 'F9') {
            e.preventDefault();
            document.getElementById('btnHeldSales').click();
        }
        // F10: Complete Sale
        else if (e.key === 'F10') {
            e.preventDefault();
            btnCompleteCheckout.click();
        }
    });

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
});
</script>
@endpush
