@extends('layouts.app')

@section('title', 'Inventory Valuation Breakdown')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Inventory Valuation Breakdown</h2>
            <p class="text-muted small mb-0">Auditable valuation based on actual historical purchase costs and retail potential</p>
        </div>
    </div>

    <!-- Summary Valuation Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-primary-subtle border-start border-primary border-4">
                <span class="text-muted small">Total Inventory Cost Basis</span>
                <h3 class="fw-bold mb-0 text-primary">${{ number_format($valuation['total_cost_valuation'] ?? 0, 2) }}</h3>
                <small class="text-muted">Total acquisition cost of all physical stock</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-success-subtle border-start border-success border-4">
                <span class="text-muted small">Sellable Stock Cost Basis</span>
                <h3 class="fw-bold mb-0 text-success">${{ number_format($valuation['sellable_cost_valuation'] ?? 0, 2) }}</h3>
                <small class="text-muted">Excludes expired, recalled, quarantined</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-info-subtle border-start border-info border-4">
                <span class="text-muted small">Potential Retail Gross Revenue</span>
                <h3 class="fw-bold mb-0 text-info">${{ number_format($valuation['potential_retail_value'] ?? 0, 2) }}</h3>
                <small class="text-muted">Selling price valuation of sellable items</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-warning-subtle border-start border-warning border-4">
                <span class="text-muted small">Potential Gross Margin</span>
                <h3 class="fw-bold mb-0 text-warning text-dark">${{ number_format($valuation['potential_gross_margin'] ?? 0, 2) }}</h3>
                <small class="text-muted">Unrealized gross profit potential</small>
            </div>
        </div>
    </div>

    <!-- Segregated Valuation Breakdown -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                    <h5 class="fw-bold mb-0">Valuation by Stock Disposition</h5>
                </div>
                <div class="card-body p-4">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr class="border-bottom">
                                <td class="py-3"><i class="bi bi-check-circle-fill text-success me-2"></i> Sellable Stock</td>
                                <td class="py-3 text-end fw-bold text-success">${{ number_format($valuation['sellable_cost_valuation'] ?? 0, 2) }}</td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-3"><i class="bi bi-x-octagon-fill text-danger me-2"></i> Expired Stock (Loss)</td>
                                <td class="py-3 text-end fw-bold text-danger">${{ number_format($valuation['expired_valuation'] ?? 0, 2) }}</td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-3"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i> Quarantined Stock</td>
                                <td class="py-3 text-end fw-bold text-warning text-dark">${{ number_format($valuation['quarantined_valuation'] ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="py-3"><i class="bi bi-shield-slash-fill text-danger me-2"></i> Recalled Stock</td>
                                <td class="py-3 text-end fw-bold text-danger">${{ number_format($valuation['recalled_valuation'] ?? 0, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-light">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-calculator text-primary me-2"></i>Valuation Methodology</h5>
                    <p class="text-muted small">
                        Valuation uses actual acquisition unit cost from batch reception records:
                    </p>
                    <div class="p-3 bg-white rounded-3 border mb-3 font-monospace small">
                        Cost Basis = &Sigma; (Batch Available Quantity &times; Batch Purchase Cost)
                    </div>
                    <p class="text-muted small mb-0">
                        Retail potential is calculated using the batch selling price / MRP and does not deduct future operational overheads or taxes.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
