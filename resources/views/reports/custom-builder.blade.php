@extends('layouts.app')

@section('title', 'Custom Report Builder')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Custom Report Builder</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Safe Whitelist Engine</span>
            </div>
            <p class="text-muted small mb-0">
                Generate ad-hoc customized reports safely across approved data sources, columns, and date intervals.
            </p>
        </div>
    </div>

    <!-- BUILDER CONTROL PANEL -->
    <div class="pharmacy-card p-4 mb-4 shadow-sm">
        <form method="GET" action="{{ route('reports.custom') }}" id="customReportForm">
            <input type="hidden" name="run" value="1">

            <div class="row g-3">
                <!-- Source Selector -->
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold text-body small">1. Select Data Source</label>
                    <select name="source" class="form-select" onchange="this.form.submit()">
                        <option value="sales" {{ $source === 'sales' ? 'selected' : '' }}>Dispensary Sales Invoices</option>
                        <option value="purchases" {{ $source === 'purchases' ? 'selected' : '' }}>Supplier Purchase Orders</option>
                        <option value="inventory" {{ $source === 'inventory' ? 'selected' : '' }}>Medicine Inventory &amp; Stock</option>
                        <option value="customers" {{ $source === 'customers' ? 'selected' : '' }}>Customer / Patient Accounts</option>
                        <option value="suppliers" {{ $source === 'suppliers' ? 'selected' : '' }}>Supplier Accounts</option>
                        <option value="expenses" {{ $source === 'expenses' ? 'selected' : '' }}>Operating Expenses</option>
                    </select>
                </div>

                <!-- Date Period Preset -->
                <div class="col-6 col-md-4">
                    <label class="form-label fw-bold text-body small">2. Period Preset</label>
                    <select name="period" class="form-select">
                        <option value="today" {{ request('period') === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="last_7_days" {{ request('period') === 'last_7_days' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="this_month" {{ request('period', 'this_month') === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="last_month" {{ request('period') === 'last_month' ? 'selected' : '' }}>Last Month</option>
                        <option value="this_year" {{ request('period') === 'this_year' ? 'selected' : '' }}>This Year</option>
                    </select>
                </div>

                <!-- Sort Order -->
                <div class="col-6 col-md-4">
                    <label class="form-label fw-bold text-body small">3. Sort Direction</label>
                    <select name="sort_dir" class="form-select">
                        <option value="DESC" {{ request('sort_dir', 'DESC') === 'DESC' ? 'selected' : '' }}>Descending (Latest / Highest)</option>
                        <option value="ASC" {{ request('sort_dir') === 'ASC' ? 'selected' : '' }}>Ascending (Earliest / Lowest)</option>
                    </select>
                </div>

                <!-- Whitelisted Columns Checkboxes -->
                <div class="col-12 mt-3">
                    <label class="form-label fw-bold text-body small mb-2">4. Approved Columns to Include</label>
                    <div class="p-3 bg-light rounded border d-flex flex-wrap gap-3">
                        @php
                            $availableColumns = match ($source) {
                                'sales' => ['invoice_number', 'sale_date', 'customer_name', 'subtotal', 'discount', 'tax', 'total', 'paid', 'due', 'status'],
                                'purchases' => ['purchase_number', 'purchase_date', 'supplier_name', 'total', 'paid', 'due', 'status'],
                                'inventory' => ['name', 'sku', 'category', 'generic', 'manufacturer', 'price', 'total_stock'],
                                'customers' => ['customer_code', 'name', 'phone', 'email', 'loyalty_points', 'status'],
                                'suppliers' => ['supplier_code', 'company_name', 'contact_person', 'phone', 'email', 'status'],
                                'expenses' => ['expense_number', 'expense_date', 'category', 'amount', 'status'],
                                default => ['id'],
                            };
                            $selectedCols = request('columns', $availableColumns);
                        @endphp

                        @foreach($availableColumns as $col)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="columns[]" value="{{ $col }}" id="col_{{ $col }}"
                                    {{ in_array($col, $selectedCols) ? 'checked' : '' }}>
                                <label class="form-check-label text-body small font-monospace" for="col_{{ $col }}">
                                    {{ ucwords(str_replace('_', ' ', $col)) }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="col-12 mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-play-circle me-1"></i> Generate Report
                    </button>
                    @if($reportResult)
                        <button type="submit" name="export" value="csv" class="btn btn-pharmacy-secondary">
                            <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export Result (CSV)
                        </button>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- REPORT RESULTS -->
    @if($reportResult)
        <div class="table-container-3d">
            <div class="card-header-clean d-flex justify-content-between align-items-center">
                <div class="card-title-clean">
                    <i class="bi bi-table text-primary"></i> Custom Query Results ({{ count($reportResult['rows']) }} Rows)
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                    {{ strtoupper($reportResult['source']) }} &bull; {{ $reportResult['period'] }}
                </span>
            </div>
            <div class="table-responsive">
                <table class="table pharmacy-table align-middle">
                    <thead>
                        <tr>
                            @foreach($reportResult['columns'] as $col)
                                <th>{{ ucwords(str_replace('_', ' ', $col)) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reportResult['rows'] as $row)
                            <tr>
                                @foreach($reportResult['columns'] as $col)
                                    <td class="font-monospace small">
                                        {{ $row[$col] ?? '—' }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($reportResult['columns']) }}" class="text-center py-5 text-muted">
                                    No records found matching your custom criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
