<?php

namespace App\Http\Controllers;

use App\Models\FailedLoginAttempt;
use App\Models\SecurityEvent;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BarcodeService;
use App\Services\SecurityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SecurityCenterController extends Controller
{
    /**
     * Display Security Center Dashboard.
     */
    public function index()
    {
        $metrics = SecurityService::getDashboardMetrics();

        $recentEvents = SecurityEvent::with('user')
            ->latest('id')
            ->take(10)
            ->get();

        $recentFailedLogins = FailedLoginAttempt::latest('id')
            ->take(10)
            ->get();

        $policies = [
            'password_min_length' => (int) Setting::get('security_password_min_length', 8),
            'password_require_mixed_case' => (bool) Setting::get('security_password_require_mixed_case', true),
            'password_require_numbers' => (bool) Setting::get('security_password_require_numbers', true),
            'password_require_symbols' => (bool) Setting::get('security_password_require_symbols', false),
            'max_login_attempts' => (int) Setting::get('security_max_login_attempts', 5),
            'lockout_duration_minutes' => (int) Setting::get('security_lockout_duration_minutes', 15),
            'ip_allowlist_enabled' => (bool) Setting::get('security_ip_allowlist_enabled', false),
            'allowed_ips' => (string) Setting::get('security_allowed_ips', ''),
        ];

        $twoFactorEnabled = Auth::user() && Auth::user()->two_factor_confirmed_at !== null;

        return view('security.index', compact('metrics', 'recentEvents', 'recentFailedLogins', 'policies', 'twoFactorEnabled'));
    }

    /**
     * Display filterable Security Events ledger.
     */
    public function events(Request $request)
    {
        $query = SecurityEvent::with('user');

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->event_type);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                  ->orWhere('event_type', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $events = $query->latest('id')->paginate(20)->withQueryString();

        return view('security.events', compact('events'));
    }

    /**
     * Display Failed Login Attempts log.
     */
    public function failedLogins(Request $request)
    {
        $query = FailedLoginAttempt::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('identifier', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $attempts = $query->latest('id')->paginate(20)->withQueryString();

        return view('security.failed-logins', compact('attempts'));
    }

    /**
     * Update Password Policy Configuration.
     */
    public function updatePasswordPolicy(Request $request)
    {
        $validated = $request->validate([
            'security_password_min_length' => ['required', 'integer', 'min:6', 'max:64'],
            'security_password_require_mixed_case' => ['nullable', 'boolean'],
            'security_password_require_numbers' => ['nullable', 'boolean'],
            'security_password_require_symbols' => ['nullable', 'boolean'],
        ]);

        Setting::set('security_password_min_length', (string) $validated['security_password_min_length'], 'integer', 'Security');
        Setting::set('security_password_require_mixed_case', $request->boolean('security_password_require_mixed_case') ? '1' : '0', 'boolean', 'Security');
        Setting::set('security_password_require_numbers', $request->boolean('security_password_require_numbers') ? '1' : '0', 'boolean', 'Security');
        Setting::set('security_password_require_symbols', $request->boolean('security_password_require_symbols') ? '1' : '0', 'boolean', 'Security');

        AuditService::log('update', 'security_settings', null, null, [
            'action' => 'update_password_policy',
            'min_length' => $validated['security_password_min_length'],
        ]);

        return redirect()->route('security.index')
            ->with('success', 'Password security policy updated successfully.');
    }

    /**
     * Update Login Throttling and Lockout Limits.
     */
    public function updateRateLimit(Request $request)
    {
        $validated = $request->validate([
            'security_max_login_attempts' => ['required', 'integer', 'min:3', 'max:20'],
            'security_lockout_duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        Setting::set('security_max_login_attempts', (string) $validated['security_max_login_attempts'], 'integer', 'Security');
        Setting::set('security_lockout_duration_minutes', (string) $validated['security_lockout_duration_minutes'], 'integer', 'Security');

        AuditService::log('update', 'security_settings', null, null, [
            'action' => 'update_login_throttling',
            'max_attempts' => $validated['security_max_login_attempts'],
            'duration' => $validated['security_lockout_duration_minutes'],
        ]);

        return redirect()->route('security.index')
            ->with('success', 'Login throttling and lockout policies updated successfully.');
    }

    /**
     * Update IP Allowlist Restrictions.
     */
    public function updateIpAllowlist(Request $request)
    {
        $validated = $request->validate([
            'security_ip_allowlist_enabled' => ['nullable', 'boolean'],
            'security_allowed_ips' => ['nullable', 'string', 'max:2000'],
        ]);

        $enabled = $request->boolean('security_ip_allowlist_enabled');
        $rawIps = (string) ($validated['security_allowed_ips'] ?? '');

        // Safety verification: Prevent super admin from locking themselves out
        if ($enabled && !empty($rawIps)) {
            $clientIp = $request->ip();
            $ipList = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rawIps)));
            if ($clientIp !== '127.0.0.1' && $clientIp !== '::1' && !in_array($clientIp, $ipList, true)) {
                return redirect()->back()
                    ->with('error', "Safety Check: Your current IP ({$clientIp}) is not included in the allowlist. Include it first to prevent locking yourself out.");
            }
        }

        Setting::set('security_ip_allowlist_enabled', $enabled ? '1' : '0', 'boolean', 'Security');
        Setting::set('security_allowed_ips', $rawIps, 'string', 'Security');

        AuditService::log('update', 'security_settings', null, null, [
            'action' => 'update_ip_allowlist',
            'enabled' => $enabled,
        ]);

        return redirect()->route('security.index')
            ->with('success', 'IP restriction allowlist updated successfully.');
    }

    /**
     * Begin Two-Factor Authentication (2FA) setup for logged-in user.
     */
    public function twoFactorSetup(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $secret = SecurityService::generateTotpSecret();
        $appName = urlencode(config('app.name', 'SmartPharmacy'));
        $userEmail = urlencode($user->email);
        $otpauthUri = "otpauth://totp/{$appName}:{$userEmail}?secret={$secret}&issuer={$appName}";

        // Save secret temporarily in session for verification step
        $request->session()->put('2fa_pending_secret', $secret);

        $qrCodeSvg = SecurityService::generateQrSvg($otpauthUri, 180);

        return view('security.2fa-setup', compact('user', 'secret', 'otpauthUri', 'qrCodeSvg'));
    }

    /**
     * Confirm and activate 2FA with 6-digit TOTP verification.
     */
    public function twoFactorConfirm(Request $request)
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $secret = $request->session()->get('2fa_pending_secret');
        if (!$secret) {
            return redirect()->route('security.2fa.setup')
                ->with('error', 'Setup session expired. Please start 2FA setup again.');
        }

        if (!SecurityService::verifyTotpCode($secret, $request->code)) {
            return redirect()->back()
                ->with('error', 'Invalid verification code. Please check your authenticator app and try again.');
        }

        /** @var User $user */
        $user = Auth::user();
        $recoveryCodes = SecurityService::generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => Carbon::now(),
        ])->save();

        $request->session()->forget('2fa_pending_secret');

        AuditService::log('update', 'security', $user, null, ['action' => '2fa_enabled']);
        SecurityService::logEvent('2fa_enabled', 'info', $user);

        return view('security.2fa-recovery-codes', compact('recoveryCodes'));
    }

    /**
     * Disable 2FA for current user.
     */
    public function twoFactorDisable(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditService::log('update', 'security', $user, null, ['action' => '2fa_disabled']);
        SecurityService::logEvent('2fa_disabled', 'medium', $user);

        return redirect()->route('security.index')
            ->with('success', 'Two-Factor Authentication has been disabled for your account.');
    }

    /**
     * Admin workflow: Reset 2FA for a user.
     */
    public function twoFactorReset(Request $request, User $user)
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditService::log('update', 'security', $user, null, [
            'action' => 'admin_reset_2fa',
            'target_user_id' => $user->id,
            'reset_by' => Auth::id(),
        ]);

        SecurityService::logEvent('2fa_reset_by_admin', 'high', $user, [
            'admin_id' => Auth::id(),
        ]);

        return redirect()->back()
            ->with('success', "2FA has been successfully reset for {$user->name}.");
    }

    /**
     * Alias for admin 2FA reset route.
     */
    public function adminReset2fa(Request $request, User $user)
    {
        return $this->twoFactorReset($request, $user);
    }

    /**
     * Revoke all sessions for a specific user.
     */
    public function revokeUserSessions(Request $request, User $user)
    {
        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        SecurityService::logEvent('user_sessions_revoked', 'medium', $user, [
            'target_user_id' => $user->id,
            'revoked_by' => Auth::id(),
        ]);

        return redirect()->back()
            ->with('success', "All sessions for {$user->name} have been revoked.");
    }

    /**
     * Revoke all user sessions system-wide.
     */
    public function revokeAllSessions(Request $request)
    {
        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            DB::table('sessions')->where('id', '!=', session()->getId())->delete();
        }

        SecurityService::logEvent('all_sessions_revoked', 'high', Auth::user(), [
            'revoked_by' => Auth::id(),
        ]);

        return redirect()->back()
            ->with('success', 'All other active sessions have been revoked.');
    }

    /**
     * Revoke a specific remote session.
     */
    public function revokeSession(Request $request, string $sessionId)
    {
        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            DB::table('sessions')->where('id', $sessionId)->delete();
        }

        SecurityService::logEvent('session_revoked', 'info', Auth::user(), [
            'revoked_session_id' => $sessionId,
        ]);

        return redirect()->back()
            ->with('success', 'Device session has been revoked.');
    }
}
