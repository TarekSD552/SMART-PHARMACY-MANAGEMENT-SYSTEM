@extends('layouts.app')

@section('title', 'Audit Entry #' . $auditLog->id)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('audit.index') }}" class="text-decoration-none">Audit Logs</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Entry #{{ $auditLog->id }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body">Audit Record #{{ $auditLog->id }}</h1>
                <span class="badge bg-teal-subtle text-teal border border-teal-subtle rounded-pill px-3 py-1 font-monospace">
                    {{ strtoupper($auditLog->action) }} &bull; {{ strtoupper($auditLog->module) }}
                </span>
            </div>
            <p class="text-muted small mb-0">Immutable snapshot of system state before and after the recorded operational event.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('audit.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Audit Trail
            </a>
        </div>
    </div>

    <!-- METADATA & ACTOR DETAILS -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card-variant-d p-4 h-100">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-person-badge text-primary me-2"></i>Actor &amp; Origin Details</h5>
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Operator / User:</span>
                        <span class="fw-semibold text-body fs-6">{{ $auditLog->user->name ?? 'System Process' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">User Email:</span>
                        <span class="text-body">{{ $auditLog->user->email ?? 'N/A' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Client IP Address:</span>
                        <span class="font-monospace text-body">{{ $auditLog->ip_address ?: '127.0.0.1' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Logged Timestamp:</span>
                        <span class="text-body">{{ $auditLog->created_at->format('M d, Y h:i:s A') }}</span>
                    </div>
                    <div class="col-12">
                        <span class="text-muted d-block">Client User Agent:</span>
                        <code class="p-2 rounded bg-body-tertiary d-block text-break" style="font-size: 0.75rem;">{{ $auditLog->user_agent ?: 'Unknown User Agent' }}</code>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card-variant-d p-4 h-100">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-check text-primary me-2"></i>Target Entity Details</h5>
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <span class="text-muted d-block">System Module:</span>
                        <span class="badge bg-body-secondary text-body font-monospace fs-6 px-3 py-1">{{ ucwords(str_replace('_', ' ', $auditLog->module)) }}</span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Operation Action:</span>
                        <span class="badge bg-primary-subtle text-primary text-uppercase px-3 py-1">{{ $auditLog->action }}</span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Model Class:</span>
                        <span class="font-monospace text-body">{{ $auditLog->record_type ?: 'Direct System Action' }}</span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Record Primary Key:</span>
                        <span class="font-monospace fw-bold text-body">#{{ $auditLog->record_id ?: 'N/A' }}</span>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-0 py-2 small">
                            <i class="bi bi-shield-lock-fill fs-5"></i>
                            <div>
                                <strong>Privacy Redaction Active:</strong> Passwords, password confirmation hashes, API tokens, and session secrets are automatically scrubbed prior to writing to the audit ledger.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STRUCTURED VALUE DIFFERENCE COMPARISON -->
    <div class="card-variant-d p-0 overflow-hidden mb-4">
        <div class="p-3 bg-body-tertiary border-bottom d-flex align-items-center justify-content-between">
            <h5 class="fw-bold mb-0 text-body"><i class="bi bi-diff text-primary me-2"></i>Structured Attribute Changes (Old vs. New)</h5>
            <span class="badge bg-body-secondary text-muted">{{ count($diffs) }} Attributes Modified</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 220px;">Attribute</th>
                        <th>Old State Value</th>
                        <th style="width: 40px;" class="text-center">&rarr;</th>
                        <th>New State Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($diffs as $diff)
                        <tr>
                            <td class="fw-semibold text-body">
                                <div>{{ $diff['attribute'] }}</div>
                                <code class="text-muted" style="font-size: 0.7rem;">{{ $diff['raw_key'] }}</code>
                            </td>
                            <td class="bg-danger-subtle bg-opacity-10 font-monospace text-break small">
                                <span class="text-danger">{{ $diff['old'] }}</span>
                            </td>
                            <td class="text-center text-muted">
                                <i class="bi bi-arrow-right"></i>
                            </td>
                            <td class="bg-success-subtle bg-opacity-10 font-monospace text-break small">
                                <span class="text-success fw-semibold">{{ $diff['new'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                No direct property diff detected or operation was a standalone system notification.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- IMMUTABILITY NOTICE -->
    <div class="alert alert-secondary d-flex align-items-center gap-2 small">
        <i class="bi bi-lock-fill fs-5 text-muted"></i>
        <div class="text-muted">
            <strong>Audit Integrity:</strong> This record is immutable and write-protected by database integrity constraints. Normal users and system administrators cannot edit, alter, or delete individual audit entries.
        </div>
    </div>
</div>
@endsection
