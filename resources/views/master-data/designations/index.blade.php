@extends('layouts.app')

@section('title', 'Designations')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('master-data.index') }}" class="text-decoration-none">Master Data</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Designations</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Staff Designations</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Job Titles</span>
            </div>
            <p class="text-muted small mb-0">Professional staff job designations: Senior Pharmacist, Cashier, Inventory Officer, Pharmacy Manager.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('master-data.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Master Data Hub</span>
            </a>
            <button type="button" class="btn btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#createDesignationModal">
                <i class="bi bi-plus-lg"></i>
                <span>Add Designation</span>
            </button>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-violet p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Designations</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $stats['total'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-award fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Designations</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $stats['active'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card-variant-a card-theme-orange p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Inactive Designations</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $stats['inactive'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-pause-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER / SEARCH PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('master-data.designations.index') }}" class="row g-2 align-items-center">
            <div class="col-md-6 col-lg-7">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search designations by title or code..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3 col-lg-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                </select>
            </div>
            <div class="col-md-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('master-data.designations.index') }}" class="btn btn-pharmacy-secondary px-3" title="Reset Filters">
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
                        <th class="ps-3" style="width: 60px;">#</th>
                        <th>Designation Title</th>
                        <th>Code</th>
                        <th>Description</th>
                        <th class="text-center">Staff Assigned</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($designations as $designation)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($designations->currentPage() - 1) * $designations->perPage() }}</td>
                            <td>
                                <div class="fw-semibold text-body">{{ $designation->name }}</div>
                            </td>
                            <td><span class="badge bg-body-secondary text-body font-monospace">{{ $designation->code }}</span></td>
                            <td class="text-muted small" style="max-width: 320px;">
                                {{ $designation->description ?: '—' }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3">
                                    {{ $designation->staff_profiles_count }} staff
                                </span>
                            </td>
                            <td class="text-center">
                                @if($designation->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-check2-circle me-1"></i>Active
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">
                                        <i class="bi bi-pause-fill me-1"></i>Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editDesigModal{{ $designation->id }}" 
                                        title="Edit Designation">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteDesigModal{{ $designation->id }}" 
                                        title="Delete Designation">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <!-- EDIT MODAL -->
                                <div class="modal fade text-start" id="editDesigModal{{ $designation->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content shadow-lg border">
                                            <form method="POST" action="{{ route('master-data.designations.update', $designation) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Staff Designation</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Designation Title <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ old('name', $designation->name) }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Designation Code <span class="text-danger">*</span></label>
                                                        <input type="text" name="code" class="form-control" value="{{ old('code', $designation->code) }}" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Description</label>
                                                        <textarea name="description" class="form-control" rows="2">{{ old('description', $designation->description) }}</textarea>
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeDesigEdit{{ $designation->id }}" {{ $designation->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label fw-semibold" for="activeDesigEdit{{ $designation->id }}">Designation is Active</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-pharmacy-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-pharmacy-primary">Update Designation</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- DELETE CONFIRMATION MODAL -->
                                <div class="modal fade text-start" id="deleteDesigModal{{ $designation->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content shadow-lg border">
                                            <div class="modal-header border-0 pb-0">
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body text-center pt-0 px-4">
                                                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                                    <i class="bi bi-exclamation-triangle fs-3"></i>
                                                </div>
                                                <h5 class="fw-bold mb-2">Delete Designation?</h5>
                                                <p class="text-muted small mb-3">
                                                    Are you sure you want to remove <strong>"{{ $designation->name }}"</strong>?
                                                </p>
                                                @if($designation->staff_profiles_count > 0)
                                                    <div class="alert alert-warning small text-start mb-0">
                                                        <i class="bi bi-info-circle me-1"></i> Notice: <strong>{{ $designation->staff_profiles_count }}</strong> staff member(s) hold this designation. Deletion will be rejected by safe constraints.
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="modal-footer border-0 justify-content-center pt-0 pb-4">
                                                <button type="button" class="btn btn-pharmacy-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                                                <form method="POST" action="{{ route('master-data.designations.destroy', $designation) }}" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger px-4">Confirm Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="bi bi-award fs-1"></i></div>
                                <h6 class="fw-semibold text-body">No Designations Found</h6>
                                <p class="text-muted small mb-3">Define job titles and staff designations for staff roles.</p>
                                <button type="button" class="btn btn-sm btn-pharmacy-primary" data-bs-toggle="modal" data-bs-target="#createDesignationModal">
                                    <i class="bi bi-plus-lg"></i> Add Designation
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($designations->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $designations->links() }}
            </div>
        @endif
    </div>
</div>

<!-- CREATE DESIGNATION MODAL -->
<div class="modal fade" id="createDesignationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border">
            <form method="POST" action="{{ route('master-data.designations.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Add Staff Designation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Designation Title <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., Senior Pharmacist, Cashier, Operations Manager" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Designation Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="e.g., SR-PHARM, CASH, MGR, INV-OFF" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Responsibilities and scope..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeDesigCreate" checked>
                        <label class="form-check-label fw-semibold" for="activeDesigCreate">Designation is Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-pharmacy-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-pharmacy-primary">Save Designation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
