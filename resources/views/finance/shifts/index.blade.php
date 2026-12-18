@extends('layouts.app')

@section('title', 'Cashier Shift History')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Cashier Shift History</h1>
            <p class="text-muted small mb-0">Audit session logs, physical cash count reconciliations, and shortage/excess variances</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.registers.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-display me-1"></i> Terminals
            </a>
            <a href="{{ route('finance.shifts.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-unlock me-1"></i> Open Shift
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('finance.shifts.index') }}" class="row g-2">
                <div class="col-6 col-md-3">
                    <select name="cash_register_id" class="form-select">
                        <option value="">All Registers</option>
                        @foreach($registers as $r)
                            <option value="{{ $r->id }}" {{ request('cash_register_id') == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open (Active)</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-6 col-md-2">
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('finance.shifts.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLE -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Shift #</th>
                        <th>Terminal</th>
                        <th>Cashier</th>
                        <th>Opening Time</th>
                        <th>Closing Time</th>
                        <th class="text-end">Opening Cash</th>
                        <th class="text-end">Expected Cash</th>
                        <th class="text-end">Actual Counted</th>
                        <th class="text-end">Variance</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($shifts as $s)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">
                                <a href="{{ route('finance.shifts.show', $s) }}" class="text-decoration-none">
                                    #{{ $s->id }}
                                </a>
                            </td>
                            <td>{{ $s->register->name }}</td>
                            <td>{{ $s->cashier->name }}</td>
                            <td class="small text-muted">{{ $s->opening_time->format('Y-m-d H:i') }}</td>
                            <td class="small text-muted">{{ $s->closing_time ? $s->closing_time->format('Y-m-d H:i') : 'Active' }}</td>
                            <td class="text-end font-monospace small">{{ number_format($s->opening_balance, 2) }}</td>
                            <td class="text-end font-monospace small text-primary">{{ $s->expected_closing_balance !== null ? number_format($s->expected_closing_balance, 2) : '-' }}</td>
                            <td class="text-end font-monospace small text-success">{{ $s->actual_closing_balance !== null ? number_format($s->actual_closing_balance, 2) : '-' }}</td>
                            <td class="text-end font-monospace fw-bold">
                                @if($s->difference === null)
                                    <span class="badge bg-warning text-dark">Open</span>
                                @elseif((float)$s->difference === 0.0)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Balanced (0.00)</span>
                                @elseif((float)$s->difference > 0)
                                    <span class="badge bg-info-subtle text-info border border-info-subtle">+{{ number_format($s->difference, 2) }} Excess</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ number_format($s->difference, 2) }} Shortage</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('finance.shifts.show', $s) }}" class="btn btn-sm btn-outline-primary" title="View Shift">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">No cashier shifts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($shifts->hasPages())
            <div class="card-footer bg-body border-0 py-3">
                {{ $shifts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
