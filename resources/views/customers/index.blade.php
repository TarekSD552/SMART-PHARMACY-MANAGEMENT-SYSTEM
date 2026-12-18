@extends('layouts.app')

@section('title', 'Customers & Patients')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Customers</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Patient &amp; Customer Registry</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Client Profiles</span>
            </div>
            <p class="text-muted small mb-0">Manage customer records, pharmacy prescription clients, loyalty reward balances, and accounts receivable credit limits.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('customers.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-person-plus"></i>
                <span>Add Customer</span>
            </a>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-violet p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Registered Clients</div>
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
                        <div class="text-muted small fw-medium">Active Accounts</div>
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
                        <div class="text-muted small fw-medium">Inactive Clients</div>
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
                        <div class="text-muted small fw-medium">Total Loyalty Points</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_loyalty_points']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-tag fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER / SEARCH PANEL -->
    <div class="card-variant-d p-3 mb-4">
        <form method="GET" action="{{ route('customers.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search name, customer code, phone, or email..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3 col-lg-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                </select>
            </div>
            <div class="col-md-2 col-lg-2">
                <select name="gender" class="form-select">
                    <option value="">All Genders</option>
                    <option value="male" {{ request('gender') === 'male' ? 'selected' : '' }}>Male</option>
                    <option value="female" {{ request('gender') === 'female' ? 'selected' : '' }}>Female</option>
                    <option value="other" {{ request('gender') === 'other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>
            <div class="col-md-2 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-pharmacy-primary w-100">
                    <i class="bi bi-filter"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'gender']))
                    <a href="{{ route('customers.index') }}" class="btn btn-pharmacy-secondary px-3" title="Reset Filters">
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
                        <th>Customer / Patient</th>
                        <th>Phone / Email</th>
                        <th>Gender / Blood</th>
                        <th>Credit Limit</th>
                        <th>Loyalty Points</th>
                        <th class="text-center">Prescriptions</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration + ($customers->currentPage() - 1) * $customers->perPage() }}</td>
                            <td>
                                <div class="fw-semibold text-body">
                                    <a href="{{ route('customers.show', $customer) }}" class="text-decoration-none text-body hover-primary">
                                        {{ $customer->name }}
                                    </a>
                                </div>
                                <span class="badge bg-body-secondary text-body font-monospace">{{ $customer->customer_code }}</span>
                            </td>
                            <td>
                                <div class="small text-body">{{ $customer->phone }}</div>
                                @if($customer->email)
                                    <div class="small text-muted">{{ $customer->email }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="text-body small text-capitalize">{{ $customer->gender ?: '—' }}</span>
                                @if($customer->blood_group)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">{{ $customer->blood_group }}</span>
                                @endif
                            </td>
                            <td>
                                @if($customer->credit_limit > 0)
                                    <span class="text-body fw-medium">${{ number_format($customer->credit_limit, 2) }}</span>
                                @else
                                    <span class="text-muted small">No credit</span>
                                @endif
                            </td>
                            <td>
                                @if($customer->is_loyalty_eligible)
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">
                                        {{ number_format($customer->loyalty_points) }} pts
                                    </span>
                                @else
                                    <span class="text-muted small">Ineligible</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info-subtle text-info rounded-pill px-3">
                                    {{ $customer->prescriptions_count }} Rx
                                </span>
                            </td>
                            <td class="text-center">
                                @if($customer->status === 'active')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-primary" title="View Patient Profile">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline-secondary" title="Edit Customer">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteCustomerModal{{ $customer->id }}" 
                                        title="Delete Customer">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>

                                <!-- DELETE CONFIRMATION MODAL -->
                                <div class="modal fade text-start" id="deleteCustomerModal{{ $customer->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content shadow-lg border">
                                            <div class="modal-header border-0 pb-0">
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body text-center pt-0 px-4">
                                                <div class="rounded-circle bg-danger-subtle text-danger mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                                    <i class="bi bi-exclamation-triangle fs-3"></i>
                                                </div>
                                                <h5 class="fw-bold mb-2">Delete Customer Profile?</h5>
                                                <p class="text-muted small mb-3">
                                                    Are you sure you want to remove <strong>"{{ $customer->name }}"</strong> (Code: {{ $customer->customer_code }})?
                                                </p>
                                                <div class="alert alert-info small text-start mb-0">
                                                    <i class="bi bi-shield-check me-1"></i> Clients with past dispensary sales or active prescriptions are safely protected against deletion.
                                                </div>
                                            </div>
                                            <div class="modal-footer border-0 justify-content-center pt-0 pb-4">
                                                <button type="button" class="btn btn-pharmacy-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                                                <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="d-inline">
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
                            <td colspan="9" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="bi bi-people fs-1"></i></div>
                                <h6 class="fw-semibold text-body">No Customers or Patients Found</h6>
                                <p class="text-muted small mb-3">Register pharmacy customers, patient contacts, and loyalty accounts.</p>
                                <a href="{{ route('customers.create') }}" class="btn btn-sm btn-pharmacy-primary">
                                    <i class="bi bi-plus-lg"></i> Add Customer
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
