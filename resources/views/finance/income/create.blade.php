@extends('layouts.app')

@section('title', 'Record Other Business Income')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Record Other Income</h1>
            <p class="text-muted small mb-0">Record non-sales income and post account inflow</p>
        </div>
        <a href="{{ route('finance.income.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Incomes
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('finance.income.store') }}">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Income Category <span class="text-danger">*</span></label>
                        <select name="income_category_id" class="form-select @error('income_category_id') is-invalid @enderror" required>
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('income_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('income_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Receiving Account <span class="text-danger">*</span></label>
                        <select name="account_id" class="form-select @error('account_id') is-invalid @enderror" required>
                            <option value="">-- Select Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} (Available: {{ number_format($acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        @error('account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Income Date</label>
                        <input type="date" name="income_date" class="form-control" value="{{ old('income_date', date('Y-m-d')) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Source / Payer</label>
                        <input type="text" name="source" class="form-control" value="{{ old('source') }}" placeholder="e.g. Diagnostic Center Clinic Share, Consultation Fee">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Description / Notes</label>
                        <textarea name="description" rows="2" class="form-control" placeholder="Optional details...">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('finance.income.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-check-circle me-1"></i> Post Income
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
