@extends('layouts.app')

@section('title', 'Execute Fund Transfer')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Execute Fund Transfer</h1>
            <p class="text-muted small mb-0">Move funds atomically with dual debit/credit ledger posting</p>
        </div>
        <a href="{{ route('finance.transfers.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Transfers
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('finance.transfers.store') }}">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Source Account (Transfer Out) <span class="text-danger">*</span></label>
                        <select name="from_account_id" class="form-select @error('from_account_id') is-invalid @enderror" required>
                            <option value="">-- Select Source Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('from_account_id', request('from')) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} (Available: {{ number_format($acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        @error('from_account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Destination Account (Transfer In) <span class="text-danger">*</span></label>
                        <select name="to_account_id" class="form-select @error('to_account_id') is-invalid @enderror" required>
                            <option value="">-- Select Destination Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('to_account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} (Balance: {{ number_format($acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                        @error('to_account_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Transfer Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Transfer Fee (Optional)</label>
                        <input type="number" step="0.01" min="0" name="transfer_fee" class="form-control @error('transfer_fee') is-invalid @enderror" value="{{ old('transfer_fee', '0.00') }}" placeholder="0.00">
                        @error('transfer_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Deducted from source account as transaction expense.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Transfer Date</label>
                        <input type="date" name="transfer_date" class="form-control" value="{{ old('transfer_date', date('Y-m-d')) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Reference / Slip Number</label>
                        <input type="text" name="reference_no" class="form-control" value="{{ old('reference_no') }}" placeholder="e.g. Deposit slip #8821">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Notes / Purpose</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="e.g. Daily dispensary cash deposit to bank checking...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('finance.transfers.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-arrow-left-right me-1"></i> Transfer Funds Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
