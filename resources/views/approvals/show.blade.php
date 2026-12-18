@extends('layouts.app')

@section('title', 'Approval Request ' . ($approvalRequest->request_number ?: '#' . $approvalRequest->id))

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('approvals.index') }}" class="text-decoration-none">Approval Center</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $approvalRequest->request_number ?: '#' . $approvalRequest->id }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body">{{ $approvalRequest->request_number ?: 'APR-' . $approvalRequest->id }}</h1>
                <span class="badge bg-body-secondary text-body font-monospace px-3 py-1">
                    {{ ucwords(str_replace('_', ' ', $approvalRequest->request_type)) }}
                </span>
                @if($approvalRequest->status->value === 'pending')
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Pending Authorization</span>
                @elseif($approvalRequest->status->value === 'approved')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Approved</span>
                @elseif($approvalRequest->status->value === 'rejected')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Rejected</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Operational impact assessment, transaction context, and audit resolution trail.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('approvals.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Approvals
            </a>
        </div>
    </div>

    <!-- MAIN CONTEXT GRID -->
    <div class="row g-4">
        <!-- LEFT: REQUEST CONTEXT & REFERENCE -->
        <div class="col-lg-8">
            <!-- OVERVIEW CARD -->
            <div class="card-variant-d p-4 mb-4">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-info-circle text-primary me-2"></i>Request Overview</h5>
                <div class="row g-3">
                    <div class="col-sm-6 col-md-4">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Financial Impact / Amount</span>
                            <span class="h4 fw-bold text-body mb-0">
                                @if($approvalRequest->amount !== null)
                                    ৳{{ number_format($approvalRequest->amount, 2) }}
                                @else
                                    N/A
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Priority Level</span>
                            <span class="fw-bold text-capitalize text-body">
                                @if($approvalRequest->priority === 'urgent')
                                    <span class="badge bg-danger">Urgent</span>
                                @elseif($approvalRequest->priority === 'high')
                                    <span class="badge bg-warning text-dark">High</span>
                                @else
                                    <span class="badge bg-info text-dark">{{ $approvalRequest->priority }}</span>
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Submission Date</span>
                            <span class="fw-semibold text-body">{{ $approvalRequest->created_at->format('M d, Y h:i A') }}</span>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Requester Stated Reason / Business Justification</span>
                            <p class="mb-0 text-body">{{ $approvalRequest->reason ?: 'No justification recorded' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ASSOCIATED ENTITY / REFERENCE CONTEXT -->
            <div class="card-variant-d p-4 mb-4">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-link-45deg text-primary me-2"></i>Associated Operational Entity</h5>
                @if($approvalRequest->reference)
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 small">
                            <tbody>
                                <tr>
                                    <th class="table-light" style="width: 200px;">Entity Type</th>
                                    <td>{{ class_basename($approvalRequest->reference_type) }}</td>
                                </tr>
                                <tr>
                                    <th class="table-light">Reference ID</th>
                                    <td class="font-monospace">#{{ $approvalRequest->reference_id }}</td>
                                </tr>
                                @if(isset($approvalRequest->reference->voucher_number))
                                    <tr>
                                        <th class="table-light">Voucher Number</th>
                                        <td class="fw-bold text-primary">{{ $approvalRequest->reference->voucher_number }}</td>
                                    </tr>
                                @endif
                                @if(isset($approvalRequest->reference->invoice_number))
                                    <tr>
                                        <th class="table-light">Invoice Number</th>
                                        <td class="fw-bold text-primary">{{ $approvalRequest->reference->invoice_number }}</td>
                                    </tr>
                                @endif
                                @if(isset($approvalRequest->reference->amount))
                                    <tr>
                                        <th class="table-light">Entity Amount</th>
                                        <td class="fw-bold">৳{{ number_format($approvalRequest->reference->amount, 2) }}</td>
                                    </tr>
                                @endif
                                @if(isset($approvalRequest->reference->status))
                                    <tr>
                                        <th class="table-light">Entity Status</th>
                                        <td><span class="badge bg-body-secondary text-body text-uppercase">{{ $approvalRequest->reference->status }}</span></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-secondary mb-0">
                        <i class="bi bi-info-circle me-1"></i> No morph reference entity linked (Direct Operational Request).
                    </div>
                @endif

                @if(!empty($approvalRequest->requested_data))
                    <div class="mt-3">
                        <h6 class="fw-bold small text-muted text-uppercase mb-2">Request Payload Details</h6>
                        <pre class="p-3 bg-body-tertiary rounded-3 mb-0" style="font-size: 0.8rem;"><code>{{ json_encode($approvalRequest->requested_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                    </div>
                @endif
            </div>

            <!-- ACTION & AUDIT TRAIL -->
            <div class="card-variant-d p-4">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-journal-check text-primary me-2"></i>Action History &amp; Decision Logs</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Actor</th>
                                <th>Action Taken</th>
                                <th>Notes / Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($approvalRequest->actions as $action)
                                <tr>
                                    <td>{{ $action->created_at->format('M d, Y h:i A') }}</td>
                                    <td><span class="fw-semibold">{{ $action->user->name ?? 'System' }}</span></td>
                                    <td>
                                        @if($action->action === 'approved')
                                            <span class="badge bg-success-subtle text-success">Approved</span>
                                        @elseif($action->action === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger">Rejected</span>
                                        @else
                                            <span class="badge bg-info-subtle text-info">{{ $action->action }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $action->comments ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted">No decision actions logged yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- RIGHT: PEOPLE & DECISION ACTIONS -->
        <div class="col-lg-4">
            <!-- REQUESTER & APPROVER CARDS -->
            <div class="card-variant-d p-4 mb-4">
                <h6 class="fw-bold mb-3 text-body"><i class="bi bi-person text-primary me-2"></i>Personnel Involved</h6>
                <div class="mb-3">
                    <span class="text-muted small d-block">Submitted By</span>
                    <span class="fw-semibold text-body">{{ $approvalRequest->requestedBy->name ?? 'System User' }}</span>
                    <div class="text-muted small">{{ $approvalRequest->requestedBy->email ?? '' }}</div>
                </div>
                <hr class="opacity-25 my-3">
                <div>
                    <span class="text-muted small d-block">Authorized Decision Maker</span>
                    @if($approvalRequest->approver)
                        <span class="fw-semibold text-body">{{ $approvalRequest->approver->name }}</span>
                        <div class="text-muted small">{{ $approvalRequest->approver->email }}</div>
                    @else
                        <span class="text-muted small fst-italic">Awaiting authorized reviewer</span>
                    @endif
                </div>
            </div>

            <!-- DECISION CARD (IF PENDING) -->
            @if($approvalRequest->status->value === 'pending')
                <div class="card-variant-d p-4" style="border-top: 4px solid var(--color-amber);">
                    <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-check text-warning me-2"></i>Authorization Decision</h5>
                    <p class="text-muted small mb-4">You have authorized rights to approve or reject this operational request.</p>

                    <!-- APPROVE FORM -->
                    <form method="POST" action="{{ route('approvals.approve', $approvalRequest) }}" class="mb-3">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Approval Comments (Optional)</label>
                            <input type="text" name="comments" class="form-control form-control-sm" placeholder="e.g., Authorized per policy">
                        </div>
                        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold" onclick="return confirm('Authorize this request?')">
                            <i class="bi bi-check-circle me-1"></i>Approve Request
                        </button>
                    </form>

                    <!-- REJECT FORM -->
                    <form method="POST" action="{{ route('approvals.reject', $approvalRequest) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                            <textarea name="reason" class="form-control form-control-sm" rows="2" placeholder="Mandatory reason for rejection..." required minlength="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger w-100 py-2 fw-semibold" onclick="return confirm('Reject this request?')">
                            <i class="bi bi-x-circle me-1"></i>Reject Request
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
