@extends('layouts.app')

@section('title', 'Expense Breakdown Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Expense Breakdown Report</h1>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Operating expenditures categorized by ledger head, paying accounts, and approval status.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('expenses') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-wallet2 me-1"></i> Expenses Manager
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="pharmacy-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('reports.expenses') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Period</label>
                <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="today" {{ ($filters['period'] ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="this_month" {{ ($filters['period'] ?? 'this_month') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_month" {{ ($filters['period'] ?? '') === 'last_month' ? 'selected' : '' }}>Last Month</option>
                    <option value="this_year" {{ ($filters['period'] ?? '') === 'this_year' ? 'selected' : '' }}>This Year</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">Start Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1">End Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('reports.expenses') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="pharmacy-card p-3 border-start border-4 border-danger">
                <span class="text-muted small d-block mb-1">Total Operating Expenses</span>
                <div class="fs-4 fw-bold text-danger">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_expenses'], 2) }}</div>
                <div class="text-muted small mt-1">{{ $report['summary']['expense_count'] }} recorded disbursements</div>
            </div>
        </div>
        <div class="col-12 col-md-8">
            <div class="pharmacy-card p-3">
                <span class="text-muted small d-block mb-2">Category Distribution</span>
                <div class="row g-2">
                    @forelse($report['summary']['by_category'] as $cat => $amt)
                        <div class="col-6 col-sm-4">
                            <div class="border rounded p-2 text-center bg-light">
                                <span class="small text-muted d-block text-truncate">{{ $cat }}</span>
                                <span class="fw-bold font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($amt, 2) }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-muted small">No category disbursements recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-receipt text-danger"></i> Expense Transactions Ledger
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Category</th>
                        <th>Account</th>
                        <th class="text-end">Amount</th>
                        <th class="text-center">Status</th>
                        <th>Created By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['expenses'] as $exp)
                        <tr>
                            <td class="small text-muted">{{ $exp->expense_date?->format('M d, Y') ?? '—' }}</td>
                            <td class="fw-bold font-monospace text-body">{{ $exp->expense_number ?? 'EXP-' . $exp->id }}</td>
                            <td><span class="category-pill">{{ $exp->category?->name ?? 'General' }}</span></td>
                            <td class="small text-body">{{ $exp->account?->name ?? 'Default Cash Account' }}</td>
                            <td class="text-end font-monospace fw-bold text-danger">{{ Setting::get('currency_symbol', '$') }}{{ number_format($exp->amount, 2) }}</td>
                            <td class="text-center">
                                @php $expStatus = $exp->status->value ?? (string) $exp->status; @endphp
                                <span class="badge badge-soft-{{ $expStatus === 'approved' ? 'success' : ($expStatus === 'rejected' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($expStatus) }}
                                </span>
                            </td>
                            <td class="small text-body">{{ $exp->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No expenses logged for the active date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
