@extends('layouts.app')

@section('title', 'My Profile & Account Settings')

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Staff Profile</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">My Profile &amp; Account Settings</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">Account Controls</span>
            </div>
            <p class="text-muted small mb-0">Manage your dispensary account profile, avatar photo, authentication credentials, and active device sessions.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column: User Summary Card, Role & Recent Activity -->
        <div class="col-12 col-lg-4">
            <!-- PROFILE CARD -->
            <div class="card-variant-a card-theme-indigo p-4 text-center mb-4">
                <div class="position-relative d-inline-block mb-3">
                    @if($user->avatar)
                        <img src="{{ asset($user->avatar) }}" alt="{{ $user->name }}" class="rounded-circle shadow object-fit-cover" style="width: 90px; height: 90px; border: 3px solid rgba(255,255,255,0.2);">
                    @else
                        <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center shadow" style="width: 90px; height: 90px; font-size: 2.2rem;">
                            <i class="bi bi-person"></i>
                        </div>
                    @endif
                </div>

                <h4 class="fw-bold mb-1 text-body">{{ $user->name }}</h4>
                <div class="text-muted small mb-3">{{ $user->email }}</div>

                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill">
                        <i class="bi bi-shield-check me-1"></i> {{ $user->role ? $user->role->name : 'Staff Member' }}
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                        <i class="bi bi-check-circle-fill me-1"></i> Active
                    </span>
                </div>

                <div class="border-top pt-3 text-start small">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Staff Code:</span>
                        <span class="fw-semibold font-monospace">{{ $user->staffProfile->employee_code ?? ('#SP-' . str_pad($user->id, 5, '0', STR_PAD_LEFT)) }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Phone Number:</span>
                        <span class="fw-semibold">{{ $user->phone ?? 'Not specified' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Last Login:</span>
                        <span class="fw-semibold">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Current Session' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Last IP Address:</span>
                        <span class="fw-semibold font-monospace">{{ $user->last_login_ip ?? request()->ip() }}</span>
                    </div>
                </div>
            </div>

            <!-- RECENT SECURITY ACTIVITY -->
            <div class="card-variant-d p-4 mb-4">
                <h6 class="fw-bold mb-3 text-body"><i class="bi bi-clock-history text-primary me-2"></i>Recent Account Activity</h6>
                <div class="list-group list-group-flush small">
                    @forelse($recentActivities as $act)
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-primary-subtle text-primary text-uppercase">{{ $act->action }}</span>
                                <span class="text-body ms-1">{{ ucwords(str_replace('_', ' ', $act->module)) }}</span>
                            </div>
                            <small class="text-muted">{{ $act->created_at->diffForHumans() }}</small>
                        </div>
                    @empty
                        <div class="text-muted small py-2 text-center">No recent security events logged.</div>
                    @endforelse
                </div>
            </div>

            <!-- ROLE PRIVILEGES SUMMARY -->
            <div class="card-variant-d p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0 text-body"><i class="bi bi-shield-lock text-primary me-2"></i>Role Privileges</h6>
                    <span class="badge bg-body-secondary text-muted small">{{ $user->role ? $user->role->name : 'Staff' }}</span>
                </div>
                <div class="d-flex flex-wrap gap-1" style="max-height: 200px; overflow-y: auto;">
                    @if($user->isSuperAdmin())
                        <div class="alert alert-primary py-2 px-3 small w-100 mb-0 rounded-3">
                            <i class="bi bi-patch-check-fill me-1"></i> Super Admin has unrestricted access across all clinical and administrative modules.
                        </div>
                    @elseif($user->role && $user->role->permissions->count())
                        @foreach($user->role->permissions as $perm)
                            <span class="badge bg-body-secondary text-body small p-2 rounded-2">
                                <i class="bi bi-check text-success me-1"></i>{{ $perm->name }}
                            </span>
                        @endforeach
                    @else
                        <span class="text-muted small">No direct permissions assigned.</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Column: Personal Details, Password, and Active Sessions -->
        <div class="col-12 col-lg-8">
            <!-- EDIT PROFILE FORM -->
            <div class="card-variant-d p-4 mb-4">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-body">
                    <i class="bi bi-person-lines-fill text-primary"></i> Personal Details &amp; Avatar
                </h5>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="name" class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="email" class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="phone" class="form-label small fw-semibold">Phone Number</label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+880 1700-000000">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="avatar" class="form-label small fw-semibold">Profile Photo (Max 2MB)</label>
                            <input type="file" class="form-control @error('avatar') is-invalid @enderror" id="avatar" name="avatar" accept="image/*">
                            @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-pharmacy-primary">
                                <i class="bi bi-check-circle me-1"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- CHANGE PASSWORD FORM -->
            <div class="card-variant-d p-4 mb-4" id="passwordSection">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-body">
                    <i class="bi bi-shield-lock-fill text-warning"></i> Change Password
                </h5>

                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="current_password" class="form-label small fw-semibold">Current Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" required placeholder="••••••••">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="new_password" class="form-label small fw-semibold">New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="new_password" name="password" required placeholder="Min 8 chars, mixed case, numbers">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="password_confirmation" class="form-label small fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required placeholder="Repeat new password">
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-warning text-dark fw-semibold">
                                <i class="bi bi-key me-1"></i> Update Password
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ACTIVE DEVICE SESSIONS & SECURITY CONTROLS -->
            <div class="card-variant-d p-4">
                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-1 text-body"><i class="bi bi-laptop text-primary me-2"></i>Active Device Sessions</h5>
                        <p class="text-muted small mb-0">Review active browser logins across devices and terminate unauthorized sessions.</p>
                    </div>

                    @if($sessions->count() > 1)
                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#logoutOthersModal">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout Other Sessions
                        </button>
                    @endif
                </div>

                <div class="list-group list-group-flush">
                    @forelse($sessions as $sess)
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle p-2 bg-body-tertiary text-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                    <i class="bi bi-display fs-5"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-body small">
                                        {{ $sess['browser'] }} &bull; <span class="font-monospace text-muted">{{ $sess['ip_address'] }}</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        Last active: {{ $sess['last_active']->diffForHumans() }}
                                    </div>
                                </div>
                            </div>
                            <div>
                                @if($sess['is_current'])
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">This Device</span>
                                @else
                                    <span class="badge bg-body-secondary text-muted rounded-pill px-2 py-1">Active</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-3 text-center text-muted small">
                            Current session active.
                        </div>
                    @endforelse
                </div>

                <!-- LOGOUT OTHER DEVICES MODAL -->
                <div class="modal fade" id="logoutOthersModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content card-variant-d text-start">
                            <form method="POST" action="{{ route('profile.sessions.logout-others') }}">
                                @csrf
                                <div class="modal-header border-bottom">
                                    <h5 class="modal-title fw-bold text-danger"><i class="bi bi-shield-x me-2"></i>Logout Other Sessions</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="small text-muted mb-3">Please enter your current password to terminate all other active browser sessions across your devices.</p>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Current Password <span class="text-danger">*</span></label>
                                        <input type="password" name="password" class="form-control" required placeholder="Enter password to confirm">
                                    </div>
                                </div>
                                <div class="modal-footer border-top">
                                    <button type="button" class="btn btn-pharmacy-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger btn-sm px-3">Confirm Logout All</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
