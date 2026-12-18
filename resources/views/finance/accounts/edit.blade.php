@extends('layouts.app')

@section('title', 'Edit Account - ' . $account->name)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Edit Financial Account</h1>
            <p class="text-muted small mb-0">{{ $account->name }} &bull; {{ ucfirst(str_replace('_', ' ', $account->type->value ?? $account->type)) }}</p>
        </div>
        <a href="{{ route('finance.accounts.show', $account) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Account
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('finance.accounts.update', $account) }}">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Account Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $account->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Account Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                            @php $currType = $account->type->value ?? $account->type; @endphp
                            <option value="cash" {{ old('type', $currType) === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bank" {{ old('type', $currType) === 'bank' ? 'selected' : '' }}>Bank Account</option>
                            <option value="mobile_banking" {{ old('type', $currType) === 'mobile_banking' ? 'selected' : '' }}>Mobile Financial Services</option>
                            <option value="other" {{ old('type', $currType) === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Account Number / Identifier</label>
                        <input type="text" name="account_number" class="form-control" value="{{ old('account_number', $account->account_number) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Bank Name / Provider</label>
                        <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $account->bank_name) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Branch Name</label>
                        <input type="text" name="branch" class="form-control" value="{{ old('branch', $account->branch) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Opening Balance</label>
                        <input type="number" step="0.01" min="0" name="opening_balance" class="form-control @error('opening_balance') is-invalid @enderror" value="{{ old('opening_balance', $account->opening_balance) }}">
                        @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Protected: cannot be changed if account already has transaction activity.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" rows="2" class="form-control">{{ old('description', $account->description) }}</textarea>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="form-check form-switch pt-2">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $account->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="is_active">Account Active</label>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="form-check form-switch pt-2">
                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="is_default" {{ old('is_default', $account->is_default) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="is_default">Default for Type</label>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="form-check form-switch pt-2">
                            <input class="form-check-input" type="checkbox" name="allow_negative" value="1" id="allow_negative" {{ old('allow_negative', $account->allow_negative) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="allow_negative">Allow Overdraft</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('finance.accounts.show', $account) }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-check-circle me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
