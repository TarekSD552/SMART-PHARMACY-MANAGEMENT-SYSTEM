@extends('layouts.app')

@section('title', 'Approval Center')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Approval Center</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Operations &amp; Governance Approval Center</h1>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Authorizations Queue</span>
            </div>
            <p class="text-muted small mb-0">Multi-departmental authorization workflows for expenses, returns, stock adjustments, recalls, and financial exceptions.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('approvals.index', ['status' => 'pending']) }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-hourglass-split me-1"></i>Pending Queue ({{ $counts['pending'] }})
            </a>
        </div>
    </div>

    <!-- 6 REAL OPERATIONAL KPI CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-amber p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Pending Review</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['pending'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-emerald p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Approved Today</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['approved_today'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-rose p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Rejected Today</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['rejected_today'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-x-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-blue p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">My Requests</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['my_requests'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-person-up fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-cyan p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Awaiting Action</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['awaiting_my_approval'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-inbox fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-orange p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">High Priority</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['high_priority'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER & SEARCH PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('approvals.index') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search number, type, reason..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="pending" {{ request('status', 'pending') === 'pending' ? 'selected' : '' }}>Pending Review</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>All Statuses</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">All Request Types</option>
                    @foreach($availableTypes as $type)
                        <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $type)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="priority" class="form-select">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date" class="form-control" value="{{ request('date') }}" title="Filter by submission date">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-pharmacy-primary w-100" title="Apply Filters">
                    <i class="bi bi-filter"></i>
                </button>
                @if(request()->hasAny(['search', 'type', 'priority', 'date']) || request('status') !== 'pending')
                    <a href="{{ route('approvals.index') }}" class="btn btn-pharmacy-secondary" title="Reset Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- APPROVALS DATA TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Request Number</th>
                        <th>Type</th>
                        <th>Reference</th>
                        <th>Requested By</th>
                        <th>Amount / Impact</th>
                        <th>Priority</th>
                        <th>Submitted At</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('approvals.show', $req) }}" class="fw-bold text-decoration-none font-monospace">
                                    {{ $req->request_number ?: 'APR-' . str_pad($req->id, 5, '0', STR_PAD_LEFT) }}
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-body-secondary text-body">
                                    {{ ucwords(str_replace('_', ' ', $req->request_type)) }}
                                </span>
                            </td>
                            <td>
                                @if($req->reference)
                                    <span class="small fw-semibold text-body">
                                        {{ $req->reference->voucher_number ?? $req->reference->invoice_number ?? $req->reference->return_number ?? $req->reference->code ?? ('ID #' . $req->reference_id) }}
                                    </span>
                                @else
                                    <span class="text-muted small">Ref #{{ $req->reference_id }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-body">{{ $req->requestedBy->name ?? 'System' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $req->requestedBy->email ?? '' }}</div>
                            </td>
                            <td>
                                @if($req->amount !== null)
                                    <span class="fw-bold text-body">৳{{ number_format($req->amount, 2) }}</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                @if($req->priority === 'urgent')
                                    <span class="badge bg-danger text-white rounded-pill px-2">Urgent</span>
                                @elseif($req->priority === 'high')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2">High</span>
                                @elseif($req->priority === 'low')
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2">Low</span>
                                @else
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2">Medium</span>
                                @endif
                            </td>
                            <td class="small text-muted">
                                <div>{{ $req->created_at->format('M d, Y') }}</div>
                                <div style="font-size: 0.72rem;">{{ $req->created_at->format('h:i A') }}</div>
                            </td>
                            <td class="text-center">
                                @if($req->status->value === 'pending')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Pending</span>
                                @elseif($req->status->value === 'approved')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Approved</span>
                                @elseif($req->status->value === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Rejected</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('approvals.show', $req) }}" class="btn btn-outline-primary" title="View Full Context">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($req->status->value === 'pending')
                                        <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#approveModal{{ $req->id }}" title="Authorize">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $req->id }}" title="Reject">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    @endif
                                </div>

                                @if($req->status->value === 'pending')
                                    <!-- APPROVE MODAL -->
                                    <div class="modal fade" id="approveModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content card-variant-d text-start">
                                                <form method="POST" action="{{ route('approvals.approve', $req) }}">
                                                    @csrf
                                                    <div class="modal-header border-bottom">
                                                        <h5 class="modal-title fw-bold text-success"><i class="bi bi-check-circle me-2"></i>Authorize Request</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="mb-2">Are you sure you want to approve request <strong>{{ $req->request_number ?: '#' . $req->id }}</strong>?</p>
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Approval Notes / Authorization Reference (Optional):</label>
                                                            <textarea name="comments" class="form-control" rows="2" placeholder="e.g., Verified against inventory batch and invoice"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-top">
                                                        <button type="button" class="btn btn-pharmacy-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-success btn-sm px-3">Confirm Approval</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- REJECT MODAL -->
                                    <div class="modal fade" id="rejectModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content card-variant-d text-start">
                                                <form method="POST" action="{{ route('approvals.reject', $req) }}">
                                                    @csrf
                                                    <div class="modal-header border-bottom">
                                                        <h5 class="modal-title fw-bold text-danger"><i class="bi bi-x-circle me-2"></i>Reject Request</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="mb-2">Please state the reason for rejecting request <strong>{{ $req->request_number ?: '#' . $req->id }}</strong>.</p>
                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Mandatory Rejection Reason: <span class="text-danger">*</span></label>
                                                            <textarea name="reason" class="form-control" rows="3" placeholder="Provide specific reason for rejection..." required minlength="3"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-top">
                                                        <button type="button" class="btn btn-pharmacy-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger btn-sm px-3">Confirm Rejection</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-check2-circle fs-2 d-block mb-2 text-muted opacity-50"></i>
                                <span class="fw-semibold">No approval requests found matching the current filter criteria.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $requests->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
