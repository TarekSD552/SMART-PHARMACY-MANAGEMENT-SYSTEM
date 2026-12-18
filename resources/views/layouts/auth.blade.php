<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Smart Pharmacy Management System - Secure Portal Access">
    <title>@yield('title', 'Login') — Smart Pharmacy Management System</title>

    <!-- Vendor CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom Core CSS -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="auth-page-wrapper position-relative">
        <!-- Floating Theme Switcher -->
        <div class="position-absolute top-0 end-0 m-4">
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 theme-toggle-btn shadow-sm" aria-label="Toggle Theme">
                <i class="bi bi-moon-stars-fill me-1"></i>
                <span class="small fw-semibold">Toggle Mode</span>
            </button>
        </div>

        @yield('content')
    </div>

    <!-- Alert Toasts -->
    @include('layouts.partials.alerts')

    <!-- Vendor Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
