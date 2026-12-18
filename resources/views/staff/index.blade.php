@extends('layouts.app')

@section('title', 'Staff Management')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Staff Management</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Staff &amp; Human Resources</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Personnel Directory</span>
            </div>
            <p class="text-muted small mb-0">Manage pharmacy staff accounts, assigned administrative roles, departments, employee IDs, and login access status.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('roles.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-shield-lock"></i>
                <span>Roles &amp; Permissions</span>
            </a>
            <a href="{{ route('staff.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-person-plus"></i>
                <span>Add Staff Member</span>
            </a>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-indigo p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Staff Personnel</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['total'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Personnel</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['active'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Suspended Accounts</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['inactive'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-pause-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Configured Roles</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['roles_count'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-shield-lock fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER / SEARCH PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('staff.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search staff name, email, employee ID..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3 col-lg-3">
                <select name="role_id" class="form-select">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ request('role_id') == $role->id ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-3">
                <select name="department_id" class="form-select">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-lg-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="col-md-2 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'role_id', 'department_id', 'status']))
                    <a href="{{ route('staff.index') }}" class="btn btn-pharmacy-secondary px-3" title="Reset Filters">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- DATA TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 50px;">#</th>
                        <th>Staff Member</th>
                        <th>Employee ID</th>
                        <th>Access Role</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Last Login</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffMembers as $staff)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($staffMembers->currentPage() - 1) * $staffMembers->perPage() }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($staff->avatar)
                                        <img src="{{ asset($staff->avatar) }}" alt="{{ $staff->name }}" class="rounded-circle object-fit-cover" style="width: 38px; height: 38px;">
                                    @else
                                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                            <i class="bi bi-person fs-5"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="fw-semibold text-body">{{ $staff->name }}</div>
                                        <div class="text-muted small">{{ $staff->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-body-secondary text-body font-monospace">
                                    {{ $staff->staffProfile->employee_code ?? 'EMP-UNSET' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">
                                    {{ $staff->role->name ?? 'No Role' }}
                                </span>
                            </td>
                            <td>
                                <span class="text-body small">{{ $staff->staffProfile->department->name ?? '—' }}</span>
                            </td>
                            <td>
                                <span class="text-body small">{{ $staff->staffProfile->designation->name ?? '—' }}</span>
                            </td>
                            <td class="small text-muted">
                                {{ $staff->last_login_at ? $staff->last_login_at->diffForHumans() : 'Never logged in' }}
                            </td>
                            <td class="text-center">
                                @if($staff->status === 'active')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                                @elseif($staff->status === 'suspended')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Suspended</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('staff.show', $staff) }}" class="btn btn-outline-primary" title="View Staff Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('staff.edit', $staff) }}" class="btn btn-outline-secondary" title="Edit Staff Profile">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @if(auth()->id() !== $staff->id && !$staff->isSuperAdmin())
                                        <button type="button" class="btn btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteStaffModal{{ $staff->id }}" 
                                            title="Delete Staff Account">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>

                                <!-- DELETE CONFIRMATION MODAL -->
                                @if(auth()->id() !== $staff->id && !$staff->isSuperAdmin())
                                    <div class="modal fade text-start" id="deleteStaffModal{{ $staff->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content shadow-lg border">
                                                <div class="modal-header border-0 pb-0">
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body text-center pt-0 px-4">
                                                    <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                                        <i class="bi bi-exclamation-triangle fs-3"></i>
                                                    </div>
                                                    <h5 class="fw-bold mb-2">Delete Staff Account?</h5>
                                                    <p class="text-muted small mb-3">
                                                        Are you sure you want to remove <strong>"{{ $staff->name }}"</strong>? This user account and associated profile will be permanently deleted if no sales or shift records exist.
                                                    </p>
                                                    <div class="alert alert-info small text-start mb-0">
                                                        <i class="bi bi-shield-check me-1"></i> If this staff member has recorded sales, purchases, or register shifts, deletion is prevented to protect audit integrity.
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-0 justify-content-center pt-0 pb-4">
                                                    <button type="button" class="btn btn-pharmacy-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <form method="POST" action="{{ route('staff.destroy', $staff) }}" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger px-4">Confirm Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="bi bi-people fs-1"></i></div>
                                <h6 class="fw-semibold text-body">No Staff Members Found</h6>
                                <p class="text-muted small mb-3">Add pharmacists, dispensary cashiers, and inventory officers.</p>
                                <a href="{{ route('staff.create') }}" class="btn btn-sm btn-pharmacy-primary">
                                    <i class="bi bi-plus-lg"></i> Add Staff Member
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffMembers->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $staffMembers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
