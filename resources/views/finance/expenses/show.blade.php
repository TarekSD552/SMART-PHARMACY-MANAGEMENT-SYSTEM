@extends('layouts.app')

@section('title', 'Expense Voucher - ' . $expense->expense_number)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">{{ $expense->expense_number }}</h1>
            <p class="text-muted small mb-0">{{ $expense->category->name }} &bull; {{ $expense->status }}</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Print Voucher
            </button>

            @if($expense->isPendingApproval())
                <form method="POST" action="{{ route('finance.expenses.approve', $expense) }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-patch-check me-1"></i> Approve Expense
                    </button>
                </form>
            @endif

            @if(!$expense->isPaid())
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#payModal">
                    <i class="bi bi-cash-coin me-1"></i> Disburse Payment
                </button>
                <a href="{{ route('finance.expenses.edit', $expense) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>
            @endif

            <a href="{{ route('finance.expenses.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto p-4 bg-body">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-primary">SMART PHARMACY DISPENSARY</h4>
                <div class="small text-muted">Official Expense Disbursement Voucher</div>
            </div>
            <div class="text-end font-monospace">
                <div class="fw-bold fs-5">{{ $expense->expense_number }}</div>
                <div class="text-muted small">Date: {{ $expense->expense_date ? $expense->expense_date->format('Y-m-d') : 'N/A' }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="p-3 rounded-3 bg-light border">
                    <span class="small text-uppercase fw-semibold text-muted">Expense Category</span>
                    <div class="fw-bold fs-5 mt-1">{{ $expense->category->name }}</div>
                    <div class="small text-muted">{{ $expense->category->code }}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 rounded-3 bg-light border">
                    <span class="small text-uppercase fw-semibold text-muted">Payment Status</span>
                    <div class="mt-1">
                        @if($expense->isPaid())
                            <span class="badge bg-success fs-6"><i class="bi bi-check-circle me-1"></i> Paid</span>
                        @elseif($expense->isApproved())
                            <span class="badge bg-primary fs-6">Approved (Pending Payment)</span>
                        @else
                            <span class="badge bg-warning text-dark fs-6">Pending Approval</span>
                        @endif
                    </div>
                    <div class="small text-muted mt-1">Paid on: {{ $expense->paid_at ? $expense->paid_at->format('Y-m-d H:i') : 'Unpaid' }}</div>
                </div>
            </div>
        </div>

        <table class="table table-bordered mb-4">
            <tbody>
                <tr>
                    <th class="w-30 bg-light">Expense Amount</th>
                    <td class="font-monospace fw-bold fs-5 text-danger">{{ number_format($expense->amount, 2) }}</td>
                </tr>
                <tr>
                    <th class="bg-light">Disbursement Account</th>
                    <td>
                        @if($expense->account)
                            <strong>{{ $expense->account->name }}</strong> ({{ ucfirst(str_replace('_', ' ', $expense->account->type->value ?? $expense->account->type)) }})
                        @else
                            <span class="text-muted fst-italic">Not disbursed yet</span>
                        @endif
                    </td>
                </tr>
                @if($expense->reference_no)
                <tr>
                    <th class="bg-light">Reference / Bill #</th>
                    <td>{{ $expense->reference_no }}</td>
                </tr>
                @endif
                @if($expense->description)
                <tr>
                    <th class="bg-light">Description</th>
                    <td>{{ $expense->description }}</td>
                </tr>
                @endif
                @if($expense->notes)
                <tr>
                    <th class="bg-light">Notes</th>
                    <td>{{ $expense->notes }}</td>
                </tr>
                @endif
                <tr>
                    <th class="bg-light">Recorded By</th>
                    <td>{{ $expense->creator?->name ?? 'System' }}</td>
                </tr>
                <tr>
                    <th class="bg-light">Approved By</th>
                    <td>{{ $expense->approver?->name ?? 'Pending' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="row pt-5 mt-4 text-center">
            <div class="col-4 border-top pt-2 small text-muted">Prepared By</div>
            <div class="col-4 border-top pt-2 small text-muted">Approved By</div>
            <div class="col-4 border-top pt-2 small text-muted">Received By</div>
        </div>
    </div>
</div>

<!-- MODAL: PAY EXPENSE -->
<div class="modal fade" id="payModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('finance.expenses.pay', $expense) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-cash-coin text-success me-2"></i>Disburse Expense Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Amount to Pay</label>
                    <div class="form-control-plaintext font-monospace fw-bold fs-5 text-danger">{{ number_format($expense->amount, 2) }}</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Account <span class="text-danger">*</span></label>
                    <select name="account_id" class="form-select" required>
                        <option value="">-- Select Disbursement Account --</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $expense->account_id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->name }} (Available: {{ number_format($acc->current_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Method</label>
                    <select name="payment_method_id" class="form-select">
                        <option value="">-- Auto-mapped from Account --</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->id }}" {{ $expense->payment_method_id == $pm->id ? 'selected' : '' }}>{{ $pm->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i> Confirm &amp; Disburse</button>
            </div>
        </form>
    </div>
</div>
@endsection
