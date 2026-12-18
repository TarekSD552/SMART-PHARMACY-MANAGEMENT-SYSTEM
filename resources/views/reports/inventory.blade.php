@extends('layouts.app')

@section('title', 'Inventory & Stock Valuation Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Stock Valuation &amp; Inventory Report</h1>
                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Batch Cost Basis</span>
            </div>
            <p class="text-muted small mb-0">
                Pharmaceutical inventory assets valued at historical batch purchase cost vs potential retail selling value.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> Export CSV
            </a>
            <a href="{{ request()->fullUrlWithQuery(['print' => '1']) }}" target="_blank" class="btn btn-pharmacy-secondary">
                <i class="bi bi-printer text-primary me-1"></i> Print Valuation
            </a>
            <a href="{{ route('reports.low-stock') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-exclamation-triangle text-danger me-1"></i> Shortage Alerts
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Medicines</span>
                <span class="fs-5 fw-bold text-body">{{ number_format($report['summary']['total_medicines']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Stock (Units)</span>
                <span class="fs-5 fw-bold text-body">{{ number_format($report['summary']['total_quantity']) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-info">
                <span class="text-muted small d-block mb-1">Stock Cost Value (Acquisition)</span>
                <span class="fs-5 fw-bold text-info">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_cost_value'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-primary">
                <span class="text-muted small d-block mb-1">Potential Retail Value</span>
                <span class="fs-5 fw-bold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['total_retail_value'], 2) }}</span>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Potential Gross Margin</span>
                @if($canProfit)
                    <span class="fs-5 fw-bold text-success">{{ $report['summary']['potential_margin_percent'] }}%</span>
                @else
                    <span class="badge badge-soft-secondary">Restricted</span>
                @endif
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-box-seam text-info"></i> Inventory Valuation by Medicine
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Category</th>
                        <th class="text-center">Active Batches</th>
                        <th class="text-end">Current Stock</th>
                        <th class="text-end">Cost Valuation</th>
                        <th class="text-end">Retail Valuation</th>
                        @if($canProfit)
                            <th class="text-end">Potential Profit</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['items'] as $item)
                        <tr>
                            <td>
                                <div class="fw-bold text-body">{{ $item['medicine_name'] }}</div>
                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $item['generic'] }}</div>
                            </td>
                            <td><span class="category-pill">{{ $item['category'] }}</span></td>
                            <td class="text-center">
                                <span class="badge badge-soft-secondary">{{ $item['batch_count'] }}</span>
                            </td>
                            <td class="text-end font-monospace fw-semibold">{{ number_format($item['total_stock']) }}</td>
                            <td class="text-end font-monospace fw-semibold text-info">{{ Setting::get('currency_symbol', '$') }}{{ number_format($item['cost_value'], 2) }}</td>
                            <td class="text-end font-monospace fw-semibold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($item['retail_value'], 2) }}</td>
                            @if($canProfit)
                                <td class="text-end font-monospace text-success fw-bold">{{ Setting::get('currency_symbol', '$') }}{{ number_format($item['potential_profit'], 2) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canProfit ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                No medicines found in inventory catalog.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
