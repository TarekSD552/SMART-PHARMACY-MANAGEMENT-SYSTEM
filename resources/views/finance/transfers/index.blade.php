@extends('layouts.app')

@section('title', 'Fund Transfers')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Fund Transfers</h1>
            <p class="text-muted small mb-0">Atomic transfers between cash drawers, bank accounts, and digital wallets</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
            <a href="{{ route('finance.transfers.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-arrow-left-right me-1"></i> New Transfer
            </a>
        </div>
    </div>

    <!-- FILTER -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.transfers.index') }}" class="row g-2">
                <div class="col-12 col-md-4">
                    <select name="account_id" class="form-select">
                        <option value="">All Involved Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                                {{ $acc->name }} ({{ number_format($acc->current_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="Date From">
                </div>
                <div class="col-6 col-md-3">
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" title="Date To">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('finance.transfers.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- TRANSFERS TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Transfer #</th>
                        <th>Date</th>
                        <th>Source Account (Outflow)</th>
                        <th>Destination Account (Inflow)</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Fee</th>
                        <th>Initiated By</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transfers as $trf)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">
                                <a href="{{ route('finance.transfers.show', $trf) }}" class="text-decoration-none">
                                    {{ $trf->transfer_number }}
                                </a>
                            </td>
                            <td class="small text-muted">
                                {{ $trf->transfer_date ? $trf->transfer_date->format('Y-m-d') : 'N/A' }}
                            </td>
                            <td>
                                <span class="fw-semibold text-danger"><i class="bi bi-dash-circle me-1"></i>{{ $trf->fromAccount->name }}</span>
                            </td>
                            <td>
                                <span class="fw-semibold text-success"><i class="bi bi-plus-circle me-1"></i>{{ $trf->toAccount->name }}</span>
                            </td>
                            <td class="text-end font-monospace fw-bold text-body">
                                {{ number_format($trf->amount, 2) }}
                            </td>
                            <td class="text-end font-monospace small text-muted">
                                {{ number_format($trf->transfer_fee, 2) }}
                            </td>
                            <td class="small text-muted">
                                {{ $trf->creator?->name ?? 'System' }}
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('finance.transfers.show', $trf) }}" class="btn btn-sm btn-outline-primary" title="View Voucher">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                No fund transfers recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transfers->hasPages())
            <div class="card-footer bg-body border-0 py-3">
                {{ $transfers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
