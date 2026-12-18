@extends('layouts.app')

@section('title', 'Record Pharmacy Expense')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Record Operating Expense</h1>
            <p class="text-muted small mb-0">Record bills, rent, utility, salary or maintenance expenses</p>
        </div>
        <a href="{{ route('finance.expenses.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Expenses
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('finance.expenses.store') }}">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Expense Category <span class="text-danger">*</span></label>
                        <select name="expense_category_id" class="form-select @error('expense_category_id') is-invalid @enderror" required>
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('expense_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('expense_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Expense Date</label>
                        <input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', date('Y-m-d')) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Reference / Invoice #</label>
                        <input type="text" name="reference_no" class="form-control" value="{{ old('reference_no') }}" placeholder="e.g. Bill #55412">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Payment Account (Optional)</label>
                        <select name="account_id" class="form-select">
                            <option value="">-- Disburse Later (Pending) --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} (Available: {{ number_format($acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">If left empty, expense remains unpaid until approved &amp; disbursed.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Initial Status</label>
                        <select name="status" class="form-select">
                            <option value="pending_approval" {{ old('status') === 'pending_approval' ? 'selected' : '' }}>Submit for Approval</option>
                            <option value="approved" {{ old('status') === 'approved' ? 'selected' : '' }}>Approved (Unpaid)</option>
                            <option value="paid" {{ old('status') === 'paid' ? 'selected' : '' }}>Paid Immediately (Requires Account)</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control" value="{{ old('description') }}" placeholder="Brief summary of the expense...">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Additional Notes</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Optional audit notes...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('finance.expenses.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-check-circle me-1"></i> Record Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
