@extends('layouts.app')

@section('title', 'Open Cashier Shift')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Open Cashier Shift</h1>
            <p class="text-muted small mb-0">Declare opening cash float and start point-of-sale operations</p>
        </div>
        <a href="{{ route('finance.registers.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-6 mx-auto">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('finance.shifts.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Dispensary Register / Terminal <span class="text-danger">*</span></label>
                    <select name="cash_register_id" class="form-select @error('cash_register_id') is-invalid @enderror" required>
                        <option value="">-- Select Counter Terminal --</option>
                        @foreach($registers as $reg)
                            <option value="{{ $reg->id }}" {{ old('cash_register_id', request('register_id')) == $reg->id ? 'selected' : '' }}>
                                {{ $reg->name }} ({{ $reg->register_code }}) - {{ $reg->location ?: 'Main Floor' }}
                            </option>
                        @endforeach
                    </select>
                    @error('cash_register_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Opening Cash in Drawer (Float) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="opening_balance" class="form-control font-monospace fs-5 @error('opening_balance') is-invalid @enderror" value="{{ old('opening_balance', '0.00') }}" required>
                    @error('opening_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Count the physical bills &amp; coins in the cash drawer before starting.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Cashier</label>
                    <input type="text" class="form-control-plaintext fw-bold" value="{{ Auth::user()->name }} ({{ Auth::user()->email }})" readonly>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Opening Notes</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Optional notes (e.g. shift hand-over remarks)...">{{ old('notes') }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('finance.registers.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-unlock me-1"></i> Start Cashier Shift
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
