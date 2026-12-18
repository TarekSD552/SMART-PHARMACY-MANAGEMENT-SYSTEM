<header class="app-navbar">
    <!-- Left: Sidebar Toggle & Command Search Bar -->
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="navbar-action-btn sidebar-toggle-btn" aria-label="Toggle Sidebar" title="Toggle Sidebar">
            <i class="bi bi-list fs-4"></i>
        </button>

        <!-- Command Palette Search UI -->
        <div class="nav-search-bar d-none d-md-block" data-bs-toggle="modal" data-bs-target="#globalSearchModal" style="cursor: pointer;">
            <i class="bi bi-search search-icon"></i>
            <input type="text" placeholder="Quick find medicines, patients, invoices..." readonly style="cursor: pointer;">
            <span class="search-shortcut">CTRL + K</span>
        </div>
    </div>

    <!-- Center: Live Branch Status Indicator (Desktop) -->
    <div class="d-none d-xl-flex align-items-center gap-3">
        <div class="pharmacy-status-pill">
            <div class="status-dot-pulse"></div>
            <span class="fw-semibold text-body">Main Dispensary #01</span>
            <span class="text-muted opacity-50">&bull;</span>
            <span class="text-muted small"><i class="bi bi-shield-check text-primary me-1"></i>HIPAA / GxP Verified</span>
        </div>
    </div>

    <!-- Right: Actions & User Profile Menu -->
    <div class="d-flex align-items-center gap-2">
        <!-- Search icon for mobile -->
        <button type="button" class="navbar-action-btn d-md-none" data-bs-toggle="modal" data-bs-target="#globalSearchModal" aria-label="Search" title="Search">
            <i class="bi bi-search"></i>
        </button>

        <!-- Light / Dark Mode Toggle -->
        <button type="button" class="navbar-action-btn theme-toggle-btn" aria-label="Toggle Theme" title="Toggle Theme (Light / Dark)">
            <i class="bi bi-moon-stars-fill text-secondary"></i>
        </button>

        <!-- Fullscreen Option -->
        <button type="button" class="navbar-action-btn d-none d-sm-flex" id="fullscreenToggleBtn" aria-label="Toggle Fullscreen" title="Toggle Fullscreen Mode">
            <i class="bi bi-arrows-fullscreen"></i>
        </button>

        <!-- Notifications Dropdown -->
        <div class="dropdown">
            <button type="button" class="navbar-action-btn position-relative" data-bs-toggle="dropdown" aria-expanded="false" title="System Alerts">
                <i class="bi bi-bell"></i>
                @if(($unreadNotificationCount ?? 0) > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem; padding: 0.22rem 0.4rem;">
                        {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                    </span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg border p-0" style="width: 340px; border-radius: 16px;">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-0 fw-bold">System Alerts</h6>
                        <span class="text-muted small" style="font-size: 0.72rem;">Operational &amp; compliance warnings</span>
                    </div>
                    @if(($unreadNotificationCount ?? 0) > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $unreadNotificationCount }} Unread</span>
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle">All caught up</span>
                    @endif
                </div>
                <div class="list-group list-group-flush" style="max-height: 290px; overflow-y: auto;">
                    @forelse($recentNotifications ?? [] as $notification)
                        <a href="{{ $notification->action_url ?: route('notifications.index') }}" class="list-group-item list-group-item-action p-3 border-bottom {{ $notification->read_at ? 'opacity-75' : '' }}">
                            <div class="d-flex align-items-start gap-2">
                                <span class="badge {{ in_array($notification->priority, ['urgent', 'high']) ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }} p-2 rounded-circle">
                                    <i class="bi {{ $notification->type === 'low_stock' ? 'bi-exclamation-triangle' : ($notification->type === 'approval_request' ? 'bi-shield-check' : 'bi-bell') }}"></i>
                                </span>
                                <div class="flex-grow-1 overflow-hidden">
                                    <p class="mb-1 fw-semibold small text-body text-truncate">{{ $notification->title }}</p>
                                    <p class="mb-0 text-muted text-truncate" style="font-size: 0.75rem;">{{ $notification->message }}</p>
                                    <small class="text-muted opacity-75" style="font-size: 0.68rem;">{{ $notification->created_at ? $notification->created_at->diffForHumans() : 'Recently' }}</small>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-muted">
                            <i class="bi bi-bell-slash fs-3 d-block mb-1 text-muted opacity-50"></i>
                            <span class="small">No active notifications</span>
                        </div>
                    @endforelse
                </div>
                <div class="p-2 border-top text-center bg-body-tertiary">
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold">View All Notifications</a>
                </div>
            </div>
        </div>

        <!-- Vertical Divider -->
        <div class="vr mx-1 my-2 text-muted opacity-25"></div>

        <!-- User Profile Dropdown -->
        @auth
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center gap-2 text-decoration-none p-1 rounded-3" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <div class="d-none d-md-block text-start pe-1">
                        <div class="fw-semibold text-truncate text-body user-profile-name" style="max-width: 140px; font-size: 0.86rem; line-height: 1.2;">
                            {{ auth()->user()->name }}
                        </div>
                        <div class="text-muted text-capitalize user-profile-role" style="font-size: 0.72rem;">
                            {{ auth()->user()->role ? auth()->user()->role->name : 'Staff Member' }}
                        </div>
                    </div>
                    <i class="bi bi-chevron-down text-muted small d-none d-md-inline" style="font-size: 0.75rem;"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border mt-2" style="min-width: 240px; border-radius: 14px;">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-bold text-body">{{ auth()->user()->name }}</div>
                        <div class="text-muted small text-truncate">{{ auth()->user()->email }}</div>
                        <div class="mt-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                <i class="bi bi-shield-check me-1"></i> {{ auth()->user()->role ? auth()->user()->role->name : 'Staff' }}
                            </span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Active</span>
                        </div>
                    </li>
                    <li class="pt-2"><a class="dropdown-item py-2" href="{{ route('profile.index') }}"><i class="bi bi-person me-2 text-primary"></i> My Profile</a></li>
                    <li><a class="dropdown-item py-2" href="{{ route('profile.index') }}#passwordSection"><i class="bi bi-key me-2 text-warning"></i> Change Password</a></li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="dropdown-item py-2 text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i> Log Out
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        @endauth
    </div>
</header>
