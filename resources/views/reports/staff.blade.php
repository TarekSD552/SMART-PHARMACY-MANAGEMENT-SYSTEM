@extends('layouts.app')

@section('title', 'Staff Operational Activity Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Staff &amp; Cashier Operational Activity</h1>
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Objective operational activity indicators including transactions dispensed, total sales handled, returns processed, and shifts logged.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('staff.index') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-people me-1"></i> Staff Directory
            </a>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-person-check text-secondary"></i> Operational Cashier Metrics (Objective Activity)
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Role / Designation</th>
                        <th class="text-center">Sales Handled</th>
                        <th class="text-end">Sales Value Processed</th>
                        <th class="text-center">Returns Handled</th>
                        <th class="text-center">Shifts Logged</th>
                        <th class="text-end">Net Cash Variance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['staff'] as $s)
                        <tr>
                            <td>
                                <div class="fw-bold text-body">{{ $s['name'] }}</div>
                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $s['email'] }}</div>
                            </td>
                            <td><span class="badge badge-soft-primary">{{ $s['role'] }}</span></td>
                            <td class="text-center font-monospace fw-semibold">{{ $s['sales_count'] }}</td>
                            <td class="text-end font-monospace fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($s['total_sales_value'], 2) }}</td>
                            <td class="text-center font-monospace text-muted">{{ $s['returns_count'] }}</td>
                            <td class="text-center font-monospace">{{ $s['shifts_count'] }}</td>
                            <td class="text-end font-monospace fw-semibold {{ $s['total_cash_variance'] < 0 ? 'text-danger' : 'text-body' }}">
                                {{ Setting::get('currency_symbol', '$') }}{{ number_format($s['total_cash_variance'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No staff activity records available for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
