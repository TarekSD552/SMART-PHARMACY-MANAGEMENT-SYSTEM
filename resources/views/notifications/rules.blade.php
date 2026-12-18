@extends('layouts.app')

@section('title', 'Notification Rules & Alert Thresholds')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('notifications.index') }}" class="text-decoration-none">Notification Center</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Notification Rules</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Notification Rules &amp; Alert Thresholds</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">System Alert Triggers</span>
            </div>
            <p class="text-muted small mb-0">Configure automated notification generation triggers, operational thresholds, and alert deduplication settings.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('notifications.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Notifications
            </a>
        </div>
    </div>

    <!-- RULES CONFIGURATION FORM -->
    <div class="row g-4">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('notifications.rules.update') }}">
                @csrf

                <!-- CLINICAL & INVENTORY TRIGGERS -->
                <div class="card-variant-d p-4 mb-4">
                    <h5 class="fw-bold mb-3 text-body"><i class="bi bi-boxes text-primary me-2"></i>Inventory &amp; Clinical Alert Triggers</h5>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1 text-body">Low Stock Warning</h6>
                                <p class="text-muted small mb-0">Trigger alert when medicine batch or inventory level falls below the defined reorder threshold.</p>
                            </div>
                            <div class="form-check form-switch fs-5">
                                <input class="form-check-input" type="checkbox" name="low_stock" value="1" {{ $settings['low_stock'] ? 'checked' : '' }}>
                            </div>
                        </div>

                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1 text-body">Out-of-Stock Critical Alert</h6>
                                <p class="text-muted small mb-0">Trigger high-priority alert immediately when any active dispensable medicine hits zero inventory.</p>
                            </div>
                            <div class="form-check form-switch fs-5">
                                <input class="form-check-input" type="checkbox" name="out_of_stock" value="1" {{ $settings['out_of_stock'] ? 'checked' : '' }}>
                            </div>
                        </div>

                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h6 class="fw-bold mb-1 text-body">Near Expiry Early Warning</h6>
                                    <p class="text-muted small mb-0">Automatically notify pharmacists when medicine batches approach expiration date.</p>
                                </div>
                                <div class="form-check form-switch fs-5">
                                    <input class="form-check-input" type="checkbox" name="near_expiry" value="1" {{ $settings['near_expiry'] ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="row align-items-center g-2 pt-2 border-top">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold text-muted mb-0">Expiry Warning Horizon (Days):</label>
                                </div>
                                <div class="col-sm-6">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="expiry_warning_days" class="form-control" min="1" max="365" value="{{ $settings['expiry_warning_days'] }}" required>
                                        <span class="input-group-text">days before expiry</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1 text-body">Medicine Batch Recall Alert</h6>
                                <p class="text-muted small mb-0">Trigger critical notification when a manufacturer or DGDA recall quarantine is initiated.</p>
                            </div>
                            <div class="form-check form-switch fs-5">
                                <input class="form-check-input" type="checkbox" name="recall" value="1" {{ $settings['recall'] ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- GOVERNANCE & APPROVAL TRIGGERS -->
                <div class="card-variant-d p-4 mb-4">
                    <h5 class="fw-bold mb-3 text-body"><i class="bi bi-shield-check text-primary me-2"></i>Governance &amp; Authorization Alerts</h5>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-1 text-body">Approval Request Notifications</h6>
                                <p class="text-muted small mb-0">Notify managers when returns, expenses, price overrides, or stock adjustments require decision.</p>
                            </div>
                            <div class="form-check form-switch fs-5">
                                <input class="form-check-input" type="checkbox" name="approval_request" value="1" {{ $settings['approval_request'] ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SUBMIT BUTTON -->
                <div class="card-variant-d p-3 d-flex align-items-center justify-content-between">
                    <div class="text-muted small">
                        <i class="bi bi-info-circle me-1"></i> Changes apply immediately across real-time notification evaluators.
                    </div>
                    <button type="submit" class="btn btn-pharmacy-primary px-4 fw-semibold">
                        <i class="bi bi-save me-2"></i>Save Notification Rules
                    </button>
                </div>
            </form>
        </div>

        <!-- RIGHT: DEDUPLICATION & POLICY SUMMARY -->
        <div class="col-lg-4">
            <div class="card-variant-d p-4 mb-4">
                <h6 class="fw-bold mb-3 text-body"><i class="bi bi-shield-lock text-primary me-2"></i>Deduplication Policy</h6>
                <p class="text-muted small">
                    To prevent notification flood and alert fatigue, the Smart Pharmacy notification engine automatically suppresses duplicate alerts for identical conditions while an unread notification remains active.
                </p>
                <ul class="list-unstyled mb-0 small text-muted">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Batches already flagged for low-stock are deduplicated.</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Near-expiry notices only emit once per batch horizon.</li>
                    <li class="mb-0"><i class="bi bi-check-circle text-success me-2"></i>Dismissed notifications remain recorded in immutable audit logs.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
