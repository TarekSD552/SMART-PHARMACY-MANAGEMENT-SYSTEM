@extends('layouts.app')

@section('title', 'Edit Customer: ' . $customer->name)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none">Customers</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('customers.show', $customer) }}" class="text-decoration-none">{{ $customer->name }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Edit: {{ $customer->name }}</h1>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">{{ $customer->customer_code }}</span>
            </div>
            <p class="text-muted small mb-0">Update patient demographic records, contact channels, credit boundaries and loyalty status.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Cancel &amp; View Profile</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('customers.update', $customer) }}">
        @csrf
        @method('PUT')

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
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $customer->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Customer ID Code <span class="text-danger">*</span></label>
                            <input type="text" name="customer_code" class="form-control font-monospace @error('customer_code') is-invalid @enderror" value="{{ old('customer_code', $customer->customer_code) }}" required>
                            @error('customer_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mobile / Telephone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $customer->phone) }}" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $customer->email) }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control @error('date_of_birth') is-invalid @enderror" value="{{ old('date_of_birth', $customer->date_of_birth ? \Carbon\Carbon::parse($customer->date_of_birth)->format('Y-m-d') : '') }}">
                            @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Gender</label>
                            <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                                <option value="">Select Gender...</option>
                                <option value="male" {{ old('gender', $customer->gender) === 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ old('gender', $customer->gender) === 'female' ? 'selected' : '' }}>Female</option>
                                <option value="other" {{ old('gender', $customer->gender) === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Blood Group</label>
                            <select name="blood_group" class="form-select @error('blood_group') is-invalid @enderror">
                                <option value="">Select Blood Group...</option>
                                @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                    <option value="{{ $bg }}" {{ old('blood_group', $customer->blood_group) === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                @endforeach
                            </select>
                            @error('blood_group')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Residential / Delivery Address</label>
                            <textarea name="address" class="form-control" rows="2">{{ old('address', $customer->address) }}</textarea>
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
                                <input type="number" step="0.01" name="opening_balance" class="form-control @error('opening_balance') is-invalid @enderror" value="{{ old('opening_balance', $customer->opening_balance) }}">
                            </div>
                            @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Approved Credit Limit ($)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="credit_limit" class="form-control @error('credit_limit') is-invalid @enderror" value="{{ old('credit_limit', $customer->credit_limit) }}">
                            </div>
                            @error('credit_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Medical / Dispensing Notes</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $customer->notes) }}</textarea>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" name="is_loyalty_eligible" value="1" id="isLoyalEdit" {{ old('is_loyalty_eligible', $customer->is_loyalty_eligible) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="isLoyalEdit">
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
                            <option value="active" {{ old('status', $customer->status) === 'active' ? 'selected' : '' }}>Active Client</option>
                            <option value="inactive" {{ old('status', $customer->status) === 'inactive' ? 'selected' : '' }}>Inactive / Suspended</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-pharmacy-primary py-2 fw-semibold">
                            <i class="bi bi-save me-2"></i>Update Customer Profile
                        </button>
                        <a href="{{ route('customers.show', $customer) }}" class="btn btn-pharmacy-secondary py-2">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
