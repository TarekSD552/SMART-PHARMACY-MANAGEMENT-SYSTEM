@extends('layouts.app')

@section('title', 'Other Business Income')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Other Business Income</h1>
            <p class="text-muted small mb-0">Record non-sales manual income such as services, consultation, or asset disposal</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
            <a href="{{ route('finance.income.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-plus-circle me-1"></i> Record Income
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.income.index') }}" class="row g-2">
                <div class="col-12 col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search number, source..." value="{{ request('search') }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="category_id" class="form-select">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('finance.income.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- INCOMES TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Income #</th>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Source / Description</th>
                        <th>Account Credited</th>
                        <th class="text-end">Amount</th>
                        <th>Recorded By</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incomes as $inc)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">
                                <a href="{{ route('finance.income.show', $inc) }}" class="text-decoration-none">
                                    {{ $inc->income_number }}
                                </a>
                            </td>
                            <td class="small text-muted">
                                {{ $inc->income_date ? $inc->income_date->format('Y-m-d') : 'N/A' }}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $inc->category->name }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-body">{{ $inc->source }}</div>
                                <div class="small text-muted">{{ $inc->description }}</div>
                            </td>
                            <td>
                                <i class="bi bi-bank me-1 text-muted"></i>{{ $inc->account->name }}
                            </td>
                            <td class="text-end font-monospace fw-bold text-success">
                                +{{ number_format($inc->amount, 2) }}
                            </td>
                            <td class="small text-muted">
                                {{ $inc->creator?->name ?? 'System' }}
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('finance.income.show', $inc) }}" class="btn btn-sm btn-outline-primary" title="View Receipt">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No other income recorded yet. Normal POS sales revenue is tracked separately.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($incomes->hasPages())
            <div class="card-footer bg-body border-0 py-3">
                {{ $incomes->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
