@extends('layouts.app')

@section('title', 'Add Cash Register')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Add Cash Register Terminal</h1>
            <p class="text-muted small mb-0">Create a physical checkout counter or POS terminal</p>
        </div>
        <a href="{{ route('finance.registers.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Registers
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-6 mx-auto">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('finance.registers.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Register Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g. Counter 01 - Dispensary" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Register Code <span class="text-danger">*</span></label>
                    <input type="text" name="register_code" class="form-control @error('register_code') is-invalid @enderror" value="{{ old('register_code') }}" placeholder="e.g. POS-01" required>
                    @error('register_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Location / Counter Area</label>
                    <input type="text" name="location" class="form-control" value="{{ old('location') }}" placeholder="e.g. Ground Floor Main Hall">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Assigned Cashier / User (Optional)</label>
                    <select name="assigned_user_id" class="form-select">
                        <option value="">-- Any Cashier --</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ old('assigned_user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', '1') ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="is_active">Register Terminal Active</label>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('finance.registers.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-check-circle me-1"></i> Save Register
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
