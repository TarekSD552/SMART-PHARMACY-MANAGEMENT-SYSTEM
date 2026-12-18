@extends('layouts.app')

@section('title', 'Edit Staff: ' . $staff->name)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('staff.index') }}" class="text-decoration-none">Staff</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit {{ $staff->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Edit: {{ $staff->name }}</h1>
                <span class="badge bg-secondary-subtle text-secondary font-monospace">{{ $staff->staffProfile->employee_code ?? 'EMP-UNSET' }}</span>
                @if($staff->isSuperAdmin())
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Super Admin</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Update employee credentials, assigned RBAC role, department placement and compensation.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('staff.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Cancel</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('staff.update', $staff) }}">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- SECTION 1: PERSONAL INFORMATION -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-blue);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-person fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">1. Personal Information</h5>
                            <span class="text-muted small">Full legal name, phone, emergency contacts and residential address</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Legal Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $staff->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Official Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $staff->email) }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $staff->phone) }}">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Emergency Contact</label>
                            <input type="text" name="emergency_contact" class="form-control @error('emergency_contact') is-invalid @enderror" value="{{ old('emergency_contact', $staff->staffProfile->emergency_contact ?? '') }}">
                            @error('emergency_contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">National ID / SSN</label>
                            <input type="text" name="national_id" class="form-control @error('national_id') is-invalid @enderror" value="{{ old('national_id', $staff->staffProfile->national_id ?? '') }}">
                            @error('national_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Residential Address</label>
                            <textarea name="address" class="form-control" rows="2">{{ old('address', $staff->staffProfile->address ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: EMPLOYMENT DETAILS -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-purple);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-purple-subtle text-purple p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-briefcase fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">2. Employment &amp; Hierarchy</h5>
                            <span class="text-muted small">Employee ID, department assignment, job title and compensation</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Employee ID / Staff Code <span class="text-danger">*</span></label>
                            <input type="text" name="employee_code" class="form-control font-monospace @error('employee_code') is-invalid @enderror" value="{{ old('employee_code', $staff->staffProfile->employee_code ?? '') }}" required>
                            @error('employee_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Department</label>
                            <select name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                                <option value="">Select Department...</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('department_id', $staff->staffProfile->department_id ?? null) == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Designation</label>
                            <select name="designation_id" class="form-select @error('designation_id') is-invalid @enderror">
                                <option value="">Select Designation...</option>
                                @foreach($designations as $desig)
                                    <option value="{{ $desig->id }}" {{ old('designation_id', $staff->staffProfile->designation_id ?? null) == $desig->id ? 'selected' : '' }}>
                                        {{ $desig->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('designation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Joining Date</label>
                            <input type="date" name="joining_date" class="form-control @error('joining_date') is-invalid @enderror" value="{{ old('joining_date', $staff->staffProfile && $staff->staffProfile->joining_date ? \Carbon\Carbon::parse($staff->staffProfile->joining_date)->format('Y-m-d') : '') }}">
                            @error('joining_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Qualification / Degrees</label>
                            <input type="text" name="qualification" class="form-control @error('qualification') is-invalid @enderror" value="{{ old('qualification', $staff->staffProfile->qualification ?? '') }}">
                            @error('qualification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Monthly Salary / Rate ($)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" name="salary" class="form-control @error('salary') is-invalid @enderror" value="{{ old('salary', $staff->staffProfile->salary ?? '') }}">
                            </div>
                            @error('salary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: PASSWORD RESET -->
                <div class="card-variant-d p-4 mb-4" style="border-top: 4px solid var(--color-emerald);">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-circle bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-key fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-body">3. Password Reset (Optional)</h5>
                            <span class="text-muted small">Leave blank to retain current password</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">New Password</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Leave empty to keep existing password">
                            <div class="form-text small">Minimum 8 characters if changing.</div>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: ROLE ASSIGNMENT & STATUS -->
            <div class="col-lg-4">
                <div class="card-variant-d p-4 sticky-top" style="top: 90px;">
                    <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-lock text-primary me-2"></i>RBAC Role Assignment</h5>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">System Access Role <span class="text-danger">*</span></label>
                        <select name="role_id" class="form-select @error('role_id') is-invalid @enderror" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ old('role_id', $staff->role_id) == $role->id ? 'selected' : '' }}>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('role_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active" {{ old('status', $staff->status) === 'active' ? 'selected' : '' }}>Active (Login Permitted)</option>
                            <option value="inactive" {{ old('status', $staff->status) === 'inactive' ? 'selected' : '' }}>Inactive (Access Blocked)</option>
                            <option value="suspended" {{ old('status', $staff->status) === 'suspended' ? 'selected' : '' }}>Suspended (Security / Admin Hold)</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-pharmacy-primary py-2 fw-semibold">
                            <i class="bi bi-save me-2"></i>Update Staff Member
                        </button>
                        <a href="{{ route('staff.show', $staff) }}" class="btn btn-outline-info py-2">
                            <i class="bi bi-eye me-1"></i>View Staff Details
                        </a>
                        <a href="{{ route('staff.index') }}" class="btn btn-pharmacy-secondary py-2">
                            Cancel
                        </a>
                    </div>
                </div>

                <!-- ADMIN PASSWORD RESET CARD -->
                <div class="card-variant-d p-4 mt-3">
                    <h6 class="fw-bold text-danger mb-2"><i class="bi bi-shield-exclamation me-1"></i>Reset Password</h6>
                    <p class="text-muted small mb-3">Admin-triggered credential reset. A new hashed password will be issued.</p>
                    <form method="POST" action="{{ route('staff.reset-password', $staff) }}">
                        @csrf
                        <div class="mb-2">
                            <input type="password" name="password" class="form-control form-control-sm" placeholder="New Password (min 8 chars)" required minlength="8">
                        </div>
                        <div class="mb-3">
                            <input type="password" name="password_confirmation" class="form-control form-control-sm" placeholder="Confirm New Password" required minlength="8">
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Reset password for this staff member?')">
                            <i class="bi bi-key me-1"></i>Apply Reset Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
