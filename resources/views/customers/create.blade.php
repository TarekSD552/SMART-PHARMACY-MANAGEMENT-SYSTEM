@extends('layouts.app')

@section('title', 'Add New Customer')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none">Customers</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Add Customer</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Register Patient / Customer</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Client Registration</span>
            </div>
            <p class="text-muted small mb-0">Record demographic details, contact telephone, birth date, blood group, loyalty membership, and credit limit.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('customers.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Cancel &amp; Back to List</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('customers.store') }}">
        @csrf

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- SECTION: PERSONAL DEMOGRAPHICS (VIOLET THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-violet);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-purple-subtle text-purple p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-person-badge fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Demographic &amp; Contact Information</h5>
                            <span class="text-muted small">Personal patient record, mobile phone, and contact address</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Patient / Customer Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" placeholder="e.g., Jonathan Davis, Sarah Miller" value="{{ old('name') }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Customer ID Code</label>
                            <input type="text" name="customer_code" class="form-control font-monospace @error('customer_code') is-invalid @enderror" placeholder="Auto-generated if blank" value="{{ old('customer_code', $suggestedCode) }}">
                            @error('customer_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mobile / Telephone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="+1 (555) 000-0000" value="{{ old('phone') }}" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="client@personal-email.com" value="{{ old('email') }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control @error('date_of_birth') is-invalid @enderror" value="{{ old('date_of_birth') }}">
                            @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Gender</label>
                            <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                                <option value="">Select Gender...</option>
                                <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Blood Group</label>
                            <select name="blood_group" class="form-select @error('blood_group') is-invalid @enderror">
                                <option value="">Select Blood Group...</option>
                                @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                    <option value="{{ $bg }}" {{ old('blood_group') === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                @endforeach
                            </select>
                            @error('blood_group')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Residential / Delivery Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Street, apartment, city, postal code...">{{ old('address') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- SECTION: CREDIT & LOYALTY (CYAN THEME) -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-cyan);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-info-subtle text-info p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-wallet2 fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">Credit Terms &amp; Loyalty Configuration</h5>
                            <span class="text-muted small">Dispensary credit line, initial ledger balance, and reward points eligibility</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Opening Balance ($)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" name="opening_balance" class="form-control @error('opening_balance') is-invalid @enderror" placeholder="0.00" value="{{ old('opening_balance', '0.00') }}">
                            </div>
                            <div class="form-text small">Positive if customer has an initial due balance owed to the pharmacy.</div>
                            @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Approved Credit Limit ($)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="credit_limit" class="form-control @error('credit_limit') is-invalid @enderror" placeholder="0.00" value="{{ old('credit_limit', '0.00') }}">
                            </div>
                            <div class="form-text small">Maximum credit allowed for POS dispensary credit sales.</div>
                            @error('credit_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Medical / Dispensing Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Allergies, chronic conditions, regular delivery notes...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" name="is_loyalty_eligible" value="1" id="isLoyal" {{ old('is_loyalty_eligible', '1') ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="isLoyal">
                                    <i class="bi bi-tag text-primary me-1"></i>Enrolled in Pharmacy Loyalty &amp; Rewards Program
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: STATUS & SUBMIT -->
            <div class="col-lg-4">
                <div class="card-variant-d p-4 sticky-top" style="top: 90px;">
                    <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-check text-primary me-2"></i>Account Status</h5>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active Client</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive / Suspended</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-pharmacy-primary py-2 fw-semibold">
                            <i class="bi bi-save me-2"></i>Save Customer Profile
                        </button>
                        <a href="{{ route('customers.index') }}" class="btn btn-pharmacy-secondary py-2">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
