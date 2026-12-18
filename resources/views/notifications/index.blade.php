@extends('layouts.app')

@section('title', 'Notification Center')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Notification Center</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Dispensary Notifications &amp; Alerts</h1>
                <span class="badge bg-cyan-subtle text-cyan border border-cyan-subtle rounded-pill px-3 py-1">In-App Alerts</span>
            </div>
            <p class="text-muted small mb-0">Real-time alerts for stock levels, expiry events, approvals, customer receivables, and compliance notices.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('notifications.rules') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-gear me-1"></i>Notification Rules
            </a>
            @if($counts['unread'] > 0)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" class="btn btn-pharmacy-primary">
                        <i class="bi bi-check2-all me-1"></i>Mark All Read
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Unread Alerts</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['unread'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-bell fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-rose p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Urgent / High Priority</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['urgent'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-exclamation-octagon fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Read / Acknowledged</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['read'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Notification Trail</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $counts['all'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-archive fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('notifications.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search notification title or message..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="unread" {{ request('status', 'unread') === 'unread' ? 'selected' : '' }}>Unread Notifications</option>
                    <option value="read" {{ request('status') === 'read' ? 'selected' : '' }}>Read Notifications</option>
                    <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>All History</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="priority" class="form-select">
                    <option value="">All Priorities</option>
                    <option value="urgent" {{ request('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="normal" {{ request('priority') === 'normal' ? 'selected' : '' }}>Normal</option>
                    <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'priority']) || request('status') !== 'unread')
                    <a href="{{ route('notifications.index') }}" class="btn btn-pharmacy-secondary px-3" title="Reset Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- NOTIFICATION LIST -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="list-group list-group-flush">
            @forelse($notifications as $item)
                <div class="list-group-item p-3 d-flex align-items-start justify-content-between gap-3 {{ $item->read_at ? 'opacity-75 bg-body-tertiary' : '' }}">
                    <div class="d-flex align-items-start gap-3 flex-grow-1">
                        <div class="rounded-circle p-2 d-flex align-items-center justify-content-center mt-1" style="width: 42px; height: 42px; background: {{ in_array($item->priority, ['urgent', 'high']) ? 'rgba(239, 68, 68, 0.15)' : 'rgba(99, 102, 241, 0.15)' }}; color: {{ in_array($item->priority, ['urgent', 'high']) ? '#ef4444' : '#6366f1' }};">
                            <i class="bi {{ $item->type === 'low_stock' ? 'bi-exclamation-triangle-fill fs-5' : ($item->type === 'approval_request' ? 'bi-shield-check fs-5' : 'bi-bell-fill fs-5') }}"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <h6 class="fw-bold mb-0 text-body">{{ $item->title }}</h6>
                                <span class="badge {{ in_array($item->priority, ['urgent', 'high']) ? 'bg-danger text-white' : 'bg-body-secondary text-body' }} text-capitalize" style="font-size: 0.68rem;">
                                    {{ $item->priority }}
                                </span>
                                <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.68rem;">
                                    {{ ucwords(str_replace('_', ' ', $item->type)) }}
                                </span>
                                @if(!$item->read_at)
                                    <span class="badge bg-primary text-white" style="font-size: 0.65rem;">NEW</span>
                                @endif
                            </div>
                            <p class="mb-2 text-muted small">{{ $item->message }}</p>
                            <div class="d-flex align-items-center gap-3">
                                <small class="text-muted" style="font-size: 0.72rem;">
                                    <i class="bi bi-clock me-1"></i>{{ $item->created_at ? $item->created_at->diffForHumans() : 'Just now' }}
                                </small>
                                @if($item->action_url)
                                    <a href="{{ $item->action_url }}" class="small fw-semibold text-decoration-none">
                                        Take Action <i class="bi bi-arrow-right"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        @if(!$item->read_at)
                            <form method="POST" action="{{ route('notifications.mark-read', $item) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mark as read">
                                    <i class="bi bi-check2"></i>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('notifications.destroy', $item) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Dismiss notification">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2 text-muted opacity-50"></i>
                    <h5 class="fw-bold mb-1 text-body">No notifications found</h5>
                    <p class="small text-muted mb-0">All systems operational. No unread alerts match your current filter.</p>
                </div>
            @endforelse
        </div>

        @if($notifications->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
