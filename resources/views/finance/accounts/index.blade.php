@extends('layouts.app')

@section('title', 'Financial Accounts & Wallets')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Financial Accounts &amp; Wallets</h1>
            <p class="text-muted small mb-0">Manage bank accounts, cash registers, bKash/Nagad wallets, and track balances</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
            <a href="{{ route('finance.accounts.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-plus-circle me-1"></i> Add Account
            </a>
        </div>
    </div>

    <!-- FILTERS -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.accounts.index') }}" class="row g-2">
                <div class="col-12 col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Search account name, number, bank..." value="{{ request('search') }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="type" class="form-select">
                        <option value="">All Account Types</option>
                        <option value="cash" {{ request('type') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank" {{ request('type') === 'bank' ? 'selected' : '' }}>Bank Account</option>
                        <option value="mobile_banking" {{ request('type') === 'mobile_banking' ? 'selected' : '' }}>Mobile Banking (MFS)</option>
                        <option value="other" {{ request('type') === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('finance.accounts.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- ACCOUNTS LIST -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Account Name</th>
                        <th>Type</th>
                        <th>Identifier / Details</th>
                        <th class="text-end">Opening Balance</th>
                        <th class="text-end">Current Balance</th>
                        <th class="text-center">Transactions</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($accounts as $account)
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('finance.accounts.show', $account) }}" class="fw-bold text-decoration-none text-body">
                                    {{ $account->name }}
                                </a>
                                @if($account->is_default)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill ms-1" style="font-size: 0.65rem;">Default</span>
                                @endif
                                @if($account->allow_negative)
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill ms-1" style="font-size: 0.65rem;">Overdraft Allowed</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    {{ ucfirst(str_replace('_', ' ', $account->type->value ?? $account->type)) }}
                                </span>
                            </td>
                            <td class="small text-muted">
                                @if($account->account_number)
                                    <div><strong>No:</strong> {{ $account->account_number }}</div>
                                @endif
                                @if($account->bank_name)
                                    <div>{{ $account->bank_name }}{{ $account->branch ? ' (' . $account->branch . ')' : '' }}</div>
                                @endif
                                @if(!$account->account_number && !$account->bank_name)
                                    <span class="text-muted fst-italic">None</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace small">
                                {{ number_format($account->opening_balance, 2) }}
                            </td>
                            <td class="text-end font-monospace fw-bold {{ $account->current_balance >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($account->current_balance, 2) }}
                            </td>
                            <td class="text-center small">
                                <span class="badge bg-light text-dark border">{{ $account->transactions_count }}</span>
                            </td>
                            <td class="text-center">
                                @if($account->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group">
                                    <a href="{{ route('finance.accounts.show', $account) }}" class="btn btn-sm btn-outline-primary" title="View Statement">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('finance.accounts.edit', $account) }}" class="btn btn-sm btn-outline-secondary" title="Edit Account">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No accounts found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($accounts->hasPages())
            <div class="card-footer bg-body border-0 py-3">
                {{ $accounts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
