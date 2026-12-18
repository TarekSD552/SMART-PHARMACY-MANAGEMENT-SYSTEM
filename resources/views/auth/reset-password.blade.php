@extends('layouts.auth')

@section('title', 'Set New Password')

@section('content')
<div class="auth-card">
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center brand-icon mb-3" style="width: 52px; height: 52px; border-radius: 14px; font-size: 1.6rem;">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h3 class="fw-bold mb-1">Set New Password</h3>
        <p class="text-muted small mb-0">Create a secure new password for your pharmacy account</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-body-tertiary border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                <input id="email" type="email" class="form-control border-start-0 ps-1 @error('email') is-invalid @enderror" 
                       name="email" value="{{ $email ?? old('email') }}" required autocomplete="email" readonly>
            </div>
            @error('email')
                <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">New Password</label>
            <div class="input-group">
                <span class="input-group-text bg-body-tertiary border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                <input id="password" type="password" class="form-control border-start-0 ps-1 @error('password') is-invalid @enderror" 
                       name="password" required autocomplete="new-password" placeholder="Min. 8 characters">
            </div>
            @error('password')
                <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm New Password</label>
            <div class="input-group">
                <span class="input-group-text bg-body-tertiary border-end-0 text-muted"><i class="bi bi-lock-fill"></i></span>
                <input id="password_confirmation" type="password" class="form-control border-start-0 ps-1" 
                       name="password_confirmation" required autocomplete="new-password" placeholder="Repeat new password">
            </div>
        </div>

        <button type="submit" class="btn btn-pharmacy-primary w-100 py-2 fs-6 mb-3">
            <i class="bi bi-check2-circle me-2"></i> Update Password & Sign In
        </button>

        <div class="text-center mt-2">
            <a href="{{ route('login') }}" class="small text-decoration-none text-muted">
                <i class="bi bi-arrow-left me-1"></i> Cancel and return to Login
            </a>
        </div>
    </form>
</div>
@endsection
