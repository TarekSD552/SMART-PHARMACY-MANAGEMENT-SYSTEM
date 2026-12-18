@extends('layouts.app')

@section('title', 'Smart Analytics & Forecasting')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Smart Analytics &amp; Forecasting</h1>
                <span class="badge bg-purple-subtle text-purple border border-purple-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Decision Support Engine</span>
            </div>
            <p class="text-muted small mb-0">
                Explainable sales projections, velocity-based replenishment triggers, and pharmaceutical expiry risk analysis.
            </p>
        </div>

        <!-- Period Filter -->
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form method="GET" action="{{ route('analytics') }}" class="d-flex align-items-center gap-2">
                <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="7_days" {{ $period === '7_days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="30_days" {{ $period === '30_days' ? 'selected' : '' }}>Last 30 Days</option>
                    <option value="90_days" {{ $period === '90_days' ? 'selected' : '' }}>Last 90 Days</option>
                    <option value="6_months" {{ $period === '6_months' ? 'selected' : '' }}>Last 6 Months</option>
                    <option value="12_months" {{ $period === '12_months' ? 'selected' : '' }}>Last 12 Months</option>
                </select>
            </form>
            <a href="{{ route('reports') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-file-earmark-bar-graph me-1"></i> Reports Center
            </a>
        </div>
    </div>

    <!-- 8 MULTI-COLOR ANALYTICS CARDS (Requirements 94, 95, 96) -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Sales Trend (Cyan/Blue) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-sales p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Sales Velocity</span>
                    <i class="bi bi-graph-up text-primary fs-4"></i>
                </div>
                <div class="stat-value">{{ Setting::get('currency_symbol', '$') }}{{ number_format($salesTrend['current_revenue'], 2) }}</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="badge badge-soft-{{ $salesTrend['revenue_growth_percent'] >= 0 ? 'success' : 'danger' }}">
                        {{ $salesTrend['revenue_growth_percent'] >= 0 ? '+' : '' }}{{ $salesTrend['revenue_growth_percent'] }}% growth
                    </span>
                    <span class="text-muted small">{{ $salesTrend['current_orders'] }} orders</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Demand Velocity (Purple) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-customers p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Fast Moving Items</span>
                    <i class="bi bi-lightning-charge text-purple fs-4"></i>
                </div>
                <div class="stat-value text-purple">{{ $demandAnalysis['fast_count'] }} Medicines</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="badge badge-soft-purple">&ge; 30 units/mo</span>
                    <span class="text-muted small">{{ $demandAnalysis['slow_count'] }} slow velocity</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Stockout Risk (Orange/Red) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-low-stock p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Stockout Risk</span>
                    <i class="bi bi-exclamation-octagon text-danger fs-4"></i>
                </div>
                <div class="stat-value text-danger">{{ $demandAnalysis['stockout_risk_count'] }} At Risk</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="badge badge-soft-danger">&le; 7 days stock</span>
                    <span class="text-muted small">Immediate replenish</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Reorder Recommendations (Blue/Teal) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-purchase p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Reorder Suggestions</span>
                    <i class="bi bi-cart-plus text-teal fs-4"></i>
                </div>
                <div class="stat-value text-teal">{{ $reorderRecs['total_recommendations'] }} PO Actions</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="badge badge-soft-warning">{{ $reorderRecs['critical_count'] }} Critical</span>
                    <span class="text-muted small">Buffer considered</span>
                </div>
            </div>
        </div>

        <!-- Card 5: Expiry Risk (Amber/Red) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-near-expiry p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Expiry Value at Risk</span>
                    <i class="bi bi-hourglass-split text-warning fs-4"></i>
                </div>
                <div class="stat-value text-warning">{{ Setting::get('currency_symbol', '$') }}{{ number_format($expiryRisk['total_cost_at_risk'], 2) }}</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="badge badge-soft-warning">{{ $expiryRisk['total_batches_at_risk'] }} Batches</span>
                    <span class="text-muted small">Buy price basis</span>
                </div>
            </div>
        </div>

        <!-- Card 6: Profitability (Emerald - Strict RBAC) -->
        <div class="col-12 col-sm-6 col-xl-3">
            @if($canProfit && $profitability)
                <div class="pharmacy-card stat-card card-color-profit p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="stat-title">Overall Gross Margin</span>
                        <i class="bi bi-pie-chart text-success fs-4"></i>
                    </div>
                    <div class="stat-value text-success">{{ $profitability['overall_margin_percent'] }}%</div>
                    <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                        <span class="badge badge-soft-success">{{ Setting::get('currency_symbol', '$') }}{{ number_format($profitability['total_gross_profit'], 2) }}</span>
                        <span class="text-muted small">Historical COGS</span>
                    </div>
                </div>
            @else
                <div class="pharmacy-card stat-card p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="stat-title text-muted">Profitability</span>
                        <i class="bi bi-shield-lock text-muted fs-4"></i>
                    </div>
                    <div class="stat-value text-muted fs-6">Restricted</div>
                    <div class="stat-footer mt-2">
                        <span class="text-muted small">Requires <code>profit.view</code> permission</span>
                    </div>
                </div>
            @endif
        </div>

        <!-- Card 7: Forecast Horizon (Violet/Cyan) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-stock p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">7-Day Projected Sales</span>
                    <i class="bi bi-stars text-primary fs-4"></i>
                </div>
                @if($salesForecast['status'] === 'success')
                    <div class="stat-value text-primary">{{ Setting::get('currency_symbol', '$') }}{{ number_format($salesForecast['projected_total'], 2) }}</div>
                    <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                        <span class="badge badge-soft-info">{{ $salesForecast['trend_direction'] }}</span>
                        <span class="text-muted small">Estimated</span>
                    </div>
                @else
                    <div class="fs-6 text-muted mt-2">Insufficient Data</div>
                    <div class="stat-footer mt-2 text-muted small">&ge; 3 sales days needed</div>
                @endif
            </div>
        </div>

        <!-- Card 8: Procurement Ratio (Indigo) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="pharmacy-card stat-card card-color-suppliers p-3">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="stat-title">Procurement Outlay</span>
                    <i class="bi bi-truck text-indigo fs-4"></i>
                </div>
                <div class="stat-value text-indigo">{{ Setting::get('currency_symbol', '$') }}{{ number_format($procurementTrend['total_procurement'], 2) }}</div>
                <div class="stat-footer mt-2 d-flex justify-content-between align-items-center">
                    <span class="badge badge-soft-secondary">{{ $procurementTrend['period'] }}</span>
                    <span class="text-muted small">Vendor spend</span>
                </div>
            </div>
        </div>
    </div>

    <!-- CHARTS ROW: Sales Trend vs Procurement Cashflow & Deterministic Projection -->
    <div class="row g-3 mb-4">
        <!-- Chart 1: Sales vs Procurement Trend -->
        <div class="col-12 col-xl-7">
            <div class="pharmacy-card h-100">
                <div class="card-header-clean">
                    <div>
                        <div class="card-title-clean">
                            <i class="bi bi-graph-up text-primary"></i> Daily Sales &amp; Procurement Trend
                        </div>
                        <span class="text-muted small">Historical daily sales turnover vs procurement spend</span>
                    </div>
                </div>
                <div class="p-3 p-md-4">
                    <div style="height: 320px; position: relative;">
                        <canvas id="analyticsTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart 2: 7-Day Deterministic Sales Forecast -->
        <div class="col-12 col-xl-5">
            <div class="pharmacy-card h-100">
                <div class="card-header-clean">
                    <div>
                        <div class="card-title-clean">
                            <i class="bi bi-stars text-purple"></i> 7-Day Projected Sales (Forecast)
                        </div>
                        <span class="text-muted small">Weighted moving average &amp; trend projection</span>
                    </div>
                    <span class="badge bg-purple-subtle text-purple border border-purple-subtle rounded-pill px-3 py-1">Estimated</span>
                </div>
                <div class="p-3 p-md-4">
                    @if($salesForecast['status'] === 'success')
                        <div style="height: 250px; position: relative;">
                            <canvas id="forecastChart"></canvas>
                        </div>
                        <div class="alert alert-secondary py-2 small mb-0 mt-3">
                            <i class="bi bi-info-circle me-1"></i> {{ $salesForecast['explanation'] }} (Confidence: <strong>{{ $salesForecast['confidence'] }}</strong>)
                        </div>
                    @else
                        <div class="d-flex flex-column align-items-center justify-content-center text-center py-5" style="height: 280px;">
                            <i class="bi bi-bar-chart text-muted fs-1 mb-2 opacity-50"></i>
                            <h6 class="fw-bold text-body">Insufficient Historical Data</h6>
                            <p class="text-muted small mb-0">{{ $salesForecast['message'] }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- REORDER RECOMMENDATIONS TABLE (DECISION SUPPORT ONLY - NEVER AUTOMATIC) -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="table-container-3d">
                <div class="card-header-clean d-flex justify-content-between align-items-center">
                    <div>
                        <div class="card-title-clean text-primary">
                            <i class="bi bi-lightbulb-fill text-warning"></i> Decision-Support Reorder Recommendations
                        </div>
                        <span class="text-muted small">Calculated from sellable inventory, lead-time buffer (5d), safety buffer (7d), and average daily demand. Purchases require authorization.</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine &amp; Generic</th>
                                <th class="text-center">Urgency</th>
                                <th class="text-end">Sellable Stock</th>
                                <th class="text-end">Incoming PO</th>
                                <th class="text-end">Daily Run Rate</th>
                                <th class="text-end">Est. Days Remaining</th>
                                <th class="text-end">Suggested Reorder</th>
                                <th>Primary Supplier</th>
                                <th class="text-end">Est. Total Cost</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reorderRecs['items'] as $rec)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $rec['name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $rec['generic'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-soft-{{ $rec['urgency'] === 'CRITICAL' ? 'danger' : ($rec['urgency'] === 'HIGH' ? 'warning' : 'info') }} px-2 py-1">
                                            {{ $rec['urgency'] }}
                                        </span>
                                    </td>
                                    <td class="text-end font-monospace fw-bold {{ $rec['current_stock'] <= 0 ? 'text-danger' : 'text-body' }}">{{ $rec['current_stock'] }}</td>
                                    <td class="text-end font-monospace text-muted">{{ $rec['pending_incoming'] > 0 ? '+' . $rec['pending_incoming'] : '0' }}</td>
                                    <td class="text-end font-monospace text-muted">{{ $rec['avg_daily_demand'] }}/d</td>
                                    <td class="text-end font-monospace fw-bold {{ ($rec['days_of_stock'] !== null && $rec['days_of_stock'] <= 3) ? 'text-danger' : 'text-body' }}">
                                        {{ $rec['days_of_stock'] !== null ? $rec['days_of_stock'] . 'd' : '—' }}
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-success fs-6">{{ $rec['suggested_quantity'] }} units</td>
                                    <td class="small text-muted">{{ $rec['primary_supplier'] }}</td>
                                    <td class="text-end font-monospace fw-semibold">{{ Setting::get('currency_symbol', '$') }}{{ number_format($rec['estimated_total_cost'], 2) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('purchases.create', ['medicine_id' => $rec['medicine_id'], 'quantity' => $rec['suggested_quantity']]) }}" class="btn btn-sm btn-pharmacy-primary py-1 px-3">
                                            Initiate PO
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <i class="bi bi-shield-check text-success fs-2 d-block mb-2"></i>
                                        All stocks meet lead-time safety thresholds. No reorder recommendations currently needed.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- EXPIRY RISK & VELOCITY ANALYSIS -->
    <div class="row g-3">
        <!-- Expiry Risk Detail -->
        <div class="col-12 col-xl-6">
            <div class="table-container-3d h-100">
                <div class="card-header-clean">
                    <div class="card-title-clean text-warning">
                        <i class="bi bi-hourglass-split"></i> Expiry Risk Analytics (FEFO Depletion vs Shelf Life)
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Batch / Medicine</th>
                                <th>Expiry</th>
                                <th class="text-center">Risk Level</th>
                                <th class="text-end">Units Remaining</th>
                                <th class="text-end">Cost at Risk</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(array_slice($expiryRisk['items'], 0, 6) as $exp)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $exp['medicine_name'] }}</div>
                                        <span class="badge badge-soft-secondary font-monospace" style="font-size: 0.7rem;">{{ $exp['batch_number'] }}</span>
                                    </td>
                                    <td class="small">
                                        <div>{{ $exp['expiry_date'] }}</div>
                                        <div class="text-danger small" style="font-size: 0.72rem;">{{ $exp['days_remaining'] }}d left</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-soft-{{ $exp['risk_level'] === 'CRITICAL' ? 'danger' : ($exp['risk_level'] === 'HIGH' ? 'warning' : 'secondary') }}">
                                            {{ $exp['risk_level'] }}
                                        </span>
                                    </td>
                                    <td class="text-end font-monospace">{{ $exp['current_stock'] }}</td>
                                    <td class="text-end font-monospace fw-bold text-danger">{{ Setting::get('currency_symbol', '$') }}{{ number_format($exp['value_at_risk'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No batches at risk of expiring before depletion.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Fast / Slow Velocity Breakdown -->
        <div class="col-12 col-xl-6">
            <div class="table-container-3d h-100">
                <div class="card-header-clean">
                    <div class="card-title-clean text-purple">
                        <i class="bi bi-speedometer2"></i> Sales Velocity Categorization (30 Days)
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th class="text-center">Velocity Class</th>
                                <th class="text-end">Units Sold</th>
                                <th class="text-end">Daily Run Rate</th>
                                <th class="text-end">Stockout Risk</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(array_slice($demandAnalysis['items'], 0, 6) as $d)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $d['name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $d['category'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-soft-{{ $d['velocity_class'] === 'fast' ? 'purple' : ($d['velocity_class'] === 'moderate' ? 'info' : 'secondary') }}">
                                            {{ $d['velocity_badge'] }}
                                        </span>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-body">{{ $d['units_sold'] }}</td>
                                    <td class="text-end font-monospace text-muted">{{ $d['avg_daily_demand'] }}/d</td>
                                    <td class="text-end">
                                        <span class="badge badge-soft-{{ $d['stockout_risk'] === 'CRITICAL' ? 'danger' : ($d['stockout_risk'] === 'HIGH' ? 'warning' : 'success') }}">
                                            {{ $d['stockout_risk'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No velocity analysis available.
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. SALES VS PROCUREMENT TIMELINE CHART
    const trendCtx = document.getElementById('analyticsTrendChart')?.getContext('2d');
    if (trendCtx) {
        const trendData = {!! json_encode($procurementTrend['timeline']) !!};
        const labels = trendData.map(item => item.label);
        const salesRevenue = trendData.map(item => item.sales_revenue);
        const procurementSpend = trendData.map(item => item.procurement_spend);

        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Sales Revenue ({{ Setting::get('currency_symbol', '$') }})',
                        data: salesRevenue,
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(2, 132, 199, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointRadius: 3,
                    },
                    {
                        label: 'Procurement Spend ({{ Setting::get('currency_symbol', '$') }})',
                        data: procurementSpend,
                        borderColor: '#10b981',
                        backgroundColor: 'transparent',
                        borderDash: [5, 5],
                        borderWidth: 2,
                        pointRadius: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) { return ' ' + ctx.dataset.label + ': ' + '{{ Setting::get('currency_symbol', '$') }}' + ctx.raw.toLocaleString(); }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        ticks: {
                            callback: function(val) { return '{{ Setting::get('currency_symbol', '$') }}' + val; }
                        }
                    }
                }
            }
        });
    }

    // 2. FORECAST PROJECTION CHART
    @if($salesForecast['status'] === 'success')
    const forecastCtx = document.getElementById('forecastChart')?.getContext('2d');
    if (forecastCtx) {
        const forecastPoints = {!! json_encode($salesForecast['forecast_points']) !!};
        const forecastLabels = forecastPoints.map(p => p.label);
        const forecastValues = forecastPoints.map(p => p.projected_revenue);

        new Chart(forecastCtx, {
            type: 'bar',
            data: {
                labels: forecastLabels,
                datasets: [{
                    label: 'Projected Sales ({{ Setting::get('currency_symbol', '$') }})',
                    data: forecastValues,
                    backgroundColor: 'rgba(139, 92, 246, 0.75)',
                    borderRadius: 8,
                    barPercentage: 0.6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) { return ' Estimated: {{ Setting::get('currency_symbol', '$') }}' + ctx.raw.toLocaleString(); }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        ticks: {
                            callback: function(val) { return '{{ Setting::get('currency_symbol', '$') }}' + val; }
                        }
                    }
                }
            }
        });
    }
    @endif
});
</script>
@endpush
