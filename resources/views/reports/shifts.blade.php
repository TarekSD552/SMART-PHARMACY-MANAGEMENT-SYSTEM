@extends('layouts.app')

@section('title', 'Cash Register Shift Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Cash Register Shift Reconciliation</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Till Reconciliation</span>
            </div>
            <p class="text-muted small mb-0">
                Audited cash shift reconciliations, opening/closing till counts, expected balances, and cash variances.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('cash-register') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-cash me-1"></i> Cash Registers Hub
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Closed Shifts</span>
                <span class="fs-5 fw-bold text-body">{{ $report['summary']['total_shifts'] }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Opening Float</span>
                <span class="fs-5 fw-bold text-body">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_opening_cash'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Closing Actual</span>
                <span class="fs-5 fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_closing_cash'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-{{ $report['summary']['total_variance'] < 0 ? 'danger' : 'success' }}">
                <span class="text-muted small d-block mb-1">Net Cash Variance</span>
                <span class="fs-5 fw-bold {{ $report['summary']['total_variance'] < 0 ? 'text-danger' : 'text-success' }}">
                    {{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_variance'], 2) }}
                </span>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-door-open text-primary"></i> Shift Reconciliations
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Shift No</th>
                        <th>Cashier</th>
                        <th>Opened At</th>
                        <th>Closed At</th>
                        <th class="text-end">Opening Float</th>
                        <th class="text-end">Expected Cash</th>
                        <th class="text-end">Closing Actual</th>
                        <th class="text-end">Variance</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['shifts'] as $shift)
                        <tr>
                            <td class="fw-bold font-monospace text-primary">#{{ $shift->id }}</td>
                            <td class="small fw-semibold text-body">{{ $shift->user?->name ?? 'Staff' }}</td>
                            <td class="small text-muted">{{ $shift->opened_at?->format('M d, H:i') ?? '—' }}</td>
                            <td class="small text-muted">{{ $shift->closed_at?->format('M d, H:i') ?? 'Active' }}</td>
                            <td class="text-end font-monospace">{{ Setting::get('currency_symbol', '$') }}{{ number_format($shift->opening_balance, 2) }}</td>
                            <td class="text-end font-monospace text-body">{{ Setting::get('currency_symbol', '$') }}{{ number_format($shift->expected_cash, 2) }}</td>
                            <td class="text-end font-monospace fw-semibold text-success">
                                {{ $shift->closing_balance !== null ? Setting::get('currency_symbol', '$') . number_format($shift->closing_balance, 2) : '—' }}
                            </td>
                            <td class="text-end font-monospace fw-bold {{ ($shift->difference ?? 0) < 0 ? 'text-danger' : (($shift->difference ?? 0) > 0 ? 'text-success' : 'text-muted') }}">
                                {{ $shift->difference !== null ? Setting::get('currency_symbol', '$') . number_format($shift->difference, 2) : '—' }}
                            </td>
                            <td class="text-center">
                                @php $shStatus = $shift->status->value ?? (string) $shift->status; @endphp
                                <span class="badge badge-soft-{{ $shStatus === 'closed' ? 'secondary' : 'success' }}">
                                    {{ ucfirst($shStatus) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No cash shift reconciliations logged for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
