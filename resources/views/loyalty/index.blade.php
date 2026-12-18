@extends('layouts.app')

@section('title', 'Loyalty Rewards & Discount Management')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Loyalty &amp; Discounts</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Loyalty Rewards &amp; Discount Management</h1>
                @if($metrics['is_enabled'])
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Rewards Active</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Program Inactive</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Manage customer loyalty points earning, sales return reversions, redemptions, and promotional coupon vouchers.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('coupons.index') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-ticket-perforated me-1"></i>Coupon Vouchers
            </a>
            <button type="button" class="btn btn-pharmacy-secondary" data-bs-toggle="collapse" data-bs-target="#loyaltySettingsPanel">
                <i class="bi bi-gear me-1"></i>Program Rules
            </button>
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Points in Market</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['active_points_in_market']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-award fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Points Earned</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_earned']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-plus-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Points Redeemed</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_redeemed']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cart-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-rose p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Reversed on Returns</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_reversed']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-arrow-counterclockwise fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- COLLAPSIBLE PROGRAM RULES CONFIGURATION -->
    <div class="collapse mb-4" id="loyaltySettingsPanel">
        <div class="card-variant-d p-4" style="border-top: 4px solid var(--color-purple);">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0 text-body"><i class="bi bi-sliders text-primary me-2"></i>Loyalty Rules Configuration</h5>
                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#loyaltySettingsPanel"></button>
            </div>
            <form method="POST" action="{{ route('loyalty.settings.update') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Program Status:</label>
                        <div class="form-check form-switch pt-1 fs-5">
                            <input class="form-check-input" type="checkbox" name="loyalty_enabled" value="1" {{ $settings['enabled'] ? 'checked' : '' }}>
                            <label class="form-check-label small text-body ps-1">Enabled</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Spend to Earn 1 Point (৳):</label>
                        <input type="number" step="1" min="1" name="loyalty_spend_per_point" class="form-control" value="{{ $settings['spend_per_point'] }}" required>
                        <div class="form-text small">e.g. ৳100 spent = 1 point</div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">1 Point Value (৳):</label>
                        <input type="number" step="0.01" min="0.01" name="loyalty_point_redemption_value" class="form-control" value="{{ $settings['point_value'] }}" required>
                        <div class="form-text small">e.g. 1 point = ৳1.00</div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Min Redemption:</label>
                        <input type="number" min="1" name="loyalty_min_redemption_points" class="form-control" value="{{ $settings['min_points'] }}" required>
                        <div class="form-text small">Min points required</div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Max Redemption:</label>
                        <input type="number" min="1" name="loyalty_max_redemption_points" class="form-control" value="{{ $settings['max_points'] }}" required>
                        <div class="form-text small">Max points per sale</div>
                    </div>
                    <div class="col-12 text-end pt-2">
                        <button type="submit" class="btn btn-pharmacy-primary px-4">
                            <i class="bi bi-save me-1"></i>Save Loyalty Rules
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MAIN SECTION: TOP MEMBERS & TRANSACTION LEDGER -->
    <div class="row g-4">
        <!-- LEFT: TOP MEMBERS -->
        <div class="col-lg-4">
            <div class="card-variant-d p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-body"><i class="bi bi-trophy text-warning me-2"></i>Top Reward Members</h5>
                    <span class="badge bg-body-secondary text-muted">{{ $metrics['loyalty_members'] }} Active</span>
                </div>
                <div class="list-group list-group-flush">
                    @forelse($topCustomers as $customer)
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <a href="{{ route('loyalty.customer', $customer) }}" class="fw-bold text-decoration-none text-body">
                                    {{ $customer->name }}
                                </a>
                                <div class="text-muted small">{{ $customer->phone ?: 'No Phone' }}</div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-purple-subtle text-purple fw-bold font-monospace px-3 py-1">
                                    {{ number_format($customer->loyalty_points) }} pts
                                </span>
                                <div class="mt-1">
                                    <a href="{{ route('loyalty.customer', $customer) }}" class="small text-decoration-none">Ledger &rarr;</a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-muted">
                            No reward members found.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- RIGHT: RECENT LOYALTY LEDGER TRANSACTIONS -->
        <div class="col-lg-8">
            <div class="card-variant-d p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-body"><i class="bi bi-journal-text text-primary me-2"></i>Loyalty Points Audit Ledger</h5>
                    <div class="d-flex gap-2">
                        <a href="{{ route('loyalty.index', ['type' => 'earn']) }}" class="btn btn-sm btn-outline-success">Earned</a>
                        <a href="{{ route('loyalty.index', ['type' => 'redeem']) }}" class="btn btn-sm btn-outline-primary">Redeemed</a>
                        <a href="{{ route('loyalty.index', ['type' => 'reverse']) }}" class="btn btn-sm btn-outline-danger">Reversed</a>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th class="text-center">Earned</th>
                                <th class="text-center">Deducted</th>
                                <th class="text-center">Balance</th>
                                <th>Notes / Reference</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $tx)
                                <tr>
                                    <td>{{ $tx->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <a href="{{ route('loyalty.customer', $tx->customer_id) }}" class="fw-semibold text-decoration-none">
                                            {{ $tx->customer->name ?? 'Customer' }}
                                        </a>
                                    </td>
                                    <td>
                                        @if($tx->transaction_type === 'earn')
                                            <span class="badge bg-success-subtle text-success">Earned</span>
                                        @elseif($tx->transaction_type === 'redeem')
                                            <span class="badge bg-primary-subtle text-primary">Redeemed</span>
                                        @elseif($tx->transaction_type === 'reverse')
                                            <span class="badge bg-danger-subtle text-danger">Reversed</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">{{ $tx->transaction_type }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-success fw-bold">
                                        {{ $tx->points_earned > 0 ? '+' . $tx->points_earned : '—' }}
                                    </td>
                                    <td class="text-center text-danger fw-bold">
                                        {{ $tx->points_redeemed > 0 ? '-' . $tx->points_redeemed : '—' }}
                                    </td>
                                    <td class="text-center font-monospace fw-bold">
                                        {{ number_format($tx->points_balance) }}
                                    </td>
                                    <td class="text-muted">{{ $tx->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        No loyalty transactions recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($transactions->hasPages())
                    <div class="p-3 border-top d-flex justify-content-end">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
