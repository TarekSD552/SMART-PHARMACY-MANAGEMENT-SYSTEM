@extends('layouts.app')

@section('title', 'Discount & Coupon Management')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('loyalty.index') }}" class="text-decoration-none">Loyalty &amp; Discounts</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Coupons</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Promotional Discounts &amp; Coupons</h1>
                <span class="badge bg-purple-subtle text-purple border border-purple-subtle rounded-pill px-3 py-1">Vouchers Hub</span>
            </div>
            <p class="text-muted small mb-0">Configure promotional discount codes, validity dates, minimum purchase conditions, and maximum usage limits.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#createCouponModal">
                <i class="bi bi-plus-circle me-1"></i>New Coupon Code
            </button>
            <a href="{{ route('loyalty.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i>Loyalty Program
            </a>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Configured Vouchers</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['total'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-ticket-perforated fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Valid Coupons</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['active'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Usage Redemptions</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_redemptions']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-receipt-cutoff fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- COUPONS LIST -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Coupon Code</th>
                        <th>Type &amp; Value</th>
                        <th>Min Purchase</th>
                        <th>Max Discount</th>
                        <th>Validity Period</th>
                        <th>Usage</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $coupon)
                        <tr>
                            <td class="ps-3">
                                <span class="badge bg-purple-subtle text-purple font-monospace fs-6 px-3 py-1">
                                    {{ $coupon->code }}
                                </span>
                            </td>
                            <td>
                                @if($coupon->discount_type === 'percentage')
                                    <span class="fw-bold text-body">{{ (float) $coupon->discount_value }}% OFF</span>
                                @else
                                    <span class="fw-bold text-body">৳{{ number_format($coupon->discount_value, 2) }} Flat</span>
                                @endif
                            </td>
                            <td>
                                @if($coupon->min_purchase > 0)
                                    ৳{{ number_format($coupon->min_purchase, 2) }}
                                @else
                                    <span class="text-muted small">None</span>
                                @endif
                            </td>
                            <td>
                                @if($coupon->max_discount > 0)
                                    ৳{{ number_format($coupon->max_discount, 2) }}
                                @else
                                    <span class="text-muted small">No Cap</span>
                                @endif
                            </td>
                            <td class="small">
                                <div>{{ $coupon->valid_from->format('M d, Y') }} — {{ $coupon->valid_until->format('M d, Y') }}</div>
                                @if(today()->gt($coupon->valid_until))
                                    <span class="badge bg-danger-subtle text-danger" style="font-size: 0.65rem;">EXPIRED</span>
                                @endif
                            </td>
                            <td>
                                <span class="small fw-semibold text-body">
                                    {{ $coupon->usage_count }} / {{ $coupon->usage_limit ?: '&infin;' }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($coupon->is_active && !today()->gt($coupon->valid_until))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Disabled</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editCouponModal{{ $coupon->id }}" title="Edit Coupon">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('coupons.destroy', $coupon) }}" class="d-inline" onsubmit="return confirm('Delete this coupon code?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Delete Coupon">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>

                                <!-- EDIT MODAL -->
                                <div class="modal fade text-start" id="editCouponModal{{ $coupon->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content card-variant-d">
                                            <form method="POST" action="{{ route('coupons.update', $coupon) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header border-bottom">
                                                    <h5 class="modal-title fw-bold text-body"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Coupon</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Coupon Code <span class="text-danger">*</span></label>
                                                        <input type="text" name="code" class="form-control font-monospace text-uppercase" value="{{ $coupon->code }}" required>
                                                    </div>
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Type</label>
                                                            <select name="discount_type" class="form-select">
                                                                <option value="percentage" {{ $coupon->discount_type === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                                                <option value="fixed" {{ $coupon->discount_type === 'fixed' ? 'selected' : '' }}>Fixed Amount (৳)</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Value <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.01" name="discount_value" class="form-control" value="{{ $coupon->discount_value }}" required>
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Min Purchase (৳)</label>
                                                            <input type="number" step="0.01" name="min_purchase" class="form-control" value="{{ $coupon->min_purchase }}">
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Max Discount (৳)</label>
                                                            <input type="number" step="0.01" name="max_discount" class="form-control" value="{{ $coupon->max_discount }}">
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 mb-3">
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Valid From <span class="text-danger">*</span></label>
                                                            <input type="date" name="valid_from" class="form-control" value="{{ $coupon->valid_from->format('Y-m-d') }}" required>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold">Valid Until <span class="text-danger">*</span></label>
                                                            <input type="date" name="valid_until" class="form-control" value="{{ $coupon->valid_until->format('Y-m-d') }}" required>
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Total Usage Limit</label>
                                                        <input type="number" name="usage_limit" class="form-control" value="{{ $coupon->usage_limit }}" placeholder="Leave blank for unlimited">
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $coupon->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-semibold">Active &amp; Redeemable</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-pharmacy-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-pharmacy-primary btn-sm px-3">Update Coupon</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-ticket-perforated fs-2 d-block mb-2 text-muted opacity-50"></i>
                                No coupons configured. Create a promotional code to get started.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- CREATE COUPON MODAL -->
    <div class="modal fade" id="createCouponModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content card-variant-d">
                <form method="POST" action="{{ route('coupons.store') }}">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold text-body"><i class="bi bi-ticket-perforated text-primary me-2"></i>Create New Coupon Voucher</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Coupon Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace text-uppercase" placeholder="e.g. SUMMER10, HEALTH50" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Discount Type <span class="text-danger">*</span></label>
                                <select name="discount_type" class="form-select" required>
                                    <option value="percentage">Percentage (%)</option>
                                    <option value="fixed">Fixed Amount (৳)</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Discount Value <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="discount_value" class="form-control" placeholder="10 or 100.00" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Min Purchase (৳)</label>
                                <input type="number" step="0.01" min="0" name="min_purchase" class="form-control" placeholder="0.00">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Max Discount Cap (৳)</label>
                                <input type="number" step="0.01" min="0" name="max_discount" class="form-control" placeholder="Optional cap">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Valid From <span class="text-danger">*</span></label>
                                <input type="date" name="valid_from" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Valid Until <span class="text-danger">*</span></label>
                                <input type="date" name="valid_until" class="form-control" value="{{ date('Y-m-d', strtotime('+30 days')) }}" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Total Usage Limit</label>
                            <input type="number" min="1" name="usage_limit" class="form-control" placeholder="Leave empty for unlimited redemptions">
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <label class="form-check-label small fw-semibold">Enable Immediately</label>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-pharmacy-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-pharmacy-primary btn-sm px-3">Create Voucher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
