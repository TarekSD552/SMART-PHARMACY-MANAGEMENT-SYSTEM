@extends('layouts.app')

@section('title', 'Edit Expense - ' . $expense->expense_number)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Edit Expense</h1>
            <p class="text-muted small mb-0">{{ $expense->expense_number }}</p>
        </div>
        <a href="{{ route('finance.expenses.show', $expense) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Expense
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('finance.expenses.update', $expense) }}">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Expense Category <span class="text-danger">*</span></label>
                        <select name="expense_category_id" class="form-select @error('expense_category_id') is-invalid @enderror" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('expense_category_id', $expense->expense_category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('expense_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $expense->amount) }}" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Expense Date</label>
                        <input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', $expense->expense_date ? $expense->expense_date->format('Y-m-d') : date('Y-m-d')) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Reference / Invoice #</label>
                        <input type="text" name="reference_no" class="form-control" value="{{ old('reference_no', $expense->reference_no) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Payment Account</label>
                        <select name="account_id" class="form-select">
                            <option value="">-- Disburse Later --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('account_id', $expense->account_id) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} (Available: {{ number_format($acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Payment Method</label>
                        <select name="payment_method_id" class="form-select">
                            <option value="">-- Select Method --</option>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->id }}" {{ old('payment_method_id', $expense->payment_method_id) == $pm->id ? 'selected' : '' }}>{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control" value="{{ old('description', $expense->description) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Additional Notes</label>
                        <textarea name="notes" rows="2" class="form-control">{{ old('notes', $expense->notes) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center border-top pt-3">
                    <button type="button" class="btn btn-outline-danger" onclick="if(confirm('Are you sure you want to delete this unpaid expense?')) document.getElementById('delete-form').submit();">
                        <i class="bi bi-trash me-1"></i> Delete Draft
                    </button>
                    <div class="d-flex gap-2">
                        <a href="{{ route('finance.expenses.show', $expense) }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-pharmacy-primary">
                            <i class="bi bi-check-circle me-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>

            <form id="delete-form" method="POST" action="{{ route('finance.expenses.destroy', $expense) }}" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>
@endsection
