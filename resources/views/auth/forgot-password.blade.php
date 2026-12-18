@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
<div class="auth-card">
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center brand-icon mb-3" style="width: 52px; height: 52px; border-radius: 14px; font-size: 1.6rem;">
            <i class="bi bi-key-fill"></i>
        </div>
        <h3 class="fw-bold mb-1">Reset Password</h3>
        <p class="text-muted small mb-0">Enter your account email to receive reset instructions</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show text-sm py-2 px-3 mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('status') }}
            @if(session('demo_reset_url'))
                <div class="mt-2 pt-2 border-top">
                    <div class="small fw-bold">Testing reset link:</div>
                    <a href="{{ session('demo_reset_url') }}" class="small text-break fw-semibold text-primary">Click here to test password reset directly</a>
                </div>
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Registered Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-body-tertiary border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" class="form-control border-start-0 ps-1 @error('email') is-invalid @enderror" 
                       name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="name@pharmacy.com">
            </div>
            @error('email')
                <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-pharmacy-primary w-100 py-2 fs-6 mb-3">
            <i class="bi bi-send me-2"></i> Send Password Reset Link
        </button>

        <div class="text-center mt-3">
            <a href="{{ route('login') }}" class="small text-decoration-none text-muted">
                <i class="bi bi-arrow-left me-1"></i> Back to Sign In
            </a>
        </div>
    </form>
</div>
@endsection
