@extends('layouts.app')

@section('title', 'Security Events Ledger')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('security') }}" class="text-decoration-none">Security Center</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Security Events</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Security Audit &amp; Event Ledger</h1>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Forensic Trail</span>
            </div>
            <p class="text-muted small mb-0">Immutable records of authentication outcomes, access throttling, credential rotations, and governance anomalies.</p>
        </div>
        <div>
            <a href="{{ route('security') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Security Dashboard
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('security.events') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="event_type" class="form-control form-control-sm" placeholder="Search event type..." value="{{ request('event_type') }}">
            </div>
            <div class="col-md-2">
                <select name="severity" class="form-select form-select-sm">
                    <option value="">All Severities</option>
                    <option value="CRITICAL" {{ request('severity') === 'CRITICAL' ? 'selected' : '' }}>CRITICAL</option>
                    <option value="HIGH" {{ request('severity') === 'HIGH' ? 'selected' : '' }}>HIGH</option>
                    <option value="MEDIUM" {{ request('severity') === 'MEDIUM' ? 'selected' : '' }}>MEDIUM</option>
                    <option value="LOW" {{ request('severity') === 'LOW' ? 'selected' : '' }}>LOW</option>
                    <option value="INFO" {{ request('severity') === 'INFO' ? 'selected' : '' }}>INFO</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" title="Date From">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" title="Date To">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('security.events') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- EVENTS TABLE -->
    <div class="card-variant-d p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 140px;">Timestamp</th>
                        <th>Event Type</th>
                        <th style="width: 100px;">Severity</th>
                        <th>User Account</th>
                        <th>IP Address</th>
                        <th>Context Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $event->created_at->format('d M Y') }}</div>
                                <div class="text-muted small">{{ $event->created_at->format('H:i:s') }}</div>
                            </td>
                            <td class="font-monospace fw-bold text-body">{{ $event->event_type }}</td>
                            <td>
                                @if($event->severity === 'CRITICAL')
                                    <span class="badge bg-danger">CRITICAL</span>
                                @elseif($event->severity === 'HIGH')
                                    <span class="badge bg-danger-subtle text-danger">HIGH</span>
                                @elseif($event->severity === 'MEDIUM')
                                    <span class="badge bg-warning-subtle text-warning">MEDIUM</span>
                                @elseif($event->severity === 'LOW')
                                    <span class="badge bg-info-subtle text-info">LOW</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">INFO</span>
                                @endif
                            </td>
                            <td>{{ $event->user->name ?? 'System' }}</td>
                            <td class="font-monospace">{{ $event->ip_address }}</td>
                            <td>
                                @if(!empty($event->details))
                                    <span class="text-muted font-monospace small">{{ json_encode($event->details) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No security events found matching the criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($events->hasPages())
            <div class="mt-3">
                {{ $events->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
