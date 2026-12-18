@extends('layouts.app')

@section('title', 'Create Custom Role')

@section('content')
<style>
    /* Premium Clear ON / OFF Permission Toggle Styling */
    .perm-toggle-wrapper {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.35rem 0.65rem;
        border-radius: 9999px;
        transition: all 0.2s ease-in-out;
        cursor: pointer;
        user-select: none;
        border: 1px solid var(--border-color, rgba(255,255,255,0.08));
        background: rgba(100, 116, 139, 0.08);
    }
    .perm-toggle-wrapper:hover {
        border-color: rgba(99, 102, 241, 0.4);
        background: rgba(99, 102, 241, 0.08);
        transform: translateY(-1px);
    }
    .perm-toggle-wrapper.active {
        background: rgba(16, 185, 129, 0.14);
        border-color: rgba(16, 185, 129, 0.4);
        box-shadow: 0 0 12px rgba(16, 185, 129, 0.15);
    }
    .perm-toggle-wrapper .perm-indicator {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: #94a3b8;
        transition: all 0.2s ease;
    }
    .perm-toggle-wrapper.active .perm-indicator {
        background-color: #10b981;
        box-shadow: 0 0 8px #10b981;
    }
    .perm-toggle-wrapper .perm-status-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #94a3b8;
    }
    .perm-toggle-wrapper.active .perm-status-label {
        color: #10b981;
    }
    .perm-custom-switch:checked {
        background-color: #10b981 !important;
        border-color: #10b981 !important;
    }
    .perm-custom-switch:focus {
        box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25) !important;
    }
</style>

<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}" class="text-decoration-none">Roles</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Create Custom Role</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Create Custom Access Role</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">Custom RBAC Profile</span>
            </div>
            <p class="text-muted small mb-0">Define a tailored operational role and select granular module permissions.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('roles.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left"></i>
                <span>Cancel &amp; Return</span>
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('roles.store') }}">
        @csrf

        <!-- ROLE DETAILS -->
        <div class="card-variant-d p-4 mb-4">
            <h5 class="fw-bold mb-3 text-body"><i class="bi bi-card-text text-primary me-2"></i>Role Definition</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Role Display Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" placeholder="e.g., Senior Inventory Auditor" value="{{ old('name') }}" required>
                    <div class="form-text small">Unique role name displayed across the system.</div>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Description / Scope of Duties</label>
                    <input type="text" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="e.g., Responsible for stock takes, adjustments and purchase orders" value="{{ old('description') }}">
                    <div class="form-text small">Brief overview of responsibilities associated with this role.</div>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <!-- GLOBAL CONTROLS BAR -->
        <div class="card-variant-d p-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="fw-bold text-body"><i class="bi bi-sliders text-primary me-2"></i>Global Permissions Selector:</span>
                <span class="text-muted small">Enable or disable all permissions simultaneously</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-success px-3" onclick="toggleAllGlobal(true)">
                    <i class="bi bi-check-all me-1"></i> Select All Permissions
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" onclick="toggleAllGlobal(false)">
                    <i class="bi bi-x-circle me-1"></i> Clear All Permissions
                </button>
            </div>
        </div>

        <!-- MODULE PERMISSION CARDS -->
        <div class="row g-4 mb-4">
            @foreach($allPermissions as $moduleName => $permissionsGroup)
                @php
                    $moduleSlug = \Illuminate\Support\Str::slug($moduleName, '-');
                @endphp
                <div class="col-12 col-xl-6">
                    <div class="card-variant-d p-4 h-100 module-card" data-module="{{ $moduleSlug }}">
                        <!-- MODULE HEADER -->
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                            <div>
                                <h5 class="fw-bold mb-1 text-body">{{ $moduleName }}</h5>
                                <span class="badge bg-body-secondary text-muted small" id="count_{{ $moduleSlug }}">
                                    <span class="active-count">0</span> / {{ count($permissionsGroup) }} Enabled
                                </span>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" onclick="toggleModuleGroup('{{ $moduleSlug }}', true)">
                                    <i class="bi bi-check2"></i> Select All
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="toggleModuleGroup('{{ $moduleSlug }}', false)">
                                    <i class="bi bi-dash"></i> Clear All
                                </button>
                            </div>
                        </div>

                        <!-- PERMISSION ITEMS GRID -->
                        <div class="row g-2">
                            @foreach($permissionsGroup as $perm)
                                <div class="col-sm-6">
                                    <label class="perm-toggle-wrapper w-100 justify-content-between p-2" for="perm_{{ $perm->id }}">
                                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                                            <div class="perm-indicator"></div>
                                            <div class="text-truncate">
                                                <div class="fw-semibold text-body small text-truncate" title="{{ $perm->name }}">{{ $perm->name }}</div>
                                                <code class="text-muted" style="font-size: 0.68rem;">{{ $perm->slug }}</code>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="perm-status-label">OFF</span>
                                            <input 
                                                class="form-check-input perm-custom-switch matrix-toggle module-toggle-{{ $moduleSlug }}" 
                                                type="checkbox" 
                                                name="permissions[]" 
                                                value="{{ $perm->id }}" 
                                                id="perm_{{ $perm->id }}"
                                                onchange="updateToggleVisual(this, '{{ $moduleSlug }}')"
                                            >
                                        </div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- STICKY ACTION FOOTER -->
        <div class="card-variant-d p-4 sticky-bottom d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-lg" style="bottom: 0px; z-index: 10;">
            <div class="text-muted small">
                <i class="bi bi-shield-check text-primary me-1"></i> Custom roles can be assigned to staff members immediately upon creation.
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('roles.index') }}" class="btn btn-pharmacy-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-pharmacy-primary px-5 fw-semibold">
                    <i class="bi bi-check-circle me-2"></i>Create Role &amp; Apply Matrix
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function updateToggleVisual(checkbox, moduleSlug) {
        const wrapper = checkbox.closest('.perm-toggle-wrapper');
        const statusLabel = wrapper.querySelector('.perm-status-label');
        if (checkbox.checked) {
            wrapper.classList.add('active');
            statusLabel.textContent = 'ON';
        } else {
            wrapper.classList.remove('active');
            statusLabel.textContent = 'OFF';
        }

        // Update module counter badge
        if (moduleSlug) {
            const moduleCard = document.querySelector(`.module-card[data-module="${moduleSlug}"]`);
            if (moduleCard) {
                const total = moduleCard.querySelectorAll(`.module-toggle-${moduleSlug}`).length;
                const active = moduleCard.querySelectorAll(`.module-toggle-${moduleSlug}:checked`).length;
                const badgeCount = moduleCard.querySelector('.active-count');
                if (badgeCount) {
                    badgeCount.textContent = active;
                }
            }
        }
    }

    function toggleModuleGroup(moduleSlug, state) {
        document.querySelectorAll(`.module-toggle-${moduleSlug}`).forEach(checkbox => {
            checkbox.checked = state;
            updateToggleVisual(checkbox, moduleSlug);
        });
    }

    function toggleAllGlobal(state) {
        document.querySelectorAll('.matrix-toggle').forEach(checkbox => {
            checkbox.checked = state;
            const moduleCard = checkbox.closest('.module-card');
            const moduleSlug = moduleCard ? moduleCard.dataset.module : null;
            updateToggleVisual(checkbox, moduleSlug);
        });
    }
</script>
@endpush
@endsection
