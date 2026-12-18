@extends('layouts.app')

@section('title', 'Pharmacy Expenses')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Operating Expenses</h1>
            <p class="text-muted small mb-0">Record, approve, and disburse pharmacy operating expenses with account transaction auditing</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
            <a href="{{ route('finance.expenses.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-plus-circle me-1"></i> Record Expense
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.expenses.index') }}" class="row g-2">
                <div class="col-12 col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search number, description..." value="{{ request('search') }}">
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="pending_approval" {{ request('status') === 'pending_approval' ? 'selected' : '' }}>Pending Approval</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved (Unpaid)</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid &amp; Completed</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select name="category_id" class="form-select">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('finance.expenses.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- EXPENSES TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Expense #</th>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description / Reference</th>
                        <th class="text-end">Amount</th>
                        <th>Account / Method</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $exp)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">
                                <a href="{{ route('finance.expenses.show', $exp) }}" class="text-decoration-none">
                                    {{ $exp->expense_number }}
                                </a>
                            </td>
                            <td class="small text-muted">
                                {{ $exp->expense_date ? $exp->expense_date->format('Y-m-d') : 'N/A' }}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $exp->category->name }}</span>
                            </td>
                            <td>
                                <div class="text-body fw-semibold">{{ $exp->description ?: 'No description' }}</div>
                                @if($exp->reference_no)
                                    <div class="small text-muted">Ref: {{ $exp->reference_no }}</div>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-danger">
                                {{ number_format($exp->amount, 2) }}
                            </td>
                            <td class="small">
                                @if($exp->account)
                                    <div><i class="bi bi-bank me-1 text-muted"></i>{{ $exp->account->name }}</div>
                                @else
                                    <span class="text-muted fst-italic">Unassigned</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($exp->isPaid())
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Paid</span>
                                @elseif($exp->isApproved())
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Approved</span>
                                @elseif($exp->isPendingApproval())
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pending Approval</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Rejected</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group">
                                    <a href="{{ route('finance.expenses.show', $exp) }}" class="btn btn-sm btn-outline-primary" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if(!$exp->isPaid())
                                        <a href="{{ route('finance.expenses.edit', $exp) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No expenses found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($expenses->hasPages())
            <div class="card-footer bg-body border-0 py-3">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
