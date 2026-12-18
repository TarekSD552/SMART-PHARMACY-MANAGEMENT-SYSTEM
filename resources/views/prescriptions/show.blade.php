@extends('layouts.app')

@section('title', 'Prescription ' . $prescription->prescription_number)

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('prescriptions') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Prescriptions">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h1 class="h3 fw-bold mb-0 text-body font-monospace">{{ $prescription->prescription_number }}</h1>
                    @php
                        $stColor = match($prescription->status) {
                            'dispensed' => 'success',
                            'partially_dispensed' => 'info',
                            'cancelled' => 'danger',
                            default => 'warning'
                        };
                    @endphp
                    <span class="badge badge-soft-{{ $stColor }} px-3 py-1">
                        {{ ucfirst(str_replace('_', ' ', $prescription->status)) }}
                    </span>
                </div>
                <p class="text-muted small mb-0">Issued on {{ $prescription->prescription_date?->format('M d, Y') ?? '—' }}</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('pos', ['customer_id' => $prescription->customer_id]) }}" class="btn btn-pharmacy-primary">
                <i class="bi bi-cart-plus me-1"></i> Dispense in POS
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 mb-3">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
        </div>
    @endif

    <div class="row g-4">
        <!-- Patient & Doctor Card -->
        <div class="col-12 col-lg-4">
            <div class="pharmacy-card p-4 shadow-sm mb-4">
                <h5 class="fw-bold mb-3 text-body border-bottom pb-2">
                    <i class="bi bi-person text-primary me-2"></i> Patient Information
                </h5>
                <div class="mb-2">
                    <span class="text-muted small d-block">Patient Name</span>
                    <span class="fw-bold fs-6 text-body">{{ $prescription->patient_name }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted small d-block">Phone</span>
                    <span class="text-body">{{ $prescription->patient_phone ?? '—' }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted small d-block">Age</span>
                    <span class="text-body">{{ $prescription->patient_age ?? '—' }}</span>
                </div>
                @if($prescription->customer)
                    <div class="mb-2">
                        <span class="text-muted small d-block">Linked Account</span>
                        <a href="{{ route('customers.show', $prescription->customer->id) }}" class="text-primary fw-semibold text-decoration-none">
                            {{ $prescription->customer->name }} &rarr;
                        </a>
                    </div>
                @endif
            </div>

            <div class="pharmacy-card p-4 shadow-sm mb-4">
                <h5 class="fw-bold mb-3 text-body border-bottom pb-2">
                    <i class="bi bi-hospital text-info me-2"></i> Prescriber
                </h5>
                <div class="mb-2">
                    <span class="text-muted small d-block">Doctor</span>
                    <span class="fw-bold text-body">{{ $prescription->doctor_name ?? '—' }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted small d-block">Hospital / Clinic</span>
                    <span class="text-body">{{ $prescription->doctor_hospital ?? '—' }}</span>
                </div>
                <div class="mb-0">
                    <span class="text-muted small d-block">Recorded By</span>
                    <span class="text-body small">{{ $prescription->creator?->name ?? 'System' }}</span>
                </div>
            </div>

            <!-- Status Control -->
            <div class="pharmacy-card p-4 shadow-sm">
                <h6 class="fw-bold mb-2 text-body">Update Status</h6>
                <form method="POST" action="{{ route('prescriptions.status', $prescription->id) }}">
                    @csrf
                    @method('PATCH')
                    <div class="d-flex gap-2">
                        <select name="status" class="form-select form-select-sm">
                            <option value="pending" {{ $prescription->status === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="partially_dispensed" {{ $prescription->status === 'partially_dispensed' ? 'selected' : '' }}>Partially Dispensed</option>
                            <option value="dispensed" {{ $prescription->status === 'dispensed' ? 'selected' : '' }}>Dispensed</option>
                            <option value="cancelled" {{ $prescription->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Prescribed Items Table -->
        <div class="col-12 col-lg-8">
            <div class="table-container-3d mb-4">
                <div class="card-header-clean">
                    <div class="card-title-clean">
                        <i class="bi bi-capsule text-success"></i> Prescribed Medications ({{ $prescription->items->count() }} Items)
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table pharmacy-table align-middle">
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Dosage &amp; Frequency</th>
                                <th>Duration</th>
                                <th class="text-center">Prescribed Qty</th>
                                <th class="text-end">Current Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($prescription->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $item->medicine?->name ?? '—' }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $item->instructions ?? 'No special directions' }}</div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-body">{{ $item->dosage ?? 'Standard dose' }}</div>
                                        <div class="text-muted small" style="font-size: 0.72rem;">{{ $item->frequency ?? 'As directed' }}</div>
                                    </td>
                                    <td class="small text-muted">{{ $item->duration ?? '—' }}</td>
                                    <td class="text-center font-monospace fw-bold text-primary">{{ $item->quantity }} units</td>
                                    <td class="text-end font-monospace">
                                        @php
                                            $stk = $item->medicine?->batches->where('status', 'active')->sum('current_stock') ?? 0;
                                        @endphp
                                        <span class="badge badge-soft-{{ $stk >= $item->quantity ? 'success' : 'danger' }}">
                                            {{ $stk }} in stock
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No items recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($prescription->notes)
                <div class="pharmacy-card p-4 shadow-sm">
                    <h6 class="fw-bold mb-2 text-body"><i class="bi bi-journal-text me-1 text-secondary"></i> Clinical Directions &amp; Notes</h6>
                    <p class="text-muted small mb-0" style="white-space: pre-wrap;">{{ $prescription->notes }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
