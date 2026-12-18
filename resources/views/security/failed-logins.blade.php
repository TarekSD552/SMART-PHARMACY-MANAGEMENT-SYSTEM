@extends('layouts.app')

@section('title', 'Failed Logins Forensic Log')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('security') }}" class="text-decoration-none">Security Center</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Failed Logins</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Failed Login Attempts &amp; Throttling</h1>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1">Threat Intelligence</span>
            </div>
            <p class="text-muted small mb-0">Forensic monitoring of authentication failures and brute-force patterns. Passwords are never stored.</p>
        </div>
        <div>
            <a href="{{ route('security') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Security Dashboard
            </a>
        </div>
    </div>

    <!-- FAILED LOGINS TABLE -->
    <div class="card-variant-d p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 160px;">Attempted At</th>
                        <th>Target Identifier (Email / Username)</th>
                        <th>Origin IP Address</th>
                        <th>User Agent Signature</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attempts as $att)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $att->attempted_at->format('d M Y') }}</div>
                                <div class="text-muted small">{{ $att->attempted_at->format('H:i:s') }}</div>
                            </td>
                            <td class="font-monospace fw-bold text-danger">{{ $att->identifier }}</td>
                            <td class="font-monospace">{{ $att->ip_address }}</td>
                            <td class="text-muted small">{{ Str::limit($att->user_agent, 60) }}</td>
                            <td><span class="badge bg-danger-subtle text-danger">Rejected</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No failed login attempts recorded in this time window.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attempts->hasPages())
            <div class="mt-3">
                {{ $attempts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
