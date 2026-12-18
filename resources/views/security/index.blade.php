@extends('layouts.app')

@section('title', 'Security Center & Hardening')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Security Center</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Security Center &amp; Access Controls</h1>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Enterprise Hardening</span>
            </div>
            <p class="text-muted small mb-0">Defense-in-depth security governance, two-factor authentication, failed login auditing, IP restrictions, and session control.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('security.events') }}" class="btn btn-outline-danger">
                <i class="bi bi-shield-shaded me-1"></i> View Security Events
            </a>
            <a href="{{ route('security.failed-logins') }}" class="btn btn-outline-secondary">
                <i class="bi bi-person-x me-1"></i> Failed Logins Log
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Users</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['active_users']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-danger p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Failed Logins Today</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['failed_logins_today']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-shield-slash fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">2FA Enrolled</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['users_with_2fa']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-phone fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-amber p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Suspended Accounts</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['locked_accounts']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-person-lock fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-rose p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Suspicious Events (7d)</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['suspicious_events_7d']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-2">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Password Rotations (30d)</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['password_changes_30d']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-key fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2FA SELF SERVICE CARD -->
    <div class="card-variant-d p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="p-3 rounded-circle {{ $twoFactorEnabled ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">
                    <i class="bi {{ $twoFactorEnabled ? 'bi-shield-check' : 'bi-shield-exclamation' }} fs-2"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1 text-body">Two-Factor Authentication (TOTP Authenticator)</h5>
                    <p class="text-muted small mb-0">
                        @if($twoFactorEnabled)
                            <span class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i>Active</span> — Your account is protected with Google Authenticator / Microsoft Authenticator / Authy.
                        @else
                            <span class="text-warning fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i>Not Enabled</span> — Protect your administrative privileges by enforcing TOTP token verification.
                        @endif
                    </p>
                </div>
            </div>
            <div>
                @if($twoFactorEnabled)
                    <form action="{{ route('security.2fa.disable') }}" method="POST" onsubmit="return confirm('Are you sure you want to deactivate 2FA on your account?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-shield-x me-1"></i> Deactivate 2FA
                        </button>
                    </form>
                @else
                    <a href="{{ route('security.2fa.setup') }}" class="btn btn-success fw-semibold">
                        <i class="bi bi-qr-code-scan me-1"></i> Configure 2FA Now
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- CONFIGURATION & POLICIES ROW -->
    <div class="row g-4 mb-4">
        <!-- PASSWORD POLICY -->
        <div class="col-lg-4">
            <div class="card-variant-d p-4 h-100">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-lock-fill me-2 text-primary"></i>Password Policy</h5>
                <form action="{{ route('security.password-policy.update') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Minimum Password Length</label>
                        <input type="number" name="min_length" class="form-control" min="8" max="32" value="{{ $passwordPolicy['min_length'] ?? 8 }}" required>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="require_uppercase" value="1" id="reqUpper" {{ ($passwordPolicy['require_uppercase'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="reqUpper">Require Uppercase Letter (A–Z)</label>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="require_numeric" value="1" id="reqNum" {{ ($passwordPolicy['require_numeric'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="reqNum">Require Numeric Digit (0–9)</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="require_special" value="1" id="reqSpecial" {{ ($passwordPolicy['require_special'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="reqSpecial">Require Special Symbol (!@#$%...)</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Update Password Policy</button>
                </form>
            </div>
        </div>

        <!-- LOGIN RATE LIMITING & LOCKOUT -->
        <div class="col-lg-4">
            <div class="card-variant-d p-4 h-100">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-slash me-2 text-danger"></i>Brute-Force Throttling</h5>
                <form action="{{ route('security.login-throttling.update') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Max Failed Attempts (Before Throttling)</label>
                        <input type="number" name="max_attempts" class="form-control" min="3" max="20" value="{{ $loginThrottling['max_attempts'] ?? 5 }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Throttle Decay Window (Minutes)</label>
                        <input type="number" name="decay_minutes" class="form-control" min="1" max="60" value="{{ $loginThrottling['decay_minutes'] ?? 1 }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Account Lockout Threshold (Strict Lock)</label>
                        <input type="number" name="lockout_threshold" class="form-control" min="5" max="50" value="{{ $loginThrottling['lockout_threshold'] ?? 10 }}" required>
                        <div class="form-text small">Account is suspended after repeated malicious attempts.</div>
                    </div>

                    <button type="submit" class="btn btn-danger w-100 fw-semibold">Save Throttling Parameters</button>
                </form>
            </div>
        </div>

        <!-- IP RESTRICTION / ALLOWLIST -->
        <div class="col-lg-4">
            <div class="card-variant-d p-4 h-100">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-hdd-network me-2 text-teal"></i>IP Restriction Allowlist</h5>
                <form action="{{ route('security.ip-allowlist.update') }}" method="POST">
                    @csrf
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="enabled" value="1" id="ipAllowlistEnabled" {{ ($ipAllowlist['enabled'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold small" for="ipAllowlistEnabled">Enforce IP Allowlist for Admin Panel</label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Allowed IP Addresses (Comma Separated)</label>
                        <textarea name="ips" class="form-control font-monospace small" rows="3" placeholder="127.0.0.1, ::1, 192.168.1.100">{{ implode(', ', $ipAllowlist['ips'] ?? ['127.0.0.1', '::1']) }}</textarea>
                        <div class="form-text small">Loopback IPs (127.0.0.1 and ::1) are strictly preserved to avoid Super Admin lockout.</div>
                    </div>

                    <button type="submit" class="btn btn-teal text-white w-100 fw-semibold" style="background-color: #0d9488;">Update IP Allowlist</button>
                </form>
            </div>
        </div>
    </div>

    <!-- RECENT SECURITY AUDIT TRAIL -->
    <div class="card-variant-d p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
            <div>
                <h5 class="fw-bold mb-1 text-body"><i class="bi bi-activity me-2 text-danger"></i>Recent Critical Security Events</h5>
                <p class="text-muted small mb-0">High-fidelity tracking of logins, policy modifications, 2FA alterations, and session actions.</p>
            </div>
            <a href="{{ route('security.events') }}" class="btn btn-sm btn-outline-secondary">View All Logs</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light">
                    <tr>
                        <th>Time</th>
                        <th>Event Type</th>
                        <th>Severity</th>
                        <th>Actor</th>
                        <th>IP Address</th>
                        <th>User Agent Summary</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentEvents as $evt)
                        <tr>
                            <td>
                                <div>{{ $evt->created_at->format('d M Y') }}</div>
                                <div class="text-muted small">{{ $evt->created_at->format('h:i:s A') }}</div>
                            </td>
                            <td class="fw-bold font-monospace">{{ $evt->event_type }}</td>
                            <td>
                                @if($evt->severity === 'CRITICAL')
                                    <span class="badge bg-danger">CRITICAL</span>
                                @elseif($evt->severity === 'HIGH')
                                    <span class="badge bg-danger-subtle text-danger">HIGH</span>
                                @elseif($evt->severity === 'MEDIUM')
                                    <span class="badge bg-warning-subtle text-warning">MEDIUM</span>
                                @elseif($evt->severity === 'LOW')
                                    <span class="badge bg-info-subtle text-info">LOW</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">INFO</span>
                                @endif
                            </td>
                            <td>{{ $evt->user->name ?? 'System / Anonymous' }}</td>
                            <td class="font-monospace">{{ $evt->ip_address }}</td>
                            <td class="text-muted small">{{ Str::limit($evt->user_agent, 45) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No security events recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
