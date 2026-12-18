@extends('layouts.app')

@section('title', 'Supplier Statement - ' . $supplier->company_name)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">{{ $supplier->company_name }}</h1>
            <p class="text-muted small mb-0">{{ $supplier->supplier_code }} &bull; Contact: {{ $supplier->contact_person }} ({{ $supplier->phone }})</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Print Statement
            </button>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#paySupplierModal">
                <i class="bi bi-cash-stack me-1"></i> Pay Supplier
            </button>
            <a href="{{ route('finance.payables.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- STATS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body">
                <span class="text-muted small fw-semibold">Total Purchases Received</span>
                <div class="h3 fw-bold my-1 text-primary">{{ number_format($supplier->total_purchases, 2) }}</div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body">
                <span class="text-muted small fw-semibold">Total Disbursements Paid</span>
                <div class="h3 fw-bold my-1 text-success">{{ number_format($supplier->total_paid, 2) }}</div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-body border-start border-4 border-danger">
                <span class="text-muted small fw-semibold">Current Outstanding Payable</span>
                <div class="h3 fw-bold my-1 text-danger">{{ number_format($supplier->outstanding_due, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- LEDGER TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-body border-0 py-3">
            <h5 class="fw-bold mb-0">Supplier Account Statement</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Date</th>
                        <th>Type</th>
                        <th>Reference</th>
                        <th>Description</th>
                        <th class="text-end">Credit (Bill Received)</th>
                        <th class="text-end">Debit (Disbursed)</th>
                        <th class="text-end pe-3">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @php $running = 0.00; @endphp
                    @forelse($ledger as $row)
                        @php
                            $credit = (float)($row['credit'] ?? 0);
                            $debit = (float)($row['debit'] ?? 0);
                            $running += ($credit - $debit);
                        @endphp
                        <tr>
                            <td class="ps-3 small text-muted font-monospace">{{ $row['date'] }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $row['type'] }}</span></td>
                            <td class="font-monospace small">{{ $row['reference'] }}</td>
                            <td class="small">{{ $row['description'] }}</td>
                            <td class="text-end font-monospace {{ $credit > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                {{ $credit > 0 ? number_format($credit, 2) : '-' }}
                            </td>
                            <td class="text-end font-monospace {{ $debit > 0 ? 'text-success fw-bold' : 'text-muted' }}">
                                {{ $debit > 0 ? number_format($debit, 2) : '-' }}
                            </td>
                            <td class="text-end pe-3 font-monospace fw-bold {{ $running > 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format($running, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No transactions found for this supplier.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: PAY SUPPLIER -->
<div class="modal fade" id="paySupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('suppliers.payment', $supplier) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-cash-stack text-danger me-2"></i>Disburse Supplier Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Current Payable Balance</label>
                    <div class="form-control-plaintext font-monospace fw-bold fs-5 text-danger">{{ number_format($supplier->outstanding_due, 2) }}</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Disbursement Amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $supplier->outstanding_due > 0 ? $supplier->outstanding_due : '' }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                    <select name="payment_method_id" class="form-select" required>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->id }}">{{ $pm->name }} (Account: {{ $pm->account?->name ?? 'Default' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Date</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Cheque / Reference #</label>
                    <input type="text" name="reference_no" class="form-control" placeholder="Optional cheque or transaction ref">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" rows="2" class="form-control" placeholder="Optional disbursement notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-check-circle me-1"></i> Confirm &amp; Disburse</button>
            </div>
        </form>
    </div>
</div>
@endsection
