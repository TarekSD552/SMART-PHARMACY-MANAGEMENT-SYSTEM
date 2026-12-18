@extends('layouts.app')

@section('title', 'Close Shift #' . $shift->id)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Close Cashier Shift #{{ $shift->id }}</h1>
            <p class="text-muted small mb-0">{{ $shift->register->name }} &bull; Cashier: {{ $shift->cashier->name }}</p>
        </div>
        <a href="{{ route('finance.shifts.show', $shift) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="row g-4">
        <!-- SYSTEM EXPECTED SUMMARY -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-body h-100">
                <h5 class="fw-bold mb-3 border-bottom pb-2">System Calculated Expected Cash</h5>

                <table class="table table-bordered mb-4">
                    <tbody>
                        <tr>
                            <th>Opening Float</th>
                            <td class="text-end font-monospace">{{ number_format($financials['opening_cash'], 2) }}</td>
                        </tr>
                        <tr>
                            <th>(+) Cash Sales</th>
                            <td class="text-end font-monospace text-success">+{{ number_format($financials['cash_sales'], 2) }}</td>
                        </tr>
                        <tr>
                            <th>(+) Customer Cash Collections</th>
                            <td class="text-end font-monospace text-success">+{{ number_format($financials['customer_collections'], 2) }}</td>
                        </tr>
                        <tr>
                            <th>(+) Drawer Cash In</th>
                            <td class="text-end font-monospace text-success">+{{ number_format($financials['drawer_cash_in'], 2) }}</td>
                        </tr>
                        <tr>
                            <th>(-) Customer Cash Refunds</th>
                            <td class="text-end font-monospace text-danger">-{{ number_format($financials['cash_refunds'], 2) }}</td>
                        </tr>
                        <tr>
                            <th>(-) Drawer Expenses</th>
                            <td class="text-end font-monospace text-danger">-{{ number_format($financials['cash_expenses'], 2) }}</td>
                        </tr>
                        <tr>
                            <th>(-) Supplier Cash Payments</th>
                            <td class="text-end font-monospace text-danger">-{{ number_format($financials['supplier_payments'], 2) }}</td>
                        </tr>
                        <tr>
                            <th>(-) Drawer Cash Out</th>
                            <td class="text-end font-monospace text-danger">-{{ number_format($financials['drawer_cash_out'], 2) }}</td>
                        </tr>
                        <tr class="table-primary fw-bold fs-5">
                            <th>Expected Cash in Drawer</th>
                            <td class="text-end font-monospace" id="expectedValDisplay">{{ number_format($financials['expected_cash'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="alert alert-light border small text-muted mb-0">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Expected cash is computed directly from actual shift cash transactions. Digital wallet transactions (bKash/Cards) do not affect physical cash drawer counts.
                </div>
            </div>
        </div>

        <!-- COUNTED CASH SUBMISSION FORM -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-body h-100">
                <h5 class="fw-bold mb-3 border-bottom pb-2">Physical Cash Count Declaration</h5>

                <form method="POST" action="{{ route('finance.shifts.close', $shift) }}" id="closeShiftForm">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-5">Actual Cash Counted in Drawer <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="actual_closing_balance" id="actualInput" class="form-control form-control-lg font-monospace fs-4 fw-bold @error('actual_closing_balance') is-invalid @enderror" placeholder="0.00" required autofocus>
                        @error('actual_closing_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Perform a physical bill count of the drawer and enter the total.</div>
                    </div>

                    <!-- LIVE VARIANCE DISPLAY -->
                    <div class="p-3 rounded-3 bg-light border mb-4" id="varianceBox" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="small fw-semibold text-uppercase text-muted">Closing Variance:</span>
                                <div class="fw-bold fs-5" id="varianceLabel">Balanced</div>
                            </div>
                            <div class="font-monospace fs-4 fw-bold" id="varianceAmount">0.00</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Reconciliation Remarks / Closing Notes</label>
                        <textarea name="notes" rows="3" class="form-control" placeholder="Explain any shortage or excess variance, denominations counted, etc.">{{ old('notes') }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="{{ route('finance.shifts.show', $shift) }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-danger btn-lg px-4" id="submitCloseBtn">
                            <i class="bi bi-lock me-1"></i> Finalize &amp; Close Shift
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const expected = {{ $financials['expected_cash'] }};
    const input = document.getElementById('actualInput');
    const box = document.getElementById('varianceBox');
    const label = document.getElementById('varianceLabel');
    const amount = document.getElementById('varianceAmount');

    input.addEventListener('input', function() {
        const val = parseFloat(this.value);
        if (isNaN(val)) {
            box.style.display = 'none';
            return;
        }

        box.style.display = 'block';
        const diff = Math.round((val - expected) * 100) / 100;

        if (diff === 0) {
            label.textContent = 'Perfect Balance (No Shortage or Excess)';
            label.className = 'fw-bold fs-5 text-success';
            amount.textContent = '0.00';
            amount.className = 'font-monospace fs-4 fw-bold text-success';
        } else if (diff > 0) {
            label.textContent = 'Cash Excess (Over Expected)';
            label.className = 'fw-bold fs-5 text-info';
            amount.textContent = '+' + diff.toFixed(2);
            amount.className = 'font-monospace fs-4 fw-bold text-info';
        } else {
            label.textContent = 'Cash Shortage (Deficit)';
            label.className = 'fw-bold fs-5 text-danger';
            amount.textContent = diff.toFixed(2);
            amount.className = 'font-monospace fs-4 fw-bold text-danger';
        }
    });

    // Double-submit prevention
    document.getElementById('closeShiftForm').addEventListener('submit', function() {
        document.getElementById('submitCloseBtn').disabled = true;
    });
});
</script>
@endsection
