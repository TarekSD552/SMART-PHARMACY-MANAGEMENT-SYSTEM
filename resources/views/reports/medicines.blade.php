@extends('layouts.app')

@section('title', 'Medicine & Therapeutic Performance Report')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('reports') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Reports Center">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Medicine Performance &amp; Therapeutic Analysis</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">{{ $report['date_range']['label'] }}</span>
            </div>
            <p class="text-muted small mb-0">
                Detailed dispensation performance aggregated by brand, generic active molecules, therapeutic categories, and pharmaceutical manufacturers.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('lookup') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-search text-primary me-1"></i> Medicine Directory
            </a>
            <a href="{{ route('medicines') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-capsule me-1"></i> Medicines Catalog
            </a>
        </div>
    </div>

    <!-- TABS -->
    <ul class="nav nav-pills mb-3 gap-2" id="medPerformanceTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-pill px-4" id="med-tab" data-bs-toggle="pill" data-bs-target="#med-content" type="button" role="tab">
                <i class="bi bi-capsule me-1"></i> By Medicine Brand
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill px-4" id="cat-tab" data-bs-toggle="pill" data-bs-target="#cat-content" type="button" role="tab">
                <i class="bi bi-tags me-1"></i> By Category
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill px-4" id="mfr-tab" data-bs-toggle="pill" data-bs-target="#mfr-content" type="button" role="tab">
                <i class="bi bi-buildings me-1"></i> By Manufacturer
            </button>
        </li>
    </ul>

    <div class="tab-content" id="medPerformanceTabsContent">
        <!-- 1. BY MEDICINE TAB -->
        <div class="tab-pane fade show active" id="med-content" role="tabpanel">
            <div class="table-container-3d">
                <div class="card-header-clean d-flex justify-content-between align-items-center">
                    <div class="card-title-clean">
                        <i class="bi bi-bar-chart-line text-primary"></i> Brand Sales Velocity &amp; Dispensation
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine &amp; Molecule</th>
                                <th>Category</th>
                                <th class="text-end">Units Sold</th>
                                <th class="text-end">Units Returned</th>
                                <th class="text-end">Net Sold</th>
                                <th class="text-end">Gross Sales</th>
                                @if($canProfit)
                                    <th class="text-end">Historical COGS</th>
                                    <th class="text-end">Gross Profit</th>
                                @endif
                                <th class="text-end">Current Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report['items'] as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $item['name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $item['generic'] }}</div>
                                    </td>
                                    <td><span class="category-pill">{{ $item['category'] }}</span></td>
                                    <td class="text-end font-monospace">{{ number_format($item['units_sold']) }}</td>
                                    <td class="text-end font-monospace text-danger">{{ $item['units_returned'] > 0 ? '-' . number_format($item['units_returned']) : '0' }}</td>
                                    <td class="text-end font-monospace fw-bold text-body">{{ number_format($item['net_units_sold']) }}</td>
                                    <td class="text-end font-monospace fw-semibold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($item['sales_value'], 2) }}</td>
                                    @if($canProfit)
                                        <td class="text-end font-monospace text-muted">{{ Setting::get('currency_symbol', '$') }}{{ number_format($item['total_cogs'], 2) }}</td>
                                        <td class="text-end font-monospace fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($item['gross_profit'], 2) }}</td>
                                    @endif
                                    <td class="text-end font-monospace fw-semibold {{ $item['current_stock'] <= 10 ? 'text-danger' : 'text-body' }}">{{ number_format($item['current_stock']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canProfit ? 9 : 7 }}" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                        No medicine sales data found for the selected period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. BY CATEGORY TAB -->
        <div class="tab-pane fade" id="cat-content" role="tabpanel">
            <div class="table-container-3d">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-tags text-info"></i> Aggregated by Therapeutic Category
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th class="text-end">Units Sold</th>
                                <th class="text-end">Total Revenue</th>
                                @if($canProfit)
                                    <th class="text-end">Category COGS</th>
                                    <th class="text-end">Gross Profit</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report['by_category'] as $c)
                                <tr>
                                    <td class="fw-bold text-body"><span class="category-pill">{{ $c['name'] }}</span></td>
                                    <td class="text-end font-monospace fw-semibold">{{ number_format($c['units']) }}</td>
                                    <td class="text-end font-monospace fw-bold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($c['revenue'], 2) }}</td>
                                    @if($canProfit)
                                        <td class="text-end font-monospace text-muted">{{ Setting::get('currency_symbol', '$') }}{{ number_format($c['cogs'], 2) }}</td>
                                        <td class="text-end font-monospace fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($c['profit'], 2) }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canProfit ? 5 : 3 }}" class="text-center py-5 text-muted">
                                        No categorical sales data available.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. BY MANUFACTURER TAB -->
        <div class="tab-pane fade" id="mfr-content" role="tabpanel">
            <div class="table-container-3d">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-buildings text-purple"></i> Aggregated by Pharmaceutical Manufacturer
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Manufacturer</th>
                                <th class="text-end">Units Sold</th>
                                <th class="text-end">Total Revenue</th>
                                @if($canProfit)
                                    <th class="text-end">Total COGS</th>
                                    <th class="text-end">Gross Profit</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($report['by_manufacturer'] as $m)
                                <tr>
                                    <td class="fw-bold text-body">{{ $m['name'] }}</td>
                                    <td class="text-end font-monospace fw-semibold">{{ number_format($m['units']) }}</td>
                                    <td class="text-end font-monospace fw-bold text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($m['revenue'], 2) }}</td>
                                    @if($canProfit)
                                        <td class="text-end font-monospace text-muted">{{ Setting::get('currency_symbol', '$') }}{{ number_format($m['cogs'], 2) }}</td>
                                        <td class="text-end font-monospace fw-bold text-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($m['profit'], 2) }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canProfit ? 5 : 3 }}" class="text-center py-5 text-muted">
                                        No manufacturer sales data available.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
