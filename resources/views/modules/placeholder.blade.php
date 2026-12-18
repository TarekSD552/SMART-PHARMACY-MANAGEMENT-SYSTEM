@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-1">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item"><span class="text-muted">Modules</span></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
        </ol>
    </nav>

    <!-- Main Module Architecture Placeholder Card (Variant D Enterprise Panel) -->
    <div class="card-variant-d p-4 p-md-5 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-12 col-lg-8">
                <div class="d-inline-flex align-items-center gap-2 mb-3">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6 rounded-pill">
                        <i class="bi bi-clock me-1"></i> {{ $phase }}
                    </span>
                    <span class="badge bg-body-secondary text-secondary px-3 py-2 fs-6 rounded-pill">
                        Architecture Ready
                    </span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="icon-box-3d" style="width: 58px; height: 58px; font-size: 1.8rem;">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0">{{ $title }}</h2>
                        <span class="text-muted small">Route: <code>/{{ $slug }}</code> &bull; Controller: <code>ModulePlaceholderController</code></span>
                    </div>
                </div>

                <p class="text-secondary lead fs-6 mb-4" style="line-height: 1.7;">
                    {{ $description }}
                </p>

                <!-- Planned Features Checklist -->
                <h6 class="fw-bold text-uppercase small text-muted mb-3" style="letter-spacing: 0.05em;">
                    <i class="bi bi-card-checklist me-1"></i> Planned Module Capabilities
                </h6>
                <div class="row g-2 mb-4">
                    @foreach($planned_features as $feature)
                        <div class="col-12 col-md-6">
                            <div class="d-flex align-items-center gap-2 p-2 rounded-3 bg-body-tertiary border">
                                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                <span class="small fw-semibold">{{ $feature }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap gap-2 pt-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-pharmacy-primary">
                        <i class="bi bi-arrow-left me-1"></i> Return to Dashboard
                    </a>
                    <a href="{{ route('pos') }}" class="btn btn-pharmacy-secondary">
                        <i class="bi bi-calculator me-1"></i> POS Terminal Preview
                    </a>
                </div>
            </div>

            <div class="col-12 col-lg-4 text-center">
                <div class="card-variant-a card-color-medicines p-4 rounded-4 text-center">
                    <div class="mb-3 text-primary opacity-75" style="font-size: 3.5rem;">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Phase 1 Foundation</h5>
                    <p class="text-muted small mb-3">
                        The navigation structure, route registration, responsive sidebar integration, and RBAC permission definitions are in place for this module.
                    </p>
                    <div class="alert alert-info py-2 px-3 small mb-0 text-start rounded-3">
                        <i class="bi bi-info-circle-fill me-1"></i> 
                        As per Phase 1 instructions, business logic tables for future modules will be created incrementally in subsequent phases.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
