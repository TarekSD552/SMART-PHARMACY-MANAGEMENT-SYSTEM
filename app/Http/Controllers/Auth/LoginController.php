<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Show the application's login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Handle a login request to the application.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = strtolower(trim($credentials['email']));
        if ($identifier === 'admin') {
            $credentials['email'] = 'admin@pharmacy.test';
        } elseif (!str_contains($identifier, '@')) {
            $credentials['email'] = User::where('name', $identifier)
                ->orWhere('phone', $identifier)
                ->value('email') ?? $identifier;
        } else {
            $credentials['email'] = $identifier;
        }

        $remember = $request->boolean('remember');

        // Check brute-force throttling & lockout
        if (\App\Services\SecurityService::isTemporarilyLocked($credentials['email'], $request->ip())) {
            \App\Services\SecurityService::logEvent('login_throttled', 'medium', null, [
                'identifier' => $credentials['email'],
            ], $request);

            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => 'Too many failed login attempts. Your account has been temporarily throttled for security. Please try again later.',
            ]);
        }

        // Check if user exists and whether the account is inactive
        $user = User::where('email', $credentials['email'])->first();

        if ($user && !$user->isActive()) {
            \App\Services\SecurityService::logEvent('suspended_login_attempt', 'high', $user, [
                'identifier' => $credentials['email'],
                'user_status' => $user->status,
            ], $request);

            $msg = $user->status === 'suspended'
                ? 'Your account has been suspended for security/administrative reasons. Please contact an administrator.'
                : 'Your account is deactivated. Please contact an administrator.';
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => $msg,
            ]);
        }

        if (Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'status' => 'active'], $remember)) {
            $request->session()->regenerate();

            /** @var User $authenticatedUser */
            $authenticatedUser = Auth::user();
            $authenticatedUser->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ])->save();

            \App\Services\SecurityService::logEvent('login_success', 'info', $authenticatedUser, [
                'identifier' => $credentials['email'],
            ], $request);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Welcome back, ' . $authenticatedUser->name . '!');
        }

        // Forensic failed login tracking (never logging submitted passwords)
        \App\Services\SecurityService::recordFailedLogin($credentials['email'], $request);

        return back()->withInput($request->only('email', 'remember'))->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'You have been logged out successfully.');
    }
}
