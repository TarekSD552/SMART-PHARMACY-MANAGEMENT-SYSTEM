@extends('layouts.auth')

@section('title', 'Sign In — Smart Pharmacy ERP')

@section('content')
<div class="auth-card">
    <!-- Brand Header -->
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center brand-icon mb-3" style="width: 56px; height: 56px; border-radius: 16px; font-size: 1.8rem;">
            <i class="bi bi-prescription2"></i>
        </div>
        <h3 class="fw-bold mb-1 text-body" style="letter-spacing: -0.025em;">Smart Pharmacy</h3>
        <p class="text-muted small mb-0">Enterprise Pharmacy Management &amp; Dispensary ERP</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show text-sm py-2 px-3 mb-3 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Login Form -->
    <form method="POST" action="{{ route('login.post') }}" id="loginForm">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Work Email / Staff ID</label>
            <div class="input-group">
                <span class="input-group-text bg-body-tertiary border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" class="form-control border-start-0 ps-1 @error('email') is-invalid @enderror" 
                       name="email" value="{{ old('email', app()->environment(['local', 'testing']) ? 'superadmin@pharmacy.test' : '') }}" required autocomplete="email" autofocus placeholder="staff@pharmacy.com">
            </div>
            @error('email')
                <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none text-primary fw-semibold">Forgot password?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text bg-body-tertiary border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                <input id="password" type="password" class="form-control border-start-0 border-end-0 ps-1 @error('password') is-invalid @enderror" 
                       name="password" value="{{ app()->environment(['local', 'testing']) ? 'Password123!' : '' }}" required autocomplete="current-password" placeholder="••••••••">
                <button type="button" class="input-group-text bg-body-tertiary border-start-0 text-muted" id="togglePasswordBtn" style="cursor: pointer;" aria-label="Toggle password view">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : 'checked' }}>
                <label class="form-check-label small text-secondary" for="remember">
                    Keep me signed in on this workstation
                </label>
            </div>
        </div>

        <button type="submit" class="btn btn-pharmacy-primary w-100 py-2 fs-6 mb-2 justify-content-center" id="loginSubmitBtn">
            <i class="bi bi-box-arrow-in-right fs-5"></i> <span>Sign In to Dispensary</span>
        </button>
    </form>

    <!-- Isolated Development-Only Credentials Section -->
    @env(['local', 'testing'])
        <div class="dev-credentials-box">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex align-items-center gap-1 text-muted" style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                    <i class="bi bi-terminal text-primary"></i> Dev Sandbox Credentials
                </div>
                <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">Local Mode Only</span>
            </div>
            
            <div class="d-flex flex-wrap gap-1 mb-2">
                <button type="button" class="btn btn-sm btn-pharmacy-secondary py-1 px-2 demo-fill-btn" 
                        data-email="superadmin@pharmacy.test" style="font-size: 0.74rem;">
                    <i class="bi bi-shield-fill-check text-primary me-1"></i> Super Admin
                </button>
                <button type="button" class="btn btn-sm btn-pharmacy-secondary py-1 px-2 demo-fill-btn" 
                        data-email="pharmacist@pharmacy.test" style="font-size: 0.74rem;">
                    <i class="bi bi-prescription text-success me-1"></i> Pharmacist
                </button>
                <button type="button" class="btn btn-sm btn-pharmacy-secondary py-1 px-2 demo-fill-btn" 
                        data-email="cashier@pharmacy.test" style="font-size: 0.74rem;">
                    <i class="bi bi-cash text-info me-1"></i> Cashier
                </button>
                <button type="button" class="btn btn-sm btn-pharmacy-secondary py-1 px-2 demo-fill-btn" 
                        data-email="inventory@pharmacy.test" style="font-size: 0.74rem;">
                    <i class="bi bi-boxes text-warning me-1"></i> Inventory
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 demo-fill-btn" 
                        data-email="inactive@pharmacy.test" style="font-size: 0.74rem;" title="Test blocked access for inactive staff">
                    <i class="bi bi-slash-circle me-1"></i> Inactive Staff
                </button>
            </div>
            <div class="text-muted d-flex align-items-center justify-content-between pt-1" style="font-size: 0.72rem;">
                <span>Default Password: <code class="user-select-all fw-semibold">Password123!</code></span>
                <span class="text-secondary small"><i class="bi bi-lock-fill"></i> Auto-stripped in production</span>
            </div>
        </div>
    @endenv
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Password visibility toggle
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');
    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleBtn.querySelector('i').className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    // Demo account filler
    document.querySelectorAll('.demo-fill-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const email = btn.getAttribute('data-email');
            const emailInput = document.getElementById('email');
            const pwdInput = document.getElementById('password');
            if (emailInput && pwdInput) {
                emailInput.value = email;
                pwdInput.value = 'Password123!';
                emailInput.focus();
            }
        });
    });

    // Form submit loading feedback
    const form = document.getElementById('loginForm');
    const submitBtn = document.getElementById('loginSubmitBtn');
    if (form && submitBtn) {
        form.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Verifying Workstation...';
        });
    }
});
</script>
@endpush
