@extends('layouts.app')

@section('title', 'Record New Prescription')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex align-items-center gap-2 mb-4 pb-2">
        <a href="{{ route('prescriptions') }}" class="btn btn-sm btn-pharmacy-secondary p-1" title="Back to Prescriptions">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Record New Prescription</h1>
            <p class="text-muted small mb-0">Record doctor's prescription, patient details, and dosing schedule.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2 mb-3">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('prescriptions.store') }}">
        @csrf
        <div class="row g-4">
            <!-- Left Col: Patient & Doctor Info -->
            <div class="col-12 col-lg-5">
                <div class="pharmacy-card p-4 shadow-sm h-100">
                    <h5 class="fw-bold mb-3 text-body border-bottom pb-2">
                        <i class="bi bi-person-badge text-primary me-2"></i> Patient &amp; Doctor Details
                    </h5>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Patient Name <span class="text-danger">*</span></label>
                        <input type="text" name="patient_name" class="form-control" required placeholder="Full Name" value="{{ old('patient_name') }}">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Phone</label>
                            <input type="text" name="patient_phone" class="form-control" placeholder="Contact number" value="{{ old('patient_phone') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Age</label>
                            <input type="text" name="patient_age" class="form-control" placeholder="e.g. 34 yrs" value="{{ old('patient_age') }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Prescription Date <span class="text-danger">*</span></label>
                        <input type="date" name="prescription_date" class="form-control" required value="{{ old('prescription_date', now()->toDateString()) }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Link to Existing Customer / Patient</label>
                        <select name="customer_id" class="form-select">
                            <option value="">-- Walk-in / Not Linked --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Prescribing Doctor</label>
                        <input type="text" name="doctor_name" class="form-control" placeholder="Dr. Name &amp; Reg No" value="{{ old('doctor_name') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Hospital / Clinic</label>
                        <input type="text" name="doctor_hospital" class="form-control" placeholder="Hospital or Clinic Name" value="{{ old('doctor_hospital') }}">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Clinical Notes / Diagnosis</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Additional directions, allergies, or diagnostic notes">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Col: Prescribed Items -->
            <div class="col-12 col-lg-7">
                <div class="pharmacy-card p-4 shadow-sm h-100">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                        <h5 class="fw-bold mb-0 text-body">
                            <i class="bi bi-capsule text-success me-2"></i> Prescribed Medicines &amp; Dosing
                        </h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="addRowBtn">
                            <i class="bi bi-plus-circle me-1"></i> Add Medicine
                        </button>
                    </div>

                    <div id="rxItemsContainer" class="d-flex flex-column gap-3 mb-4">
                        <!-- Item Row 0 -->
                        <div class="rx-item-row p-3 bg-light rounded border position-relative">
                            <div class="row g-2 align-items-center">
                                <div class="col-12 col-md-7">
                                    <label class="form-label small fw-semibold mb-1">Medicine <span class="text-danger">*</span></label>
                                    <select name="items[0][medicine_id]" class="form-select form-select-sm" required>
                                        <option value="">-- Choose Medicine --</option>
                                        @foreach($medicines as $m)
                                            <option value="{{ $m->id }}">{{ $m->name }} ({{ $m->strength }}) — {{ Setting::get('currency_symbol', '$') }}{{ number_format($m->price, 2) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Qty to Dispense <span class="text-danger">*</span></label>
                                    <input type="number" name="items[0][quantity]" class="form-control form-control-sm" required min="1" value="10">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Dosage</label>
                                    <input type="text" name="items[0][dosage]" class="form-control form-control-sm" placeholder="1 tab">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small text-muted mb-1">Frequency</label>
                                    <input type="text" name="items[0][frequency]" class="form-control form-control-sm" placeholder="e.g. 1-0-1 After meal">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label small text-muted mb-1">Duration</label>
                                    <input type="text" name="items[0][duration]" class="form-control form-control-sm" placeholder="e.g. 5 days">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small text-muted mb-1">Instructions</label>
                                    <input type="text" name="items[0][instructions]" class="form-control form-control-sm" placeholder="e.g. Plenty of water">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border-top pt-3 text-end">
                        <button type="submit" class="btn btn-pharmacy-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Save Prescription Record
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
let rowIdx = 1;
document.getElementById('addRowBtn')?.addEventListener('click', function () {
    const container = document.getElementById('rxItemsContainer');
    const newRow = document.createElement('div');
    newRow.className = 'rx-item-row p-3 bg-light rounded border position-relative';
    newRow.innerHTML = `
        <button type="button" class="btn-close position-absolute top-0 end-0 m-2 remove-btn" aria-label="Remove"></button>
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-7">
                <label class="form-label small fw-semibold mb-1">Medicine <span class="text-danger">*</span></label>
                <select name="items[${rowIdx}][medicine_id]" class="form-select form-select-sm" required>
                    <option value="">-- Choose Medicine --</option>
                    @foreach($medicines as $m)
                        <option value="{{ $m->id }}">{{ $m->name }} ({{ $m->strength }}) — {{ Setting::get('currency_symbol', '$') }}{{ number_format($m->price, 2) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Qty <span class="text-danger">*</span></label>
                <input type="number" name="items[${rowIdx}][quantity]" class="form-control form-control-sm" required min="1" value="10">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Dosage</label>
                <input type="text" name="items[${rowIdx}][dosage]" class="form-control form-control-sm" placeholder="1 tab">
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label small text-muted mb-1">Frequency</label>
                <input type="text" name="items[${rowIdx}][frequency]" class="form-control form-control-sm" placeholder="e.g. 1-0-1 After meal">
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label small text-muted mb-1">Duration</label>
                <input type="text" name="items[${rowIdx}][duration]" class="form-control form-control-sm" placeholder="e.g. 5 days">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted mb-1">Instructions</label>
                <input type="text" name="items[${rowIdx}][instructions]" class="form-control form-control-sm" placeholder="Instructions">
            </div>
        </div>
    `;
    container.appendChild(newRow);
    newRow.querySelector('.remove-btn').addEventListener('click', () => newRow.remove());
    rowIdx++;
});
</script>
@endpush
@endsection
