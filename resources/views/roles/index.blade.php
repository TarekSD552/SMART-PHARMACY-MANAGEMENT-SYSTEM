@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Roles &amp; Permissions</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Roles &amp; Access Governance</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">RBAC Security Matrix</span>
            </div>
            <p class="text-muted small mb-0">Role-Based Access Control matrix configuring granular module authorizations across View, Create, Edit, Delete, and Approval workflows.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('staff.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-people"></i>
                <span>Staff Directory</span>
            </a>
            <a href="{{ route('roles.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-plus-circle"></i>
                <span>Create Role</span>
            </a>
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Configured Roles</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $roles->count() }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-shield-lock fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-indigo p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Registered Users</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $totalUsers }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-person-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Permissions Defined</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $totalPermissions }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-key fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ROLES TABLE -->
    <div class="card-variant-d p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 60px;">#</th>
                        <th>Role Title</th>
                        <th>Slug Identifier</th>
                        <th>Description &amp; Operational Scope</th>
                        <th class="text-center">Assigned Users</th>
                        <th class="text-center">Active Permissions</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                        <i class="bi bi-shield-check fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-body">{{ $role->name }}</div>
                                        @if($role->is_system)
                                            <span class="badge bg-secondary-subtle text-secondary small">System Core Role</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-body-secondary text-body font-monospace">{{ $role->slug }}</span></td>
                            <td class="text-muted small" style="max-width: 320px;">
                                {{ $role->description }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3">
                                    {{ $role->users_count }} personnel
                                </span>
                            </td>
                            <td class="text-center">
                                @if($role->slug === 'super_admin')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-infinity me-1"></i>All Permissions (Unrestricted)
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                        {{ $role->permissions_count }} / {{ $totalPermissions }} active
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-pharmacy-primary">
                                    <i class="bi bi-sliders me-1"></i> Configure Matrix
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
