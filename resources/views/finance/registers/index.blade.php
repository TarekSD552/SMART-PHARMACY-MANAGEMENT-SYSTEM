@extends('layouts.app')

@section('title', 'Cash Registers & Shifts')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Cash Registers &amp; Shifts</h1>
            <p class="text-muted small mb-0">POS terminals, cashier shift management, expected cash vs actual physical drawer counting</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('finance.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-speedometer2 me-1"></i> Financial Dashboard
            </a>
            <a href="{{ route('finance.shifts.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-clock-history me-1"></i> Shift History
            </a>
            <a href="{{ route('finance.registers.create') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-plus-circle me-1"></i> Add Register
            </a>
        </div>
    </div>

    <!-- MY ACTIVE SHIFT BANNER -->
    @if($activeShift && $activeShiftFinancials)
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-primary-subtle border-start border-4 border-primary p-3">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <span class="badge bg-primary text-white rounded-pill px-3 py-1 mb-2">My Active Shift #{{ $activeShift->id }}</span>
                    <h4 class="fw-bold mb-1 text-primary">{{ $activeShift->register->name }} ({{ $activeShift->register->register_code }})</h4>
                    <p class="text-muted small mb-0">
                        Opened at <strong>{{ $activeShift->opening_time->format('h:i A - M d, Y') }}</strong> &bull; Cashier: <strong>{{ Auth::user()->name }}</strong>
                    </p>
                </div>

                <div class="d-flex align-items-center gap-4 flex-wrap">
                    <div>
                        <span class="small text-muted d-block">Opening Cash</span>
                        <span class="fw-bold font-monospace fs-5">{{ number_format($activeShiftFinancials['opening_cash'], 2) }}</span>
                    </div>
                    <div>
                        <span class="small text-muted d-block">Cash Sales</span>
                        <span class="fw-bold font-monospace fs-5 text-success">+{{ number_format($activeShiftFinancials['cash_sales'], 2) }}</span>
                    </div>
                    <div>
                        <span class="small text-muted d-block">Expected Cash in Drawer</span>
                        <span class="fw-bold font-monospace fs-4 text-primary">{{ number_format($activeShiftFinancials['expected_cash'], 2) }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('finance.shifts.show', $activeShift) }}" class="btn btn-primary">
                            <i class="bi bi-eye me-1"></i> Shift Details
                        </a>
                        <a href="{{ route('finance.shifts.close-form', $activeShift) }}" class="btn btn-danger">
                            <i class="bi bi-lock me-1"></i> Close Shift
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4 mb-4 p-4 text-center bg-body">
            <div class="mb-2">
                <i class="bi bi-clock-history text-muted fs-1"></i>
            </div>
            <h5 class="fw-bold text-body">You have no active cashier shift</h5>
            <p class="text-muted small mb-3">Open a cash shift to start billing sales, track drawer movements, and balance physical cash.</p>
            <div>
                <a href="{{ route('finance.shifts.create') }}" class="btn btn-pharmacy-primary px-4 py-2">
                    <i class="bi bi-unlock me-1"></i> Open Cash Shift Now
                </a>
            </div>
        </div>
    @endif

    <!-- REGISTERS GRID -->
    <h5 class="fw-bold mb-3">Dispensary Terminals &amp; Cash Registers</h5>
    <div class="row g-3 mb-4">
        @forelse($registers as $reg)
            @php $currentActive = $reg->activeShift(); @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-body h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold mb-0 text-body">{{ $reg->name }}</h5>
                            <span class="badge bg-light text-muted border font-monospace mt-1">{{ $reg->register_code }}</span>
                        </div>
                        @if($currentActive)
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Shift Active
                            </span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border">Closed</span>
                        @endif
                    </div>

                    <div class="small text-muted mb-3">
                        <div><i class="bi bi-geo-alt me-1"></i>Location: {{ $reg->location ?: 'Main Counter' }}</div>
                        <div><i class="bi bi-person me-1"></i>Assigned: {{ $reg->assignedUser?->name ?? 'Any Cashier' }}</div>
                    </div>

                    @if($currentActive)
                        <div class="p-2 rounded-3 bg-light border small mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Cashier:</span>
                                <strong>{{ $currentActive->cashier->name }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Opened:</span>
                                <span>{{ $currentActive->opening_time->format('h:i A') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Opening Cash:</span>
                                <span class="font-monospace">{{ number_format($currentActive->opening_balance, 2) }}</span>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <a href="{{ route('finance.shifts.show', $currentActive) }}" class="btn btn-sm btn-outline-primary w-100">
                                View Active Shift &rarr;
                            </a>
                        </div>
                    @else
                        <div class="mt-auto">
                            <a href="{{ route('finance.shifts.create', ['register_id' => $reg->id]) }}" class="btn btn-sm btn-outline-success w-100">
                                <i class="bi bi-unlock me-1"></i> Open Shift on this Register
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">No cash registers configured yet.</div>
            </div>
        @endforelse
    </div>

    <!-- RECENT SHIFTS -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-body border-0 py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Recent Shift History</h5>
            <a href="{{ route('finance.shifts.index') }}" class="btn btn-sm btn-outline-primary rounded-pill">
                View All Shifts &rarr;
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="small text-uppercase">
                        <th class="ps-3">Shift #</th>
                        <th>Register</th>
                        <th>Cashier</th>
                        <th>Opened</th>
                        <th>Closed</th>
                        <th class="text-end">Opening</th>
                        <th class="text-end">Expected</th>
                        <th class="text-end">Actual</th>
                        <th class="text-end pe-3">Variance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentShifts as $s)
                        <tr>
                            <td class="ps-3 font-monospace fw-bold">
                                <a href="{{ route('finance.shifts.show', $s) }}" class="text-decoration-none">
                                    #{{ $s->id }}
                                </a>
                            </td>
                            <td>{{ $s->register->name }}</td>
                            <td>{{ $s->cashier->name }}</td>
                            <td class="small text-muted">{{ $s->opening_time->format('M d, H:i') }}</td>
                            <td class="small text-muted">{{ $s->closing_time ? $s->closing_time->format('M d, H:i') : 'Active' }}</td>
                            <td class="text-end font-monospace small">{{ number_format($s->opening_balance, 2) }}</td>
                            <td class="text-end font-monospace small text-primary">{{ $s->expected_closing_balance !== null ? number_format($s->expected_closing_balance, 2) : '-' }}</td>
                            <td class="text-end font-monospace small text-success">{{ $s->actual_closing_balance !== null ? number_format($s->actual_closing_balance, 2) : '-' }}</td>
                            <td class="text-end pe-3 font-monospace fw-bold">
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No shifts recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
