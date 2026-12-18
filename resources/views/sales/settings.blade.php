@extends('layouts.app')

@section('title', 'Invoice & Receipt Settings')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('sales.index') }}" class="text-decoration-none">Sales &amp; Invoices</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Invoice Settings</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Invoice &amp; Receipt Configuration</h1>
                <span class="badge bg-indigo-subtle text-indigo border border-indigo-subtle rounded-pill px-3 py-1">Print Layouts</span>
            </div>
            <p class="text-muted small mb-0">Configure thermal receipt and A4 invoice formats, QR verification tokens, batch metadata visibility, and terms.</p>
        </div>
        <div>
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Sales Ledger
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card-variant-d p-4">
                <form action="{{ route('invoices.settings.update') }}" method="POST">
                    @csrf
                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                        <h5 class="fw-bold mb-0 text-body"><i class="bi bi-printer me-2 text-indigo"></i>Thermal Receipt &amp; A4 Template Settings</h5>
                        <span class="badge bg-primary-subtle text-primary">Print Engine</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Default Thermal Paper Size</label>
                            <select name="paper_size" class="form-select">
                                <option value="80mm" {{ ($settings['paper_size'] ?? '80mm') === '80mm' ? 'selected' : '' }}>80mm Standard POS Thermal Roll</option>
                                <option value="58mm" {{ ($settings['paper_size'] ?? '') === '58mm' ? 'selected' : '' }}>58mm Compact POS Receipt</option>
                                <option value="a4" {{ ($settings['paper_size'] ?? '') === 'a4' ? 'selected' : '' }}>A4 Sheet Full Page Document</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Sales Invoice Prefix</label>
                            <input type="text" name="invoice_prefix" class="form-control font-monospace" value="{{ $settings['invoice_prefix'] ?? 'INV' }}" required>
                            <div class="form-text small">Applies to all subsequent transactions. Past invoices are preserved.</div>
                        </div>

                        <div class="col-12">
                            <hr class="my-2">
                            <h6 class="fw-bold text-muted small text-uppercase mb-3">Receipt Header &amp; Metadata Elements</h6>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="show_logo" value="1" id="showLogo" {{ ($settings['show_logo'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="showLogo">Display Dispensary Logo / Header</label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="show_pharmacy_info" value="1" id="showPharma" {{ ($settings['show_pharmacy_info'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="showPharma">Display Pharmacy Address &amp; Drug Lic.</label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="show_customer_info" value="1" id="showCust" {{ ($settings['show_customer_info'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="showCust">Display Patient / Customer Information</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="show_batch_expiry" value="1" id="showBatch" {{ ($settings['show_batch_expiry'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="showBatch">Display Medicine Batch No. &amp; Expiry Date</label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="show_qr_verification" value="1" id="showQr" {{ ($settings['show_qr_verification'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="showQr">Display Public Verification QR Code</label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="show_tax_breakdown" value="1" id="showTax" {{ ($settings['show_tax_breakdown'] ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="showTax">Display Subtotal &amp; Tax/VAT Breakdown</label>
                            </div>
                        </div>

                        <div class="col-12">
                            <hr class="my-2">
                            <h6 class="fw-bold text-muted small text-uppercase mb-2">Receipt Footer &amp; Terms</h6>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Closing Greetings / Footer Text</label>
                            <input type="text" name="footer_message" class="form-control" value="{{ $settings['footer_message'] ?? 'Thank you for choosing Smart Pharmacy! Wishing you speedy recovery.' }}">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Terms &amp; Return Conditions</label>
                            <textarea name="terms_and_conditions" class="form-control" rows="2">{{ $settings['terms_and_conditions'] ?? '1. Return accepted within 14 days with original receipt. 2. Refrigerated & opened strips are non-returnable.' }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">
                            <i class="bi bi-save me-1"></i> Save Invoice Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
