@extends('layouts.app')

@section('title', 'Prescriptions Management')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Prescriptions Management</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1" style="font-size: 0.72rem;">Digital Rx Records</span>
            </div>
            <p class="text-muted small mb-0">
                Track doctor prescriptions, patient medication schedules, dosage instructions, and dispensing history.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('prescriptions.create') }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-file-earmark-medical me-1"></i> New Prescription
            </a>
            <a href="{{ route('pos') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-cart-plus text-primary me-1"></i> Open POS Terminal
            </a>
        </div>
    </div>

    <!-- METRIC CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center">
                <span class="text-muted small d-block mb-1">Total Prescriptions</span>
                <span class="fs-4 fw-bold text-body">{{ $counts['total'] }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-warning">
                <span class="text-muted small d-block mb-1">Pending Dispensing</span>
                <span class="fs-4 fw-bold text-warning">{{ $counts['pending'] }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-info">
                <span class="text-muted small d-block mb-1">Partially Dispensed</span>
                <span class="fs-4 fw-bold text-info">{{ $counts['partially_dispensed'] }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="pharmacy-card p-3 text-center border-start border-4 border-success">
                <span class="text-muted small d-block mb-1">Fully Dispensed</span>
                <span class="fs-4 fw-bold text-success">{{ $counts['dispensed'] }}</span>
            </div>
        </div>
    </div>

    <!-- SEARCH & FILTER -->
    <div class="pharmacy-card p-3 mb-4 shadow-sm">
        <form method="GET" action="{{ route('prescriptions') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-lg-7">
                <label class="form-label small text-muted mb-1">Search Patient, Doctor, or Rx Number</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Rx number, patient name, doctor..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-3">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="partially_dispensed" {{ request('status') === 'partially_dispensed' ? 'selected' : '' }}>Partially Dispensed</option>
                    <option value="dispensed" {{ request('status') === 'dispensed' ? 'selected' : '' }}>Dispensed</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('prescriptions') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- PRESCRIPTIONS TABLE -->
    <div class="table-container-3d">
        <div class="card-header-clean d-flex justify-content-between align-items-center">
            <div class="card-title-clean">
                <i class="bi bi-file-earmark-medical text-primary"></i> Prescription Registry ({{ $prescriptions->total() }} Records)
            </div>
        </div>
        <div class="table-responsive">
            <table class="table pharmacy-table align-middle">
                <thead>
                    <tr>
                        <th>Rx Number</th>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Doctor / Hospital</th>
                        <th class="text-center">Medicines</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($prescriptions as $rx)
                        <tr>
                            <td>
                                <a href="{{ route('prescriptions.show', $rx->id) }}" class="fw-bold text-primary font-monospace text-decoration-none">
                                    {{ $rx->prescription_number }} <i class="bi bi-box-arrow-up-right small"></i>
                                </a>
                            </td>
                            <td class="small text-muted">{{ $rx->prescription_date?->format('M d, Y') ?? '—' }}</td>
                            <td>
                                <div class="fw-semibold text-body">{{ $rx->patient_name }}</div>
                                @if($rx->patient_phone)
                                    <div class="text-muted small" style="font-size: 0.72rem;">{{ $rx->patient_phone }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-body">{{ $rx->doctor_name ?? '—' }}</div>
                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $rx->doctor_hospital ?? 'General Practice' }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-soft-info">{{ $rx->items->count() }} items</span>
                            </td>
                            <td class="text-center">
                                @php
                                    $stColor = match($rx->status) {
                                        'dispensed' => 'success',
                                        'partially_dispensed' => 'info',
                                        'cancelled' => 'danger',
                                        default => 'warning'
                                    };
                                @endphp
                                <span class="badge badge-soft-{{ $stColor }} px-2 py-1">
                                    {{ ucfirst(str_replace('_', ' ', $rx->status)) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('prescriptions.show', $rx->id) }}" class="btn btn-sm btn-pharmacy-secondary py-1 px-3">
                                    View Rx
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-file-earmark-medical fs-2 d-block mb-2 opacity-50"></i>
                                No prescriptions found matching the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($prescriptions->hasPages())
            <div class="p-3 border-top">
                {{ $prescriptions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
