@extends('layouts.app')

@section('title', 'Customer Loyalty Ledger - ' . $customer->name)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('loyalty.index') }}" class="text-decoration-none">Loyalty &amp; Discounts</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $customer->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body">{{ $customer->name }}</h1>
                <span class="badge bg-purple-subtle text-purple border border-purple-subtle rounded-pill font-monospace px-3 py-1">
                    {{ number_format($customer->loyalty_points) }} Points Balance
                </span>
            </div>
            <p class="text-muted small mb-0">Traceable ledger of all loyalty points earned, redeemed, reversed, and manually adjusted.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#adjustPointsModal">
                <i class="bi bi-sliders me-1"></i>Adjust Points
            </button>
            <a href="{{ route('loyalty.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Loyalty
            </a>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Available Balance</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($customer->loyalty_points) }} pts</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-award fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Redemption Value Equivalent</div>
                        <div class="h3 fw-bold mb-0 text-body">৳{{ number_format($customer->loyalty_points * (float) \App\Models\Setting::get('loyalty_point_redemption_value', 1.0), 2) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Contact Details</div>
                        <div class="h6 fw-bold mb-0 text-body">{{ $customer->phone ?: 'No Phone Recorded' }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-person-lines-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- POINTS LEDGER TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="p-3 bg-body-tertiary border-bottom d-flex align-items-center justify-content-between">
            <div class="fw-bold text-body"><i class="bi bi-clock-history text-primary me-2"></i>Customer Points Transaction History</div>
            <span class="badge bg-body-secondary text-muted">{{ $transactions->total() }} Total Transactions</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Transaction Date</th>
                        <th>Operation Type</th>
                        <th class="text-center">Points Earned</th>
                        <th class="text-center">Points Redeemed / Reversed</th>
                        <th class="text-center">Running Balance</th>
                        <th>Invoice / Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration }}</td>
                            <td>{{ $tx->created_at->format('M d, Y h:i A') }}</td>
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
                                {{ $tx->points_earned > 0 ? '+' . number_format($tx->points_earned) : '—' }}
                            </td>
                            <td class="text-center text-danger fw-bold">
                                {{ $tx->points_redeemed > 0 ? '-' . number_format($tx->points_redeemed) : '—' }}
                            </td>
                            <td class="text-center font-monospace fw-bold">
                                {{ number_format($tx->points_balance) }}
                            </td>
                            <td class="text-muted">
                                @if($tx->sale)
                                    <span class="fw-semibold text-body">Invoice #{{ $tx->sale->invoice_number }}</span> &bull; 
                                @endif
                                {{ $tx->notes }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                No points activity recorded for this customer.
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

    <!-- ADJUST POINTS MODAL -->
    <div class="modal fade" id="adjustPointsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content card-variant-d">
                <form method="POST" action="{{ route('loyalty.adjust', $customer) }}">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold text-body"><i class="bi bi-sliders text-primary me-2"></i>Manual Points Adjustment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Adjustment Operation <span class="text-danger">*</span></label>
                            <select name="adjustment_type" class="form-select" required>
                                <option value="credit">Credit / Add Points (+)</option>
                                <option value="debit">Debit / Deduct Points (-)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Number of Points <span class="text-danger">*</span></label>
                            <input type="number" min="1" name="points" class="form-control" placeholder="e.g. 50" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Administrative Reason / Justification <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control" rows="2" placeholder="e.g. Promotional goodwill credit or manual correction" required minlength="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-pharmacy-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-pharmacy-primary btn-sm px-3">Apply Adjustment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
