@extends('layouts.app')

@section('title', 'Audit Logs Trail')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Audit Logs</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Compliance &amp; Operational Audit Trail</h1>
                <span class="badge bg-teal-subtle text-teal border border-teal-subtle rounded-pill px-3 py-1">Immutable Log</span>
            </div>
            <p class="text-muted small mb-0">Traceable, write-only governance trail capturing critical actions, role alterations, financial transactions, and credential events.</p>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-teal p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Audit Entries</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_events']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-journal-text fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Operations Today</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['events_today']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-calendar-event fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Audited Modules</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['modules_tracked'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-boxes fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Unique Actors</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['actors_count'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('audit.index') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search module, action, actor, IP..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="user_id" class="form-select">
                    <option value="">All Actors</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="module" class="form-select">
                    <option value="">All Modules</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $mod)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="action" class="form-select">
                    <option value="">All Actions</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>
                            {{ strtoupper($act) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="Date From">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-pharmacy-primary w-100" title="Filter Logs">
                    <i class="bi bi-filter"></i>
                </button>
                @if(request()->hasAny(['search', 'user_id', 'module', 'action', 'date_from', 'date_to']))
                    <a href="{{ route('audit.index') }}" class="btn btn-pharmacy-secondary" title="Reset Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- LOGS TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Timestamp</th>
                        <th>User Actor</th>
                        <th>Module</th>
                        <th>Action</th>
                        <th>Record Identifier</th>
                        <th>Client IP &amp; Device</th>
                        <th class="text-end pe-3">Audit Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($logs->currentPage() - 1) * $logs->perPage() }}</td>
                            <td class="small">
                                <div class="fw-semibold text-body">{{ $log->created_at->format('M d, Y') }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $log->created_at->format('h:i:s A') }}</div>
                            </td>
                            <td>
                                @if($log->user)
                                    <div class="fw-semibold text-body small">{{ $log->user->name }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $log->user->role->name ?? 'User' }}</div>
                                @else
                                    <span class="text-muted small fst-italic">System Daemon / Anonymous</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-body-secondary text-body font-monospace">
                                    {{ ucwords(str_replace('_', ' ', $log->module)) }}
                                </span>
                            </td>
                            <td>
                                @if($log->action === 'create')
                                    <span class="badge bg-success-subtle text-success">CREATE</span>
                                @elseif($log->action === 'update')
                                    <span class="badge bg-primary-subtle text-primary">UPDATE</span>
                                @elseif($log->action === 'delete' || $log->action === 'purge')
                                    <span class="badge bg-danger-subtle text-danger">DELETE</span>
                                @elseif($log->action === 'restore')
                                    <span class="badge bg-warning-subtle text-warning">RESTORE</span>
                                @elseif($log->action === 'approve')
                                    <span class="badge bg-emerald-subtle text-success">APPROVE</span>
                                @elseif($log->action === 'reject')
                                    <span class="badge bg-danger-subtle text-danger">REJECT</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">{{ strtoupper($log->action) }}</span>
                                @endif
                            </td>
                            <td class="small font-monospace">
                                @if($log->record_type)
                                    <span class="text-muted">{{ class_basename($log->record_type) }}:</span>
                                    <span class="fw-semibold text-body">#{{ $log->record_id }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small">
                                <div class="font-monospace text-muted">{{ $log->ip_address ?: '127.0.0.1' }}</div>
                                <div class="text-truncate text-muted" style="max-width: 180px; font-size: 0.72rem;" title="{{ $log->user_agent }}">
                                    {{ $log->user_agent ? Str::limit($log->user_agent, 25) : 'Unknown' }}
                                </div>
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('audit.show', $log) }}" class="btn btn-sm btn-outline-primary" title="View Structured Difference">
                                    <i class="bi bi-eye me-1"></i>View Diff
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-check fs-2 d-block mb-2 text-muted opacity-50"></i>
                                No audit records found matching your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
