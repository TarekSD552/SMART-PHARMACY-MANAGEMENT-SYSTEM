@extends('layouts.app')

@section('title', 'Shift #' . $shift->id . ' Details')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2 no-print">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body">Shift #{{ $shift->id }} - {{ $shift->register->name }}</h1>
                @if($shift->isOpen())
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Shift Active (Open)</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border">Shift Closed</span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Cashier: <strong>{{ $shift->cashier->name }}</strong> &bull;
                Opened: {{ $shift->opening_time->format('M d, Y h:i A') }}
                @if($shift->closing_time) &bull; Closed: {{ $shift->closing_time->format('M d, Y h:i A') }} @endif
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Print Summary
            </button>
            @if($shift->isOpen())
                <button type="button" class="btn btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#drawerTxModal">
                    <i class="bi bi-cash-stack me-1"></i> Drawer Cash In / Out
                </button>
                <a href="{{ route('finance.shifts.close-form', $shift) }}" class="btn btn-danger">
                    <i class="bi bi-lock me-1"></i> Close &amp; Reconcile Shift
                </a>
            @endif
            <a href="{{ route('finance.shifts.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- STATS BREAKDOWN -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold">Opening Float</span>
                <div class="h3 fw-bold my-1 text-body font-monospace">{{ number_format($financials['opening_cash'], 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold">Physical Cash Inflows</span>
                <div class="h3 fw-bold my-1 text-success font-monospace">+{{ number_format($financials['total_inflow'], 2) }}</div>
                <span class="text-muted small">Sales: {{ number_format($financials['cash_sales'], 2) }} | Col: {{ number_format($financials['customer_collections'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                <span class="text-muted small fw-semibold">Physical Cash Outflows</span>
                <div class="h3 fw-bold my-1 text-danger font-monospace">-{{ number_format($financials['total_outflow'], 2) }}</div>
                <span class="text-muted small">Refunds: {{ number_format($financials['cash_refunds'], 2) }} | Exp: {{ number_format($financials['cash_expenses'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100 border-start border-4 border-primary">
                <span class="text-muted small fw-semibold">Expected Cash in Drawer</span>
                <div class="h3 fw-bold my-1 text-primary font-monospace">{{ number_format($financials['expected_cash'], 2) }}</div>
                @if($shift->isClosed())
                    <span class="small {{ (float)$shift->difference >= 0 ? 'text-success' : 'text-danger' }}">
                        Actual: {{ number_format($shift->actual_closing_balance, 2) }} (Variance: {{ number_format($shift->difference, 2) }})
                    </span>
                @else
                    <span class="text-muted small">System calculated live</span>
                @endif
            </div>
        </div>
    </div>

    <!-- RECONCILIATION SUMMARY DETAILS -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-body">
        <h5 class="fw-bold mb-3 border-bottom pb-2">Cash Drawer Movement Breakdown</h5>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th colspan="2">Inflows (+)</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Opening Float</td><td class="text-end font-monospace">{{ number_format($financials['opening_cash'], 2) }}</td></tr>
                        <tr><td>Cash Sales (POS)</td><td class="text-end font-monospace text-success">+{{ number_format($financials['cash_sales'], 2) }}</td></tr>
                        <tr><td>Customer Due Collections (Cash)</td><td class="text-end font-monospace text-success">+{{ number_format($financials['customer_collections'], 2) }}</td></tr>
                        <tr><td>Drawer Cash In / Adjustments</td><td class="text-end font-monospace text-success">+{{ number_format($financials['drawer_cash_in'], 2) }}</td></tr>
                        <tr class="fw-bold bg-light"><td>Total Available Cash</td><td class="text-end font-monospace">{{ number_format($financials['opening_cash'] + $financials['total_inflow'], 2) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="col-12 col-md-6">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th colspan="2">Outflows (-)</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Cash Refunds (Customer Returns)</td><td class="text-end font-monospace text-danger">-{{ number_format($financials['cash_refunds'], 2) }}</td></tr>
                        <tr><td>Petty Cash Expenses from Drawer</td><td class="text-end font-monospace text-danger">-{{ number_format($financials['cash_expenses'], 2) }}</td></tr>
                        <tr><td>Supplier Cash Payments from Drawer</td><td class="text-end font-monospace text-danger">-{{ number_format($financials['supplier_payments'], 2) }}</td></tr>
                        <tr><td>Drawer Cash Out / Safe Drops</td><td class="text-end font-monospace text-danger">-{{ number_format($financials['drawer_cash_out'], 2) }}</td></tr>
                        <tr class="fw-bold bg-light"><td>Total Outflows</td><td class="text-end font-monospace text-danger">-{{ number_format($financials['total_outflow'], 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        @if($shift->isClosed())
            <div class="alert {{ (float)$shift->difference === 0.0 ? 'alert-success' : ((float)$shift->difference > 0 ? 'alert-info' : 'alert-danger') }} mt-4 mb-0">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-1">Shift Closed &amp; Reconciled</h6>
                        <div>Expected: <strong>{{ number_format($shift->expected_closing_balance, 2) }}</strong> &bull; Counted: <strong>{{ number_format($shift->actual_closing_balance, 2) }}</strong></div>
                        @if($shift->notes)<div class="small mt-1 text-muted">Notes: {{ $shift->notes }}</div>@endif
                    </div>
                    <div class="text-end font-monospace fs-4 fw-bold">
                        @if((float)$shift->difference === 0.0)
                            Balanced (0.00)
                        @elseif((float)$shift->difference > 0)
                            +{{ number_format($shift->difference, 2) }} Excess
                        @else
                            {{ number_format($shift->difference, 2) }} Shortage
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- DRAWER TRANSACTIONS LOG -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-body border-0 py-3">
            <h5 class="fw-bold mb-0">Manual Drawer Transactions (Safe Drops / Cash In)</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Time</th>
                        <th>Type</th>
                        <th class="text-end">Amount</th>
                        <th>Reason</th>
                        <th>User</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shift->transactions as $dtx)
                        <tr>
                            <td class="ps-3 small text-muted font-monospace">{{ $dtx->created_at->format('H:i:s') }}</td>
                            <td>
                                @if($dtx->type === 'cash_in')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Cash In</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Cash Out</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold {{ $dtx->type === 'cash_in' ? 'text-success' : 'text-danger' }}">
                                {{ $dtx->type === 'cash_in' ? '+' : '-' }}{{ number_format($dtx->amount, 2) }}
                            </td>
                            <td class="small">{{ $dtx->reason }}</td>
                            <td class="small text-muted">{{ $dtx->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No manual drawer in/out adjustments in this shift session.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: DRAWER CASH IN / OUT -->
<div class="modal fade" id="drawerTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('finance.shifts.transactions.store', $shift) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Drawer Cash Adjustment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Adjustment Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <option value="cash_in">Cash In (Float Addition / Miscellaneous In)</option>
                        <option value="cash_out">Cash Out (Safe Drop / Vault Transfer)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="0.00">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Reason <span class="text-danger">*</span></label>
                    <input type="text" name="reason" class="form-control" required placeholder="e.g. Mid-day safe drop, change replenish">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Record Drawer Movement</button>
            </div>
        </form>
    </div>
</div>
@endsection
