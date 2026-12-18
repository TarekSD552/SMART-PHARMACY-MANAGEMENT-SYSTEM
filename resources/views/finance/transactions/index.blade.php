@extends('layouts.app')

@section('title', 'Master Financial Transaction Ledger')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Master Financial Ledger</h1>
            <p class="text-muted small mb-0">Immutable, audit-logged financial transaction records across all accounts and modules</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
            <a href="{{ route('finance.accounts.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-wallet me-1"></i> Accounts
            </a>
        </div>
    </div>

    <!-- FILTERS -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.transactions.index') }}" class="row g-2">
                <div class="col-12 col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search reference, notes..." value="{{ request('search') }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="account_id" class="form-select">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="transaction_type" class="form-select">
                        <option value="">All Directions</option>
                        <option value="credit" {{ request('transaction_type') === 'credit' ? 'selected' : '' }}>Inflow (Credit)</option>
                        <option value="debit" {{ request('transaction_type') === 'debit' ? 'selected' : '' }}>Outflow (Debit)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('finance.transactions.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- LEDGER TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Date / Time</th>
                        <th>Account</th>
                        <th>Direction</th>
                        <th>Description / Reference</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Balance After</th>
                        <th class="pe-3">User</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="ps-3 small text-muted font-monospace">
                                {{ $tx->transaction_date ? $tx->transaction_date->format('Y-m-d H:i') : 'N/A' }}
                            </td>
                            <td>
                                <a href="{{ route('finance.accounts.show', $tx->account) }}" class="fw-semibold text-decoration-none">
                                    {{ $tx->account->name }}
                                </a>
                            </td>
                            <td>
                                @if(($tx->transaction_type->value ?? $tx->transaction_type) === 'credit')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-arrow-down-left me-1"></i> Credit (In)
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-arrow-up-right me-1"></i> Debit (Out)
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="text-body fw-semibold">{{ $tx->description }}</div>
                                @if($tx->reference_type)
                                    <div class="small text-muted" style="font-size: 0.72rem;">
                                        {{ class_basename($tx->reference_type) }} #{{ $tx->reference_id }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold {{ ($tx->transaction_type->value ?? $tx->transaction_type) === 'credit' ? 'text-success' : 'text-danger' }}">
                                {{ ($tx->transaction_type->value ?? $tx->transaction_type) === 'credit' ? '+' : '-' }}{{ number_format($tx->amount, 2) }}
                            </td>
                            <td class="text-end font-monospace small">
                                {{ number_format($tx->balance_after, 2) }}
                            </td>
                            <td class="small text-muted pe-3">
                                {{ $tx->creator?->name ?? 'System' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No financial transactions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transactions->hasPages())
            <div class="card-footer bg-body border-0 py-3">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
