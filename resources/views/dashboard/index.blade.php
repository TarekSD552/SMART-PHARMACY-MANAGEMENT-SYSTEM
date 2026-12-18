@extends('layouts.app')

@section('title', 'Executive Dashboard')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER & ACTION CONTROLS -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Executive Dashboard</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Phase 1 Live</span>
            </div>
            <p class="text-muted small mb-0">
                Real-time pharmacy performance, inventory and financial overview &bull; Dispensary Station #01
            </p>
        </div>

        <!-- Action CTAs & Quick Actions Dropdown -->
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(($pendingApprovalsCount ?? 0) > 0)
                <a href="{{ route('approvals.index') }}" class="btn btn-warning text-dark position-relative shadow-sm">
                    <i class="bi bi-shield-exclamation me-1"></i>
                    <span>Approvals</span>
                    <span class="badge bg-danger rounded-pill ms-1">{{ $pendingApprovalsCount }}</span>
                </a>
            @endif

            <a href="{{ route('pos') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-calculator"></i>
                <span>Open POS Terminal</span>
            </a>

            <a href="{{ route('lookup') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-search text-primary"></i>
                <span>Medicine Lookup</span>
            </a>

            <!-- Quick Actions Dropdown -->
            <div class="dropdown">
                <button class="btn btn-pharmacy-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-lightning-charge text-warning"></i>
                    <span>Quick Actions</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                    <li><h6 class="dropdown-header text-uppercase small">Dispensary Operations</h6></li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('pos') }}">
                            <i class="bi bi-cart-plus me-2 text-primary"></i> New POS Sale
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('medicines') }}">
                            <i class="bi bi-capsule me-2 text-info"></i> Add New Medicine
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('purchases') }}">
                            <i class="bi bi-truck me-2 text-success"></i> New Purchase Order
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('customers') }}">
                            <i class="bi bi-person-plus me-2 text-purple"></i> Add Patient / Customer
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><h6 class="dropdown-header text-uppercase small">Inventory &amp; Ledger</h6></li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('inventory') }}">
                            <i class="bi bi-sliders me-2 text-warning"></i> Stock Adjustment
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('accounts') }}">
                            <i class="bi bi-wallet2 me-2 text-danger"></i> Record Pharmacy Expense
                        </a>
                    </li>
                </ul>
            </div>

            <button type="button" class="btn btn-pharmacy-secondary px-3" onclick="window.location.reload();" title="Refresh metrics">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
    </div>

    <!-- 14 EXECUTIVE KPI METRICS GRID WITH 3D DEPTH & DYNAMIC MULTI-COLOR TRANSFORMATION -->
    <div class="row g-3 mb-4">
        @foreach($metrics as $key => $metric)
            @php
                $colorClassMap = [
                    'today_sales' => 'card-color-sales',
                    'today_purchase' => 'card-color-purchase',
                    'today_profit' => 'card-color-profit',
                    'today_expenses' => 'card-color-expenses',
                    'total_medicines' => 'card-color-medicines',
                    'total_customers' => 'card-color-customers',
                    'total_suppliers' => 'card-color-suppliers',
                    'total_stock_value' => 'card-color-stock',
                    'customer_due' => 'card-color-customer-due',
                    'supplier_due' => 'card-color-supplier-due',
                    'low_stock' => 'card-color-low-stock',
                    'out_of_stock' => 'card-color-out-of-stock',
                    'near_expiry' => 'card-color-near-expiry',
                    'expired_medicines' => 'card-color-expired',
                ];
                $colorClass = $colorClassMap[$key] ?? 'card-color-sales';

                $isHeroCard = ($key === 'today_sales');
                $isProfitCard = ($key === 'today_profit');
            @endphp

            @if($isHeroCard)
                <!-- Featured 3D Hero Card (Variant B - Dynamic Blue/Cyan -> Indigo/Purple Hover) -->
                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <div class="pharmacy-card pharmacy-card-hover card-variant-b {{ $colorClass }} stat-card">
                        <div>
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <span class="stat-title">{{ $metric['title'] }}</span>
                                <div class="icon-box-3d">
                                    <i class="bi {{ $metric['icon'] }}"></i>
                                </div>
                            </div>
                            <div class="stat-value">{{ $metric['value'] }}</div>

                            <!-- Circular Progress Meter -->
                            <div class="hero-gauge-wrap">
                                <div class="hero-gauge-circle">
                                    <div class="hero-gauge-inner">74%</div>
                                </div>
                                <div class="small lh-sm">
                                    <div class="fw-bold">Daily Goal Target</div>
                                    <div class="opacity-75" style="font-size: 0.72rem;">$6,500.00 projected</div>
                                </div>
                            </div>
                        </div>

                        <div class="stat-footer">
                            <span class="badge bg-white text-primary fw-bold px-2 py-1 rounded-pill">
                                <i class="bi bi-arrow-up-right me-1"></i> {{ $metric['change'] }}
                            </span>
                            <span class="text-truncate ms-1" style="font-size: 0.74rem;">{{ $metric['description'] }}</span>
                        </div>
                    </div>
                </div>
            @elseif($isProfitCard)
                <!-- Featured Profit Card (Variant B - Dynamic Emerald/Green -> Teal/Cyan Hover) -->
                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <div class="pharmacy-card pharmacy-card-hover card-variant-b {{ $colorClass }} stat-card">
                        <div>
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <span class="stat-title">{{ $metric['title'] }}</span>
                                <div class="icon-box-3d">
                                    <i class="bi {{ $metric['icon'] }}"></i>
                                </div>
                            </div>
                            <div class="stat-value">{{ $metric['value'] }}</div>

                            <div class="d-flex align-items-center gap-2 my-2 py-1">
                                <span class="badge bg-white text-success fw-bold px-2 py-1 rounded-pill" style="font-size: 0.75rem;">
                                    <i class="bi bi-arrow-up me-1"></i> {{ $metric['change'] }}
                                </span>
                                <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-2 py-1" style="font-size: 0.7rem;">High Margin</span>
                            </div>
                        </div>

                        <div class="stat-footer">
                            <span class="text-truncate" style="font-size: 0.74rem;">{{ $metric['description'] }}</span>
                        </div>
                    </div>
                </div>
            @else
                <!-- Tactile 3D Multi-Color Soft Tint Card (Variant A - Dynamic Complementary Hover) -->
                <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                    <div class="pharmacy-card pharmacy-card-hover card-variant-a {{ $colorClass }} stat-card">
                        <!-- Corner Tactile Accent -->
                        <div class="card-3d-accent-tab"></div>

                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <div class="stat-title">{{ $metric['title'] }}</div>
                                <div class="stat-value">{{ $metric['value'] }}</div>
                            </div>
                            <div class="d-flex flex-column align-items-end gap-2">
                                <div class="icon-box-3d">
                                    <i class="bi {{ $metric['icon'] }}"></i>
                                </div>
                                <!-- Reference-style indicator pill -->
                                <span class="pill-ring-badge text-body">
                                    @if($metric['trend'] === 'up')
                                        <span class="text-success me-1">&bull;</span> {{ $metric['change'] }}
                                    @elseif($metric['trend'] === 'down')
                                        <span class="text-danger me-1">&bull;</span> {{ $metric['change'] }}
                                    @else
                                        <span class="text-warning me-1">&bull;</span> {{ $metric['change'] }}
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="stat-footer">
                            <span class="text-truncate" style="font-size: 0.74rem;">{{ $metric['description'] }}</span>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <!-- CHARTS SECTION: Sales vs Purchase & Payment Methods Distribution -->
    <div class="row g-3 mb-4">
        <!-- Chart 1: Sales vs Purchase -->
        <div class="col-12 col-xl-8">
            <div class="pharmacy-card h-100">
                <div class="card-header-clean">
                    <div>
                        <div class="card-title-clean">
                            <i class="bi bi-bar-chart-line-fill text-primary"></i> Sales vs Purchase Cashflow
                        </div>
                        <span class="text-muted small" style="font-size: 0.75rem;">Daily revenue compared against pharmaceutical procurement outlays</span>
                    </div>

                    <!-- Range Selector Pills -->
                    <div class="d-flex align-items-center gap-2">
                        <div class="chart-filter-pills d-none d-sm-flex">
                            <button type="button" class="chart-filter-btn active" data-range="7d">Last 7D</button>
                            <button type="button" class="chart-filter-btn" data-range="30d">30D</button>
                            <button type="button" class="chart-filter-btn" data-range="90d">Quarter</button>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-pharmacy-secondary p-1" data-bs-toggle="dropdown" aria-label="Chart options">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border">
                                <li><a class="dropdown-item small" href="#"><i class="bi bi-file-earmark-spreadsheet me-2"></i> Export Data CSV</a></li>
                                <li><a class="dropdown-item small" href="#"><i class="bi bi-printer me-2"></i> Print Summary</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="p-3 p-md-4">
                    <div style="height: 330px; position: relative;">
                        <canvas id="salesVsPurchaseChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart 4: Payment Methods Share -->
        <div class="col-12 col-xl-4">
            <div class="pharmacy-card h-100">
                <div class="card-header-clean">
                    <div>
                        <div class="card-title-clean">
                            <i class="bi bi-pie-chart-fill text-info"></i> Payment Tenders
                        </div>
                        <span class="text-muted small" style="font-size: 0.75rem;">Today's transaction volume breakdown</span>
                    </div>
                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1">Real-time</span>
                </div>
                <div class="p-3 p-md-4 d-flex flex-column align-items-center justify-content-between" style="min-height: 330px;">
                    <div style="height: 220px; width: 100%; position: relative;">
                        <canvas id="paymentMethodsChart"></canvas>
                    </div>
                    <!-- Detailed Breakdown Pills (Reference Style) -->
                    <div class="row w-100 text-center mt-3 g-2 small border-top pt-3">
                        @foreach(array_slice($tenderPercentages, 0, 4) as $method => $pct)
                            <div class="col border-end">
                                <span class="text-muted d-block text-truncate" style="font-size: 0.7rem;">{{ $method }}</span>
                                <span class="fw-bold text-body fs-6">{{ $pct }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CHARTS ROW 2: Gross Profit Overview & Hourly Dispensary Traffic -->
    <div class="row g-3 mb-4">
        <!-- Chart 2: Profit Overview -->
        <div class="col-12 col-lg-6">
            <div class="pharmacy-card h-100">
                <div class="card-header-clean">
                    <div>
                        <div class="card-title-clean">
                            <i class="bi bi-graph-up-arrow text-success"></i> Net Margin Trajectory
                        </div>
                        <span class="text-muted small" style="font-size: 0.75rem;">Cumulative net gross margin performance</span>
                    </div>
                    @if($canProfit)
                        <span class="badge badge-soft-success">Live P&amp;L</span>
                    @else
                        <span class="badge badge-soft-secondary">Restricted</span>
                    @endif
                </div>
                <div class="p-3 p-md-4">
                    @if($canProfit)
                        <div style="height: 270px; position: relative;">
                            <canvas id="profitOverviewChart"></canvas>
                        </div>
                    @else
                        <div class="d-flex flex-column align-items-center justify-content-center text-center py-5" style="height: 270px;">
                            <i class="bi bi-shield-lock text-muted fs-1 mb-2"></i>
                            <h6 class="fw-bold text-body">Financial Data Restricted</h6>
                            <p class="text-muted small mb-0">The <code>profit.view</code> permission is required to view margin trajectories.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Chart 3: Sales Trend -->
        <div class="col-12 col-lg-6">
            <div class="pharmacy-card h-100">
                <div class="card-header-clean">
                    <div>
                        <div class="card-title-clean">
                            <i class="bi bi-clock-history text-warning"></i> Dispensary Counter Traffic
                        </div>
                        <span class="text-muted small" style="font-size: 0.75rem;">Hourly prescription and counter checkout traffic</span>
                    </div>
                    <span class="badge badge-soft-warning">Peak: 17:00 - 19:00</span>
                </div>
                <div class="p-3 p-md-4">
                    <div style="height: 270px; position: relative;">
                        <canvas id="salesTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DATA TABLES ROW 1: Top Selling & Critical Low Stock -->
    <div class="row g-3 mb-4">
        <!-- Top Selling Medicines -->
        <div class="col-12 col-xl-6">
            <div class="table-container-3d h-100">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-trophy-fill text-warning"></i> Top Selling Medicines
                    </div>
                    <a href="{{ route('medicines') }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-3">
                        <span>Catalog</span> <i class="bi bi-arrow-right small"></i>
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table">
                        <thead>
                            <tr>
                                <th>Medicine &amp; Molecule</th>
                                <th>Category</th>
                                <th>Dispensed</th>
                                <th>Revenue</th>
                                <th>Stock Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topSellingMedicines as $med)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $med['name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.74rem;">{{ $med['generic'] }}</div>
                                    </td>
                                    <td><span class="category-pill">{{ $med['category'] }}</span></td>
                                    <td class="fw-semibold text-body">{{ $med['sold'] }}</td>
                                    <td class="fw-bold text-success">{{ $med['revenue'] }}</td>
                                    <td>
                                        <span class="badge badge-soft-info">{{ $med['stock'] }} in stock</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-4 d-block mb-1 opacity-50"></i>
                                        No sales recorded in the past 30 days.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Low Stock Medicines Alerts -->
        <div class="col-12 col-xl-6">
            <div class="table-container-3d h-100">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-exclamation-triangle-fill text-danger"></i> Low Stock Alerts (Reorder Triggered)
                    </div>
                    <a href="{{ route('purchases') }}" class="btn btn-sm btn-outline-danger py-1 px-3">
                        <i class="bi bi-plus-circle me-1"></i> Auto-Generate PO
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table">
                        <thead>
                            <tr>
                                <th>Drug &amp; SKU</th>
                                <th>Stock</th>
                                <th>Threshold</th>
                                <th>Primary Supplier</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockMedicines as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $item['name'] }}</div>
                                        <div class="text-muted small" style="font-size: 0.74rem;">{{ $item['sku'] }} &bull; {{ $item['category'] }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-soft-danger fs-6 fw-bold px-2 py-1">{{ $item['current_stock'] }}</span>
                                    </td>
                                    <td class="text-muted small">{{ $item['reorder_level'] }} units</td>
                                    <td class="small text-secondary">{{ $item['supplier'] }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('purchases') }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-2" style="font-size: 0.75rem;">
                                            Reorder
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-check-circle-fill text-success fs-4 d-block mb-1"></i>
                                        All inventory stocks are healthy above reorder thresholds.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- DATA TABLES ROW 2: Near Expiry, Recent Sales & Modern Activity Feed -->
    <div class="row g-3">
        <!-- Near Expiry Batches -->
        <div class="col-12 col-xl-4">
            <div class="table-container-3d h-100">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-hourglass-split text-warning"></i> Near Expiry (&lt; 60 Days)
                    </div>
                    <span class="badge badge-soft-warning">FEFO Priority</span>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table">
                        <thead>
                            <tr>
                                <th>Batch / Drug</th>
                                <th>Expiry</th>
                                <th>Rem.</th>
                                <th>Rack</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($nearExpiryMedicines as $batch)
                                <tr>
                                    <td>
                                        <div class="fw-bold small text-body">{{ $batch['name'] }}</div>
                                        <div class="text-muted small font-monospace" style="font-size: 0.72rem;">{{ $batch['batch'] }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-soft-warning">{{ $batch['expiry'] }}</span>
                                        <div class="text-danger fw-semibold mt-1" style="font-size: 0.7rem;">{{ $batch['days_left'] }} days</div>
                                    </td>
                                    <td class="small fw-semibold text-body">{{ $batch['quantity'] }} pcs</td>
                                    <td class="small text-muted">{{ $batch['shelf'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-shield-check text-success fs-4 d-block mb-1"></i>
                                        No batches nearing expiry within alert window.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Sales Invoices -->
        <div class="col-12 col-xl-5">
            <div class="table-container-3d h-100">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-receipt-cutoff text-primary"></i> Recent Dispensary Receipts
                    </div>
                    <a href="{{ route('invoices') }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-3">
                        <span>All</span> <i class="bi bi-arrow-right small"></i>
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Patient / Customer</th>
                                <th>Tender</th>
                                <th>Amount</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSales as $sale)
                                <tr>
                                    <td class="fw-bold small text-primary font-monospace">{{ $sale['invoice_no'] }}</td>
                                    <td class="small text-body">{{ $sale['customer'] }}</td>
                                    <td>
                                        <span class="badge badge-soft-secondary">{{ $sale['method'] }}</span>
                                    </td>
                                    <td class="fw-bold text-body">{{ $sale['total'] }}</td>
                                    <td class="text-muted small">{{ $sale['time'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-receipt fs-4 d-block mb-1 opacity-50"></i>
                                        No recent receipts recorded today.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modern Activity Timeline (3D Floating Card) -->
        <div class="col-12 col-xl-3">
            <div class="pharmacy-card h-100">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-clock-history text-secondary"></i> Activity Feed
                    </div>
                    <a href="{{ route('audit') }}" class="btn btn-sm btn-link text-muted p-0 text-decoration-none">
                        <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </div>
                <div class="p-3 p-md-4">
                    <div class="activity-timeline">
                        @forelse($recentActivities as $activity)
                            <div class="activity-timeline-item">
                                <div class="activity-node-icon bg-{{ $activity['color'] }} text-white">
                                    <i class="bi {{ $activity['icon'] }}"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold small text-body">{{ $activity['action'] }}</div>
                                    <div class="text-muted small mt-1" style="font-size: 0.75rem; line-height: 1.4;">{{ $activity['details'] }}</div>
                                    <div class="text-muted small mt-1 d-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                        <i class="bi bi-person"></i> <span class="fw-semibold">{{ $activity['user'] }}</span> &bull; {{ $activity['time'] }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-bell-slash fs-4 d-block mb-1 opacity-50"></i>
                                No recent activity logged.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Determine chart theme colors based on active theme
    const getChartThemeColors = () => {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            textColor: isDark ? '#94a3b8' : '#64748b',
            gridColor: isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(15, 23, 42, 0.05)',
            borderColor: isDark ? '#10192e' : '#ffffff',
            barBgPrimary: isDark ? 'rgba(56, 189, 248, 0.9)' : 'rgba(2, 132, 199, 0.9)',
            barBgSecondary: isDark ? 'rgba(13, 148, 136, 0.7)' : 'rgba(13, 148, 136, 0.6)',
        };
    };

    let themeColors = getChartThemeColors();

    // 1. SALES VS PURCHASE BAR CHART
    const salesCtx = document.getElementById('salesVsPurchaseChart')?.getContext('2d');
    let salesVsPurchaseChart = null;

    if (salesCtx) {
        salesVsPurchaseChart = new Chart(salesCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($chartDays) !!},
                datasets: [
                    {
                        label: 'Sales Revenue (' + '{{ Setting::get('currency_symbol', '$') }}' + ')',
                        data: {!! json_encode($chartSales) !!},
                        backgroundColor: themeColors.barBgPrimary,
                        borderRadius: 10,
                        barPercentage: 0.58,
                    },
                    {
                        label: 'Procurement Outflow (' + '{{ Setting::get('currency_symbol', '$') }}' + ')',
                        data: {!! json_encode($chartPurchases) !!},
                        backgroundColor: themeColors.barBgSecondary,
                        borderRadius: 10,
                        barPercentage: 0.58,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: themeColors.textColor,
                            boxWidth: 12,
                            boxHeight: 12,
                            borderRadius: 4,
                            useBorderRadius: true,
                            font: { family: "'Plus Jakarta Sans', sans-serif", weight: '600', size: 12 }
                        }
                    },
                    tooltip: {
                        padding: 12,
                        cornerRadius: 12,
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleFont: { family: "'Plus Jakarta Sans', sans-serif", weight: '700' },
                        bodyFont: { family: "'Plus Jakarta Sans', sans-serif" }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: themeColors.textColor, font: { family: "'Plus Jakarta Sans', sans-serif", weight: '500' } }
                    },
                    y: {
                        grid: { color: themeColors.gridColor },
                        ticks: {
                            color: themeColors.textColor,
                            callback: function(val) { return '$' + val; },
                            font: { family: "'Plus Jakarta Sans', sans-serif", weight: '500' }
                        }
                    }
                }
            }
        });
    }

    // 2. PAYMENT METHODS DOUGHNUT CHART
    const paymentCtx = document.getElementById('paymentMethodsChart')?.getContext('2d');
    let paymentMethodsChart = null;

    if (paymentCtx) {
        paymentMethodsChart = new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($tenderLabels) !!},
                datasets: [{
                    data: {!! json_encode($tenderData) !!},
                    backgroundColor: [
                        '#0284c7', // Cash - Blue
                        '#10b981', // Card - Emerald
                        '#f59e0b', // Insurance - Amber
                        '#8b5cf6', // Mobile Pay - Purple
                        '#ec4899', // Other - Pink
                    ],
                    borderWidth: 4,
                    borderColor: themeColors.borderColor
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '74%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) { return ' ' + context.label + ': ' + context.raw + '%'; }
                        }
                    }
                }
            }
        });
    }

    // 3. NET MARGIN AREA GRADIENT CHART
    const profitCtx = document.getElementById('profitOverviewChart')?.getContext('2d');
    let profitOverviewChart = null;

    if (profitCtx) {
        const gradient = profitCtx.createLinearGradient(0, 0, 0, 250);
        gradient.addColorStop(0, 'rgba(16, 185, 129, 0.35)');
        gradient.addColorStop(1, 'rgba(16, 185, 129, 0.01)');

        profitOverviewChart = new Chart(profitCtx, {
            type: 'line',
            data: {
                labels: ['Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep (Est)'],
                datasets: [{
                    label: 'Net Margin ($)',
                    data: [28400, 31200, 29800, 34500, 36200, 39100],
                    borderColor: '#10b981',
                    borderWidth: 3,
                    fill: true,
                    backgroundColor: gradient,
                    tension: 0.38,
                    pointBackgroundColor: '#10b981',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: {
                            label: function(context) { return ' Margin: $' + context.raw.toLocaleString(); }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: themeColors.textColor, font: { family: "'Plus Jakarta Sans', sans-serif" } }
                    },
                    y: {
                        grid: { color: themeColors.gridColor },
                        ticks: {
                            color: themeColors.textColor,
                            callback: function(val) { return '$' + (val / 1000) + 'k'; },
                            font: { family: "'Plus Jakarta Sans', sans-serif" }
                        }
                    }
                }
            }
        });
    }

    // 4. HOURLY DISPENSARY TRAFFIC CHART
    const trendCtx = document.getElementById('salesTrendChart')?.getContext('2d');
    let salesTrendChart = null;

    if (trendCtx) {
        const trendGradient = trendCtx.createLinearGradient(0, 0, 0, 250);
        trendGradient.addColorStop(0, 'rgba(245, 158, 11, 0.25)');
        trendGradient.addColorStop(1, 'rgba(245, 158, 11, 0.01)');

        salesTrendChart = new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode(array_keys($hourlyBuckets)) !!},
                datasets: [{
                    label: 'Checkouts Count',
                    data: {!! json_encode(array_values($hourlyBuckets)) !!},
                    borderColor: '#f59e0b',
                    backgroundColor: trendGradient,
                    borderWidth: 2.8,
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#f59e0b',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: themeColors.textColor, font: { family: "'Plus Jakarta Sans', sans-serif" } }
                    },
                    y: {
                        grid: { color: themeColors.gridColor },
                        ticks: { color: themeColors.textColor, font: { family: "'Plus Jakarta Sans', sans-serif" } }
                    }
                }
            }
        });
    }

    // Dynamic Chart Re-theming on Dark/Light toggle
    window.addEventListener('themeChanged', (e) => {
        themeColors = getChartThemeColors();
        const charts = [salesVsPurchaseChart, paymentMethodsChart, profitOverviewChart, salesTrendChart];
        charts.forEach(chart => {
            if (chart) {
                if (chart.options.scales) {
                    if (chart.options.scales.x) chart.options.scales.x.ticks.color = themeColors.textColor;
                    if (chart.options.scales.y) {
                        chart.options.scales.y.ticks.color = themeColors.textColor;
                        chart.options.scales.y.grid.color = themeColors.gridColor;
                    }
                }
                if (chart.options.plugins?.legend?.labels) {
                    chart.options.plugins.legend.labels.color = themeColors.textColor;
                }
                if (chart === paymentMethodsChart) {
                    chart.data.datasets[0].borderColor = themeColors.borderColor;
                }
                chart.update();
            }
        });
    });
});
</script>
@endpush
