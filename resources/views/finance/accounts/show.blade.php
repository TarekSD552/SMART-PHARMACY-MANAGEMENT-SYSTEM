@extends('layouts.app')

@section('title', 'Account Ledger - ' . $account->name)

@section('content')
<div class="container-fluid px-0">
    <!-- HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body">{{ $account->name }}</h1>
                <span class="badge bg-secondary-subtle text-secondary border">
                    {{ ucfirst(str_replace('_', ' ', $account->type->value ?? $account->type)) }}
                </span>
                @if($account->is_active)
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                @if($account->account_number) A/C No: <strong>{{ $account->account_number }}</strong> &bull; @endif
                @if($account->bank_name) {{ $account->bank_name }}{{ $account->branch ? ' (' . $account->branch . ')' : '' }} &bull; @endif
                Traceable transactional ledger
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#cashInModal">
                <i class="bi bi-arrow-down-left me-1"></i> Cash In
            </button>
            <button type="button" class="btn btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#cashOutModal">
                <i class="bi bi-arrow-up-right me-1"></i> Cash Out
            </button>
            <a href="{{ route('finance.transfers.create', ['from' => $account->id]) }}" class="btn btn-primary">
                <i class="bi bi-arrow-left-right me-1"></i> Transfer
            </a>
            <a href="{{ route('finance.accounts.edit', $account) }}" class="btn btn-outline-secondary">
                <i class="bi bi-pencil me-1"></i> Edit
            </a>
            <a href="{{ route('finance.accounts.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- STATS ROW: CURRENT BALANCE, TOTAL INFLOW, TOTAL OUTFLOW, AUDIT CONSISTENCY -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold">Current Balance</span>
                <div class="display-6 fw-bold my-1 {{ $account->current_balance >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ number_format($account->current_balance, 2) }}
                </div>
                <span class="text-muted small">Opening: {{ number_format($account->opening_balance, 2) }}</span>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold">Total Inflow (Credits)</span>
                <div class="display-6 fw-bold my-1 text-primary">
                    +{{ number_format($verification['total_inflow'], 2) }}
                </div>
                <span class="text-muted small">Sales, collections &amp; deposits</span>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold">Total Outflow (Debits)</span>
                <div class="display-6 fw-bold my-1 text-danger">
                    -{{ number_format($verification['total_outflow'], 2) }}
                </div>
                <span class="text-muted small">Supplier pays, refunds &amp; expenses</span>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100 border-start border-4 {{ $verification['is_consistent'] ? 'border-success' : 'border-danger' }}">
                <span class="text-muted small fw-semibold">Audit Consistency Check</span>
                <div class="h5 fw-bold my-1 {{ $verification['is_consistent'] ? 'text-success' : 'text-danger' }}">
                    @if($verification['is_consistent'])
                        <i class="bi bi-shield-check me-1"></i> Reconciled
                    @else
                        <i class="bi bi-shield-exclamation me-1"></i> Variance Detected
                    @endif
                </div>
                <span class="text-muted small">
                    Formula: {{ number_format($verification['opening_balance'], 2) }} + {{ number_format($verification['total_inflow'], 2) }} - {{ number_format($verification['total_outflow'], 2) }} = {{ number_format($verification['expected_balance'], 2) }}
                </span>
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.accounts.show', $account) }}" class="row g-2">
                <div class="col-12 col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search reference or notes..." value="{{ request('search') }}">
                </div>
                <div class="col-6 col-md-2">
                    <select name="type" class="form-select">
                        <option value="">All Directions</option>
                        <option value="credit" {{ request('type') === 'credit' ? 'selected' : '' }}>Inflow (Credit)</option>
                        <option value="debit" {{ request('type') === 'debit' ? 'selected' : '' }}>Outflow (Debit)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="Date From">
                </div>
                <div class="col-6 col-md-2">
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" title="Date To">
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('finance.accounts.show', $account) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- TRANSACTION LEDGER TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-body border-0 py-3">
            <h5 class="fw-bold mb-0">Transaction Ledger</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Date / Time</th>
                        <th>Direction</th>
                        <th>Description / Reference</th>
                        <th class="text-end">Inflow (Credit)</th>
                        <th class="text-end">Outflow (Debit)</th>
                        <th class="text-end">Running Balance</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="ps-3 small text-muted font-monospace">
                                {{ $tx->transaction_date ? $tx->transaction_date->format('Y-m-d H:i') : 'N/A' }}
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
                                <div class="fw-semibold text-body">{{ $tx->description }}</div>
                                @if($tx->reference_type)
                                    <div class="small text-muted" style="font-size: 0.72rem;">
                                        Ref: {{ class_basename($tx->reference_type) }} #{{ $tx->reference_id }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-success">
                                @if(($tx->transaction_type->value ?? $tx->transaction_type) === 'credit')
                                    +{{ number_format($tx->amount, 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-danger">
                                @if(($tx->transaction_type->value ?? $tx->transaction_type) === 'debit')
                                    -{{ number_format($tx->amount, 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-body">
                                {{ number_format($tx->balance_after, 2) }}
                            </td>
                            <td class="small text-muted">
                                {{ $tx->creator?->name ?? 'System' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                No transactions found matching criteria.
                            </td>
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

<!-- MODAL: CASH IN -->
<div class="modal fade" id="cashInModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('finance.accounts.cash-in', $account) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-down-left text-success me-2"></i>Record Cash In (Deposit)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="0.00">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Reason / Purpose <span class="text-danger">*</span></label>
                    <input type="text" name="reason" class="form-control" required placeholder="e.g. Owner Capital Injection, Bank Cash Withdrawal">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Reference Number</label>
                    <input type="text" name="reference" class="form-control" placeholder="Optional slip / cheque number">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Additional details..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i> Post Cash In</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: CASH OUT -->
<div class="modal fade" id="cashOutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('finance.accounts.cash-out', $account) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-up-right text-warning me-2"></i>Record Cash Out (Withdrawal)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="0.00">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Reason / Purpose <span class="text-danger">*</span></label>
                    <input type="text" name="reason" class="form-control" required placeholder="e.g. Owner Withdrawal, Cash Drop to Bank">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Reference Number</label>
                    <input type="text" name="reference" class="form-control" placeholder="Optional receipt / slip number">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Additional details..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning text-dark"><i class="bi bi-check-circle me-1"></i> Post Cash Out</button>
            </div>
        </form>
    </div>
</div>
@endsection
