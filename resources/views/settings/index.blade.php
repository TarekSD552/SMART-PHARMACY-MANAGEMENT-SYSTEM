@extends('layouts.app')

@section('title', 'System Settings Hub')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Settings</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">System Settings &amp; Configuration</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">Master Control</span>
            </div>
            <p class="text-muted small mb-0">Fine-tune global parameters, business identity, localization, transaction prefixes, and diagnostic tools.</p>
        </div>
    </div>

    <!-- TABBED SETTINGS ARCHITECTURE -->
    <div class="row g-4">
        <!-- SIDEBAR TABS NAV -->
        <div class="col-lg-3">
            <div class="card-variant-d p-3">
                <div class="nav flex-column nav-pills" id="settings-tab" role="tablist" aria-orientation="vertical">
                    <button class="nav-link text-start active fw-semibold py-2" id="tab-general" data-bs-toggle="pill" data-bs-target="#content-general" type="button" role="tab">
                        <i class="bi bi-sliders me-2 text-primary"></i> 1. General &amp; Identity
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-pharmacy" data-bs-toggle="pill" data-bs-target="#content-pharmacy" type="button" role="tab">
                        <i class="bi bi-hospital me-2 text-info"></i> 2. Pharmacy Info &amp; Lic
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-localization" data-bs-toggle="pill" data-bs-target="#content-localization" type="button" role="tab">
                        <i class="bi bi-globe me-2 text-cyan"></i> 3. Localization &amp; Currency
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-pos" data-bs-toggle="pill" data-bs-target="#content-pos" type="button" role="tab">
                        <i class="bi bi-display me-2 text-indigo"></i> 4. POS Terminal
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-sales" data-bs-toggle="pill" data-bs-target="#content-sales" type="button" role="tab">
                        <i class="bi bi-receipt me-2 text-primary"></i> 5. Sales &amp; Invoices
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-purchase" data-bs-toggle="pill" data-bs-target="#content-purchase" type="button" role="tab">
                        <i class="bi bi-cart-check me-2 text-success"></i> 6. Purchases &amp; Inbound
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-inventory" data-bs-toggle="pill" data-bs-target="#content-inventory" type="button" role="tab">
                        <i class="bi bi-boxes me-2 text-warning"></i> 7. Inventory &amp; Expiry
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-financial" data-bs-toggle="pill" data-bs-target="#content-financial" type="button" role="tab">
                        <i class="bi bi-cash-stack me-2 text-success"></i> 8. Financials &amp; Thresholds
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-notifications" data-bs-toggle="pill" data-bs-target="#content-notifications" type="button" role="tab">
                        <i class="bi bi-bell me-2 text-amber"></i> 9. Notifications Integration
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-loyalty" data-bs-toggle="pill" data-bs-target="#content-loyalty" type="button" role="tab">
                        <i class="bi bi-tag me-2 text-purple"></i> 10. Loyalty Rewards
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-backup" data-bs-toggle="pill" data-bs-target="#content-backup" type="button" role="tab">
                        <i class="bi bi-database-check me-2 text-teal"></i> 11. Backup &amp; Storage
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-security" data-bs-toggle="pill" data-bs-target="#content-security" type="button" role="tab">
                        <i class="bi bi-shield-lock me-2 text-danger"></i> 12. Security &amp; Access
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-numbering" data-bs-toggle="pill" data-bs-target="#content-numbering" type="button" role="tab">
                        <i class="bi bi-123 me-2 text-secondary"></i> 13. Numbering &amp; Prefixes
                    </button>
                    <button class="nav-link text-start fw-semibold py-2" id="tab-health" data-bs-toggle="pill" data-bs-target="#content-health" type="button" role="tab">
                        <i class="bi bi-heart-pulse me-2 text-danger"></i> 14. System Health &amp; Diagnostics
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB CONTENTS -->
        <div class="col-lg-9">
            <div class="tab-content" id="settings-tabContent">
                <!-- 1. GENERAL SETTINGS -->
                <div class="tab-pane fade show active" id="content-general" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-sliders me-2 text-primary"></i>General Application Identity</h5>
                        <form action="{{ route('settings.update', 'general') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Application Brand Name</label>
                                    <input type="text" name="app_name" class="form-control" value="{{ $allSettings['app_name'] ?? 'Smart Pharmacy ERP' }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Marketing Tagline</label>
                                    <input type="text" name="app_tagline" class="form-control" value="{{ $allSettings['app_tagline'] ?? 'Next-Gen Intelligent Dispensary' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Contact Email</label>
                                    <input type="email" name="contact_email" class="form-control" value="{{ $allSettings['contact_email'] ?? 'support@smartpharmacy.local' }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Helpline Telephone</label>
                                    <input type="text" name="contact_phone" class="form-control" value="{{ $allSettings['contact_phone'] ?? '+880 1700-000000' }}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Physical Dispensary Address</label>
                                    <textarea name="contact_address" class="form-control" rows="2">{{ $allSettings['contact_address'] ?? 'Dhanmondi, Dhaka, Bangladesh' }}</textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save General Settings</button>
                        </form>
                    </div>
                </div>

                <!-- 2. PHARMACY INFO & LICENSE -->
                <div class="tab-pane fade" id="content-pharmacy" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-hospital me-2 text-info"></i>Pharmacy Registration &amp; Licensing</h5>
                        <form action="{{ route('settings.update', 'pharmacy') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Registered Pharmacy Name</label>
                                    <input type="text" name="pharmacy_name" class="form-control" value="{{ $allSettings['pharmacy_name'] ?? 'Smart Central Pharmacy' }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Drug Regulatory License No.</label>
                                    <input type="text" name="drug_license_no" class="form-control" value="{{ $allSettings['drug_license_no'] ?? 'DGDA-DH-2026-9988' }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">BIN / Tax Identification Number</label>
                                    <input type="text" name="tax_number" class="form-control" value="{{ $allSettings['tax_number'] ?? 'BIN-123456789-001' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Supervising Pharmacist</label>
                                    <input type="text" name="supervising_pharmacist" class="form-control" value="{{ $allSettings['supervising_pharmacist'] ?? 'Dr. M. Rahman, B.Pharm' }}">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-info text-white mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Pharmacy License</button>
                        </form>
                    </div>
                </div>

                <!-- 3. LOCALIZATION & CURRENCY -->
                <div class="tab-pane fade" id="content-localization" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-globe me-2 text-cyan"></i>Regional Localization &amp; Formats</h5>
                        <form action="{{ route('settings.update', 'localization') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Currency Code</label>
                                    <input type="text" name="currency_code" class="form-control" value="{{ $allSettings['currency_code'] ?? 'BDT' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Currency Symbol</label>
                                    <input type="text" name="currency_symbol" class="form-control" value="{{ $allSettings['currency_symbol'] ?? '৳' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Symbol Placement</label>
                                    <select name="currency_position" class="form-select">
                                        <option value="before" {{ ($allSettings['currency_position'] ?? 'before') === 'before' ? 'selected' : '' }}>Before Amount (৳100)</option>
                                        <option value="after" {{ ($allSettings['currency_position'] ?? '') === 'after' ? 'selected' : '' }}>After Amount (100৳)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Decimal Precision</label>
                                    <input type="number" name="decimal_places" class="form-control" min="0" max="4" value="{{ $allSettings['decimal_places'] ?? 2 }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">System Timezone</label>
                                    <select name="timezone" class="form-select">
                                        <option value="Asia/Dhaka" {{ ($allSettings['timezone'] ?? 'Asia/Dhaka') === 'Asia/Dhaka' ? 'selected' : '' }}>Asia/Dhaka (GMT+6)</option>
                                        <option value="UTC" {{ ($allSettings['timezone'] ?? '') === 'UTC' ? 'selected' : '' }}>UTC</option>
                                        <option value="America/New_York" {{ ($allSettings['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' }}>America/New_York</option>
                                        <option value="Europe/London" {{ ($allSettings['timezone'] ?? '') === 'Europe/London' ? 'selected' : '' }}>Europe/London</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Date Display Format</label>
                                    <select name="date_format" class="form-select">
                                        <option value="d/m/Y" {{ ($allSettings['date_format'] ?? 'd/m/Y') === 'd/m/Y' ? 'selected' : '' }}>DD/MM/YYYY (25/09/2026)</option>
                                        <option value="Y-m-d" {{ ($allSettings['date_format'] ?? '') === 'Y-m-d' ? 'selected' : '' }}>YYYY-MM-DD (2026-09-25)</option>
                                        <option value="m/d/Y" {{ ($allSettings['date_format'] ?? '') === 'm/d/Y' ? 'selected' : '' }}>MM/DD/YYYY (09/25/2026)</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Localization</button>
                        </form>
                    </div>
                </div>

                <!-- 4. POS TERMINAL SETTINGS -->
                <div class="tab-pane fade" id="content-pos" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-display me-2 text-indigo"></i>Point of Sale Terminal Rules</h5>
                        <form action="{{ route('settings.update', 'pos') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="allow_due_sales" value="1" id="allowDueSales" {{ ($allSettings['allow_due_sales'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="allowDueSales">Allow Partial / Credit Due Sales</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="allow_cashier_discount" value="1" id="allowDiscount" {{ ($allSettings['allow_cashier_discount'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="allowDiscount">Allow Cashier On-the-Fly Discounts</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="auto_print_receipt" value="1" id="autoPrintReceipt" {{ ($allSettings['auto_print_receipt'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="autoPrintReceipt">Auto-Trigger Print Dialog on Checkout</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Maximum Cashier Discount Allowed (%)</label>
                                    <input type="number" name="max_cashier_discount_percent" class="form-control" min="0" max="100" value="{{ $allSettings['max_cashier_discount_percent'] ?? 10 }}" required>
                                    <div class="form-text small">Discounts exceeding this threshold require Super Admin approval.</div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save POS Settings</button>
                        </form>
                    </div>
                </div>

                <!-- 5. SALES & INVOICE SETTINGS -->
                <div class="tab-pane fade" id="content-sales" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-receipt me-2 text-primary"></i>Sales Invoices &amp; Print Templates</h5>
                        <form action="{{ route('settings.update', 'sales') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Sales Invoice Prefix</label>
                                    <input type="text" name="invoice_prefix" class="form-control" value="{{ $allSettings['invoice_prefix'] ?? 'INV' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Customer Return Window (Days)</label>
                                    <input type="number" name="sales_return_window_days" class="form-control" min="1" max="90" value="{{ $allSettings['sales_return_window_days'] ?? 14 }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Default VAT / Tax (%)</label>
                                    <input type="number" step="0.01" name="default_tax_percent" class="form-control" min="0" max="50" value="{{ $allSettings['default_tax_percent'] ?? 0 }}" required>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="invoice_show_qr" value="1" id="invQr" {{ ($allSettings['invoice_show_qr'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="invQr">Display Public Verification QR Code on Invoices</label>
                                    </div>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="invoice_show_batch" value="1" id="invBatch" {{ ($allSettings['invoice_show_batch'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="invBatch">Show Batch Numbers &amp; Expiry on Receipts</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Receipt Footer Message</label>
                                    <input type="text" name="invoice_footer_text" class="form-control" value="{{ $allSettings['invoice_footer_text'] ?? 'Thank you for choosing Smart Pharmacy! Get well soon.' }}">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Sales Settings</button>
                        </form>
                    </div>
                </div>

                <!-- 6. PURCHASE & RECEIVING -->
                <div class="tab-pane fade" id="content-purchase" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-cart-check me-2 text-success"></i>Purchases &amp; Receiving Behavior</h5>
                        <form action="{{ route('settings.update', 'purchase') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Purchase Order Prefix</label>
                                    <input type="text" name="purchase_prefix" class="form-control" value="{{ $allSettings['purchase_prefix'] ?? 'PO' }}" required>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" name="require_purchase_approval" value="1" id="reqPoApp" {{ ($allSettings['require_purchase_approval'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="reqPoApp">Enforce Approval Workflow for High Value POs</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Purchase Settings</button>
                        </form>
                    </div>
                </div>

                <!-- 7. INVENTORY & EXPIRY -->
                <div class="tab-pane fade" id="content-inventory" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-boxes me-2 text-warning"></i>Inventory Control &amp; Expiration Guard</h5>
                        <form action="{{ route('settings.update', 'inventory') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Default Low Stock Reorder Threshold</label>
                                    <input type="number" name="low_stock_threshold" class="form-control" min="1" max="1000" value="{{ $allSettings['low_stock_threshold'] ?? 10 }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Near Expiry Warning Horizon (Days)</label>
                                    <input type="number" name="near_expiry_days" class="form-control" min="7" max="365" value="{{ $allSettings['near_expiry_days'] ?? 60 }}" required>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" name="enforce_fefo" value="1" id="enforceFefo" {{ ($allSettings['enforce_fefo'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="enforceFefo">Enforce FEFO (Earliest Expiring First)</label>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-warning mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Inventory Settings</button>
                        </form>
                    </div>
                </div>

                <!-- 8. FINANCIAL & APPROVAL THRESHOLDS -->
                <div class="tab-pane fade" id="content-financial" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-cash-stack me-2 text-success"></i>Financial Governance &amp; Thresholds</h5>
                        <form action="{{ route('settings.update', 'financial') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Expense Approval Threshold Amount</label>
                                    <input type="number" step="0.01" name="expense_approval_threshold" class="form-control" value="{{ $allSettings['expense_approval_threshold'] ?? 5000 }}" required>
                                    <div class="form-text small">Expenses above this require management approval.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Fund Transfer Approval Threshold</label>
                                    <input type="number" step="0.01" name="transfer_approval_threshold" class="form-control" value="{{ $allSettings['transfer_approval_threshold'] ?? 10000 }}" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Financial Rules</button>
                        </form>
                    </div>
                </div>

                <!-- 9. NOTIFICATIONS INTEGRATION -->
                <div class="tab-pane fade" id="content-notifications" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-bell me-2 text-amber"></i>Notification Triggers Integration</h5>
                        <form action="{{ route('settings.update', 'notifications') }}" method="POST">
                            @csrf
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="alert_low_stock" value="1" id="alertLowStock" {{ ($allSettings['alert_low_stock'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="alertLowStock">Dispatch in-app notifications on Low Stock detection</label>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="alert_expiry" value="1" id="alertExpiry" {{ ($allSettings['alert_expiry'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="alertExpiry">Dispatch in-app notifications on Near Expiry milestones</label>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="alert_security_events" value="1" id="alertSecurity" {{ ($allSettings['alert_security_events'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="alertSecurity">Alert Super Admins upon suspicious security events</label>
                            </div>
                            <button type="submit" class="btn btn-primary mt-2 fw-semibold"><i class="bi bi-save me-1"></i> Save Notification Triggers</button>
                        </form>
                    </div>
                </div>

                <!-- 10. LOYALTY REWARDS -->
                <div class="tab-pane fade" id="content-loyalty" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-tag me-2 text-purple"></i>Customer Loyalty Points Program</h5>
                        <form action="{{ route('settings.update', 'loyalty') }}" method="POST">
                            @csrf
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="loyalty_enabled" value="1" id="loyaltyToggle" {{ ($allSettings['loyalty_enabled'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="loyaltyToggle">Enable Loyalty Points Accumulation</label>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Points Earning Rate (Points per ৳100 spent)</label>
                                    <input type="number" step="0.1" name="loyalty_points_per_100" class="form-control" value="{{ $allSettings['loyalty_points_per_100'] ?? 1 }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Redemption Value (৳ discount per Point)</label>
                                    <input type="number" step="0.1" name="loyalty_redemption_rate" class="form-control" value="{{ $allSettings['loyalty_redemption_rate'] ?? 1 }}" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Loyalty Program</button>
                        </form>
                    </div>
                </div>

                <!-- 11. BACKUP SETTINGS -->
                <div class="tab-pane fade" id="content-backup" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-database-check me-2 text-teal"></i>Automated Backup Policies</h5>
                        <form action="{{ route('settings.update', 'backup') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="auto_backup_enabled" value="1" id="autoBackupSetting" {{ ($allSettings['auto_backup_enabled'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="autoBackupSetting">Enable Daily Scheduled Backup</label>
                                    </div>
                                    <label class="form-label small fw-semibold">Retention History Count</label>
                                    <input type="number" name="backup_retention_days" class="form-control" min="3" max="90" value="{{ $allSettings['backup_retention_days'] ?? 14 }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Snapshot Strategy</label>
                                    <select name="backup_type" class="form-select">
                                        <option value="database" selected>Database SQL Only</option>
                                        <option value="full">Database + Storage Media</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-teal text-white mt-4 fw-semibold" style="background-color: #0d9488;"><i class="bi bi-save me-1"></i> Save Backup Policy</button>
                        </form>
                    </div>
                </div>

                <!-- 12. SECURITY & ACCESS -->
                <div class="tab-pane fade" id="content-security" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-lock me-2 text-danger"></i>Security Defense Parameters</h5>
                        <form action="{{ route('settings.update', 'security') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Max Login Attempts</label>
                                    <input type="number" name="max_login_attempts" class="form-control" min="3" max="20" value="{{ $allSettings['max_login_attempts'] ?? 5 }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Throttle Window (Minutes)</label>
                                    <input type="number" name="login_decay_minutes" class="form-control" min="1" max="60" value="{{ $allSettings['login_decay_minutes'] ?? 1 }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Minimum Password Length</label>
                                    <input type="number" name="password_min_length" class="form-control" min="8" max="32" value="{{ $allSettings['password_min_length'] ?? 8 }}" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-danger mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Security Hardening</button>
                        </form>
                    </div>
                </div>

                <!-- 13. NUMBERING & PREFIXES -->
                <div class="tab-pane fade" id="content-numbering" role="tabpanel">
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-3 text-body"><i class="bi bi-123 me-2 text-secondary"></i>Record Numbering &amp; Serial Prefixes</h5>
                        <p class="text-muted small mb-3">Notice: Changing serial prefixes applies strictly to future records. Historical invoices and receipts remain immutable.</p>
                        <form action="{{ route('settings.update', 'numbering') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Sales Invoice Prefix</label>
                                    <input type="text" name="invoice_prefix" class="form-control font-monospace" value="{{ $allSettings['invoice_prefix'] ?? 'INV' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Purchase Order Prefix</label>
                                    <input type="text" name="purchase_prefix" class="form-control font-monospace" value="{{ $allSettings['purchase_prefix'] ?? 'PO' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Sales Return Prefix</label>
                                    <input type="text" name="return_prefix" class="form-control font-monospace" value="{{ $allSettings['return_prefix'] ?? 'RET' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Expense Voucher Prefix</label>
                                    <input type="text" name="expense_prefix" class="form-control font-monospace" value="{{ $allSettings['expense_prefix'] ?? 'EXP' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Customer Serial Prefix</label>
                                    <input type="text" name="customer_prefix" class="form-control font-monospace" value="{{ $allSettings['customer_prefix'] ?? 'CUST' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Supplier Serial Prefix</label>
                                    <input type="text" name="supplier_prefix" class="form-control font-monospace" value="{{ $allSettings['supplier_prefix'] ?? 'SUP' }}" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-secondary mt-4 fw-semibold"><i class="bi bi-save me-1"></i> Save Prefixes</button>
                        </form>
                    </div>
                </div>

                <!-- 14. SYSTEM HEALTH & DIAGNOSTICS -->
                <div class="tab-pane fade" id="content-health" role="tabpanel">
                    <div class="card-variant-d p-4 mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                            <h5 class="fw-bold mb-0 text-body"><i class="bi bi-heart-pulse me-2 text-danger"></i>Runtime Environment Diagnostics</h5>
                            <span class="badge bg-success-subtle text-success">Secrets Redacted</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="p-3 bg-body-tertiary rounded-3 border">
                                    <div class="text-muted small fw-semibold">PHP Engine</div>
                                    <div class="h5 fw-bold mb-0 text-body font-monospace">{{ $diagnostics['php_version'] }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-body-tertiary rounded-3 border">
                                    <div class="text-muted small fw-semibold">Laravel Framework</div>
                                    <div class="h5 fw-bold mb-0 text-body font-monospace">{{ $diagnostics['laravel_version'] }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-body-tertiary rounded-3 border">
                                    <div class="text-muted small fw-semibold">Database Engine</div>
                                    <div class="h5 fw-bold mb-0 text-body font-monospace">{{ $diagnostics['database_version'] }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-body-tertiary rounded-3 border">
                                    <div class="text-muted small fw-semibold">Storage Health</div>
                                    <div class="h6 fw-bold mb-0 {{ (!empty($diagnostics['storage_writable']) && !str_contains((string)$diagnostics['storage_writable'], 'Error')) ? 'text-success' : 'text-danger' }}">
                                        {{ $diagnostics['storage_writable'] ?? 'Writable' }}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-body-tertiary rounded-3 border">
                                    <div class="text-muted small fw-semibold">Cache &amp; Driver</div>
                                    <div class="h6 fw-bold mb-0 text-body font-monospace">{{ $diagnostics['cache_driver'] ?? config('cache.default', 'file') }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-body-tertiary rounded-3 border">
                                    <div class="text-muted small fw-semibold">Environment Mode</div>
                                    <div class="h6 fw-bold mb-0 font-monospace text-primary">{{ $diagnostics['app_env'] ?? $diagnostics['environment'] ?? config('app.env', 'production') }} (Debug: {{ (!empty($diagnostics['app_debug']) || config('app.debug')) ? 'ON' : 'OFF' }})</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- MAINTENANCE SAFE FLUSH UTILITIES -->
                    <div class="card-variant-d p-4">
                        <h5 class="fw-bold mb-2 text-body"><i class="bi bi-tools me-2 text-warning"></i>Maintenance Utilities</h5>
                        <p class="text-muted small mb-3">Safely flush application caches without touching any database records or ledger balances.</p>

                        <div class="d-flex flex-wrap gap-2">
                            <form action="{{ route('settings.clear-cache') }}" method="POST">
                                @csrf
                                <input type="hidden" name="type" value="application">
                                <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">
                                    <i class="bi bi-stars me-1"></i> Clear Application Cache
                                </button>
                            </form>
                            <form action="{{ route('settings.clear-cache') }}" method="POST">
                                @csrf
                                <input type="hidden" name="type" value="config">
                                <button type="submit" class="btn btn-outline-secondary btn-sm fw-semibold">
                                    <i class="bi bi-gear-wide-connected me-1"></i> Clear Config Cache
                                </button>
                            </form>
                            <form action="{{ route('settings.clear-cache') }}" method="POST">
                                @csrf
                                <input type="hidden" name="type" value="views">
                                <button type="submit" class="btn btn-outline-secondary btn-sm fw-semibold">
                                    <i class="bi bi-window-stack me-1"></i> Clear Compiled Blade Views
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
