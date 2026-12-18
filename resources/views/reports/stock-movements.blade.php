@extends('layouts.app')

@section('title', 'Stock Movement Ledger Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Stock Movement Ledger Report</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Complete audit ledger of physical inventory movements: purchases, POS sales, returns, adjustments, counts, and recalls.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
            </a>
            <a href="{{ route('inventory') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-boxes me-1"></i> Inventory Manager
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="pharmacy-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('reports.stock-movements') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">Period Preset</label>
                <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="today" {{ ($filters['period'] ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="last_7_days" {{ ($filters['period'] ?? 'last_7_days') === 'last_7_days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="this_month" {{ ($filters['period'] ?? '') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="last_30_days" {{ ($filters['period'] ?? '') === 'last_30_days' ? 'selected' : '' }}>Last 30 Days</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-3">
                <label class="form-label small text-muted mb-1">Filter Medicine</label>
                <select name="medicine_id" class="form-select form-select-sm">
                    <option value="">All Medicines</option>
                    @foreach($medicines as $m)
                        <option value="{{ $m->id }}" {{ ($filters['medicine_id'] ?? '') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">Movement Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="purchase_receive" {{ ($filters['type'] ?? '') === 'purchase_receive' ? 'selected' : '' }}>Purchase Receive</option>
                    <option value="sale" {{ ($filters['type'] ?? '') === 'sale' ? 'selected' : '' }}>POS Sale</option>
                    <option value="sale_return" {{ ($filters['type'] ?? '') === 'sale_return' ? 'selected' : '' }}>Sale Return</option>
                    <option value="purchase_return" {{ ($filters['type'] ?? '') === 'purchase_return' ? 'selected' : '' }}>Purchase Return</option>
                    <option value="adjustment" {{ ($filters['type'] ?? '') === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                    <option value="stock_count" {{ ($filters['type'] ?? '') === 'stock_count' ? 'selected' : '' }}>Stock Count</option>
                    <option value="recall" {{ ($filters['type'] ?? '') === 'recall' ? 'selected' : '' }}>Recall Quarantine</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-3">
                <label class="form-label small text-muted mb-1">Batch Number</label>
                <input type="text" name="batch_number" class="form-control form-control-sm" placeholder="e.g. BATCH-1234" value="{{ $filters['batch_number'] ?? '' }}">
            </div>
            <div class="col-12 col-md-3 col-lg-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('reports.stock-movements') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-journal-arrow-down text-primary"></i> Stock Movement Transactions ({{ $report['movements']->total() }} Records)
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Medicine</th>
                        <th>Batch</th>
                        <th>Movement Type</th>
                        <th>Reference / Doc</th>
                        <th class="text-end">Qty In</th>
                        <th class="text-end">Qty Out</th>
                        <th class="text-end">Balance After</th>
                        <th>Logged By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['movements'] as $m)
                        <tr>
                            <td class="small text-muted">{{ $m->created_at?->format('M d, Y H:i') ?? '—' }}</td>
                            <td>
                                <div class="fw-bold text-body">{{ $m->medicine?->name ?? '—' }}</div>
                            </td>
                            <td><span class="badge badge-soft-secondary font-monospace">{{ $m->batch?->batch_number ?? '—' }}</span></td>
                            <td>
                                @php
                                    $badgeMap = [
                                        'purchase_receive' => 'success',
                                        'sale' => 'primary',
                                        'sale_return' => 'teal',
                                        'purchase_return' => 'danger',
                                        'adjustment' => 'warning',
                                        'stock_count' => 'info',
                                        'recall' => 'dark',
                                    ];
                                    $typeVal = $m->type->value ?? (string) $m->type;
                                    $typeColor = $badgeMap[$typeVal] ?? 'secondary';
                                @endphp
                                <span class="badge badge-soft-{{ $typeColor }}">{{ ucfirst(str_replace('_', ' ', $typeVal)) }}</span>
                            </td>
                            <td class="small font-monospace text-muted">{{ $m->reference ?? '—' }}</td>
                            <td class="text-end font-monospace text-success fw-semibold">{{ $m->quantity_in > 0 ? '+' . $m->quantity_in : '—' }}</td>
                            <td class="text-end font-monospace text-danger fw-semibold">{{ $m->quantity_out > 0 ? '-' . $m->quantity_out : '—' }}</td>
                            <td class="text-end font-monospace fw-bold text-body">{{ $m->balance_after ?? '—' }}</td>
                            <td class="small text-body">{{ $m->creator?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No stock movements found matching the active criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($report['movements']->hasPages())
            <div class="p-3 border-top">
                {{ $report['movements']->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
