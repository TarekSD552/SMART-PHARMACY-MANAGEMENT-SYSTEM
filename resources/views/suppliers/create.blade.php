@extends('layouts.app')

@section('title', 'Add New Supplier')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('suppliers.index') }}" class="text-decoration-none">Suppliers</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Add Supplier</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Register New Supplier</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Supply Partner</span>
            </div>
            <p class="text-muted small mb-0">Record vendor company details, billing addresses, contact representatives, and financial credit limits.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('suppliers.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Cancel &amp; Back to Directory</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('suppliers.store') }}">
        @csrf

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- SECTION: BASIC PROFILE (TEAL THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-teal);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-info-subtle text-info p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-buildings fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Company &amp; Contact Details</h5>
                            <span class="text-muted small">Official business identification and direct communication channels</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Company / Vendor Name <span class="text-danger">*</span></label>
                            <input type="text" name="company_name" class="form-control @error('company_name') is-invalid @enderror" placeholder="e.g., McKesson Pharma Supply, Cardinal Health Ltd" value="{{ old('company_name') }}" required>
                            @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Supplier Code</label>
                            <input type="text" name="supplier_code" class="form-control font-monospace @error('supplier_code') is-invalid @enderror" placeholder="Auto-generated if blank" value="{{ old('supplier_code', $suggestedCode) }}">
                            @error('supplier_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Contact Representative</label>
                            <input type="text" name="contact_person" class="form-control @error('contact_person') is-invalid @enderror" placeholder="Primary sales or operations contact" value="{{ old('contact_person') }}">
                            @error('contact_person')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Contact Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="+1 (555) 000-0000" value="{{ old('phone') }}" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Official Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="orders@supplier-domain.com" value="{{ old('email') }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tax Registration Number (TIN / VAT)</label>
                            <input type="text" name="tax_number" class="form-control @error('tax_number') is-invalid @enderror" placeholder="e.g., TAX-US-9918231" value="{{ old('tax_number') }}">
                            @error('tax_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Office / Warehouse Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Corporate billing address or warehouse shipping point...">{{ old('address') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- SECTION: FINANCIAL & CREDIT (PURPLE THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-purple);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-purple-subtle text-purple p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-bank fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Financial Ledger &amp; Credit Limits</h5>
                            <span class="text-muted small">Opening trade balances, maximum permitted accounts payable, and banking coordinates</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Opening Balance ($)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" name="opening_balance" class="form-control @error('opening_balance') is-invalid @enderror" placeholder="0.00" value="{{ old('opening_balance', '0.00') }}">
                            </div>
                            <div class="form-text small">Positive if payable owed to supplier at setup.</div>
                            @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Approved Credit Limit ($)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="credit_limit" class="form-control @error('credit_limit') is-invalid @enderror" placeholder="Leave blank for unlimited" value="{{ old('credit_limit') }}">
                            </div>
                            @error('credit_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Banking Coordinates / Wire Instructions</label>
                            <textarea name="bank_account_details" class="form-control" rows="2" placeholder="Bank name, routing number, account number, wire instructions...">{{ old('bank_account_details') }}</textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Supplier Notes &amp; Terms</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Delivery lead times, payment terms (e.g. Net 30), contract conditions...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: STATUS & SUBMIT -->
            <div class="col-lg-4">
                <div class="card-variant-d p-4 sticky-top" style="top: 90px;">
                    <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-check text-primary me-2"></i>Account Status</h5>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Supplier Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active Partner</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive / Suspended</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-pharmacy-primary py-2 fw-semibold">
                            <i class="bi bi-save me-2"></i>Save Supplier
                        </button>
                        <a href="{{ route('suppliers.index') }}" class="btn btn-pharmacy-secondary py-2">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
