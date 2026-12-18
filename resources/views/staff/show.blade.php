@extends('layouts.app')

@section('title', 'Staff Details - ' . $staff->name)

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('staff.index') }}" class="text-decoration-none">Staff Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $staff->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body">{{ $staff->name }}</h1>
                <span class="badge bg-body-secondary text-body font-monospace px-3 py-1">
                    {{ $staff->staffProfile->employee_code ?? 'STF-UNSET' }}
                </span>
                @if($staff->status === 'active')
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                @elseif($staff->status === 'suspended')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Suspended</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                @endif
            </div>
            <p class="text-muted small mb-0">Detailed human resources profile, administrative permissions, employment record, and security audit log.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('staff.edit', $staff) }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-pencil me-1"></i>Edit Profile
            </a>
            <a href="{{ route('staff.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i>Staff Directory
            </a>
        </div>
    </div>

    <!-- METRICS ROW -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Assigned Role</div>
                        <div class="h5 fw-bold mb-0 text-body">{{ $staff->role->name ?? 'No Role' }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-shield-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Sales Processed</div>
                        <div class="h4 fw-bold mb-0 text-body">{{ number_format($stats['sales_count']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cart-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Purchases Handled</div>
                        <div class="h4 fw-bold mb-0 text-body">{{ number_format($stats['purchases_count']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-truck fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Cash Register Shifts</div>
                        <div class="h4 fw-bold mb-0 text-body">{{ number_format($stats['shifts_count']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN PROFILE DETAILS -->
    <div class="row g-4">
        <div class="col-lg-4">
            <!-- AVATAR & QUICK IDENTITY -->
            <div class="card-variant-d p-4 text-center mb-4">
                <div class="position-relative d-inline-block mb-3">
                    @if($staff->avatar)
                        <img src="{{ asset($staff->avatar) }}" alt="{{ $staff->name }}" class="rounded-circle shadow-sm object-fit-cover" style="width: 100px; height: 100px; border: 3px solid var(--border-color);">
                    @else
                        <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 100px; height: 100px; font-size: 2.5rem;">
                            <i class="bi bi-person"></i>
                        </div>
                    @endif
                </div>
                <h4 class="fw-bold mb-1 text-body">{{ $staff->name }}</h4>
                <p class="text-muted small mb-2">{{ $staff->email }}</p>
                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1">
                        {{ $staff->role->name ?? 'Staff' }}
                    </span>
                    <span class="badge bg-body-secondary text-body font-monospace px-3 py-1">
                        {{ $staff->staffProfile->employee_code ?? 'EMP' }}
                    </span>
                </div>

                <hr class="opacity-25 my-3">

                <div class="text-start">
                    <div class="mb-2 d-flex justify-content-between">
                        <span class="text-muted small">Status:</span>
                        <span class="fw-semibold small text-capitalize">{{ $staff->status }}</span>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span class="text-muted small">Last Login:</span>
                        <span class="small">{{ $staff->last_login_at ? $staff->last_login_at->format('M d, Y h:i A') : 'Never' }}</span>
                    </div>
                    <div class="mb-2 d-flex justify-content-between">
                        <span class="text-muted small">Account Created:</span>
                        <span class="small">{{ $staff->created_at->format('M d, Y') }}</span>
                    </div>
                </div>
            </div>

            <!-- CONTACT DETAILS -->
            <div class="card-variant-d p-4">
                <h6 class="fw-bold mb-3 text-body"><i class="bi bi-telephone text-primary me-2"></i>Contact Information</h6>
                <ul class="list-unstyled mb-0 small">
                    <li class="mb-2 d-flex align-items-center gap-2">
                        <i class="bi bi-envelope text-muted"></i>
                        <span class="text-body">{{ $staff->email }}</span>
                    </li>
                    <li class="mb-2 d-flex align-items-center gap-2">
                        <i class="bi bi-phone text-muted"></i>
                        <span class="text-body">{{ $staff->phone ?: 'Not provided' }}</span>
                    </li>
                    <li class="mb-2 d-flex align-items-center gap-2">
                        <i class="bi bi-telephone-plus text-muted"></i>
                        <span class="text-body">Emergency: {{ $staff->staffProfile->emergency_contact ?? 'Not provided' }}</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-geo-alt text-muted mt-1"></i>
                        <span class="text-body">{{ $staff->staffProfile->address ?: 'Address not on file' }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- EMPLOYMENT & HR RECORD -->
            <div class="card-variant-d p-4 mb-4">
                <h5 class="fw-bold mb-3 text-body"><i class="bi bi-briefcase text-primary me-2"></i>Employment &amp; Designation</h5>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Department</span>
                            <span class="fw-semibold text-body">{{ $staff->staffProfile->department->name ?? 'Unassigned' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Designation</span>
                            <span class="fw-semibold text-body">{{ $staff->staffProfile->designation->name ?? 'Unassigned' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Joining Date</span>
                            <span class="fw-semibold text-body">{{ $staff->staffProfile && $staff->staffProfile->joining_date ? $staff->staffProfile->joining_date->format('M d, Y') : 'Not recorded' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Qualification</span>
                            <span class="fw-semibold text-body">{{ $staff->staffProfile->qualification ?? 'Not recorded' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">National ID / NID</span>
                            <span class="fw-semibold text-body">{{ $staff->staffProfile->national_id ?? 'Not recorded' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-body-tertiary">
                            <span class="text-muted small d-block mb-1">Salary Reference</span>
                            <span class="fw-semibold text-body">
                                @if($staff->staffProfile && $staff->staffProfile->salary)
                                    ৳{{ number_format($staff->staffProfile->salary, 2) }} / mo
                                @else
                                    Not specified
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RECENT SECURITY & AUDIT ACTIVITY -->
            <div class="card-variant-d p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-body"><i class="bi bi-clock-history text-primary me-2"></i>Recent Activity &amp; Audit Trail</h5>
                    <span class="badge bg-body-secondary text-muted">{{ count($recentAudits) }} Events</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Timestamp</th>
                                <th>Action</th>
                                <th>Module</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentAudits as $audit)
                                <tr>
                                    <td>{{ $audit->created_at->format('M d, Y h:i A') }}</td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary text-uppercase">{{ $audit->action }}</span>
                                    </td>
                                    <td>{{ ucwords(str_replace('_', ' ', $audit->module)) }}</td>
                                    <td class="font-monospace text-muted">{{ $audit->ip_address ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        No recent audit records found for this account.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
