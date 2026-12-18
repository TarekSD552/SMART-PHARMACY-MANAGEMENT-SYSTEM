<?php

namespace App\Services;

use App\Models\FailedLoginAttempt;
use App\Models\SecurityEvent;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SecurityService
{
    /**
     * Record a failed login attempt and log a security event.
     */
    public static function recordFailedLogin(string $identifier, ?Request $request = null): FailedLoginAttempt
    {
        $ip = $request ? $request->ip() : request()->ip();
        $userAgent = $request ? substr($request->userAgent() ?? '', 0, 500) : substr(request()->userAgent() ?? '', 0, 500);

        $attempt = FailedLoginAttempt::create([
            'identifier' => $identifier,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'attempted_at' => Carbon::now(),
        ]);

        $recentCount = FailedLoginAttempt::where('identifier', $identifier)
            ->where('attempted_at', '>=', Carbon::now()->subMinutes(15))
            ->count();

        $severity = $recentCount >= 5 ? 'high' : ($recentCount >= 3 ? 'medium' : 'low');

        self::logEvent(
            eventType: 'login_failed',
            severity: $severity,
            user: User::where('email', $identifier)->first(),
            details: [
                'identifier' => $identifier,
                'recent_failures_15m' => $recentCount,
            ],
            request: $request
        );

        return $attempt;
    }

    /**
     * Check whether an identifier is temporarily locked due to excessive failed attempts.
     */
    public static function isTemporarilyLocked(string $identifier, ?string $ip = null): bool
    {
        $threshold = (int) Setting::get('security_max_login_attempts', 5);
        $decayMinutes = (int) Setting::get('security_lockout_duration_minutes', 15);

        if ($threshold <= 0) {
            $threshold = 5;
        }

        $failedCount = FailedLoginAttempt::where('identifier', $identifier)
            ->where('attempted_at', '>=', Carbon::now()->subMinutes($decayMinutes))
            ->count();

        return $failedCount >= $threshold;
    }

    /**
     * Log a security event to the security_events ledger.
     */
    public static function logEvent(
        string $eventType,
        string $severity = 'info',
        ?User $user = null,
        ?array $details = null,
        ?Request $request = null
    ): SecurityEvent {
        $ip = $request ? $request->ip() : request()->ip();
        $userAgent = $request ? substr($request->userAgent() ?? '', 0, 500) : substr(request()->userAgent() ?? '', 0, 500);

        // Sanitize any sensitive keys in details
        if ($details) {
            $sensitiveKeys = ['password', 'password_confirmation', 'current_password', 'token', 'secret', 'otp'];
            foreach ($sensitiveKeys as $k) {
                unset($details[$k]);
            }
        }

        return SecurityEvent::create([
            'user_id' => $user?->id ?? auth()->id(),
            'event_type' => $eventType,
            'severity' => strtolower($severity),
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'details' => $details,
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * Validate a password against the configured security password policy.
     */
    public static function validatePasswordPolicy(string $password): array
    {
        $minLength = (int) Setting::get('security_password_min_length', 8);
        $requireMixedCase = (bool) Setting::get('security_password_require_mixed_case', true);
        $requireNumbers = (bool) Setting::get('security_password_require_numbers', true);
        $requireSymbols = (bool) Setting::get('security_password_require_symbols', false);

        $errors = [];

        if (strlen($password) < $minLength) {
            $errors[] = "Password must be at least {$minLength} characters in length.";
        }

        if ($requireMixedCase && (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password))) {
            $errors[] = 'Password must include both uppercase and lowercase letters.';
        }

        if ($requireNumbers && !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must include at least one number.';
        }

        if ($requireSymbols && !preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Password must include at least one special symbol.';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Check whether an IP address is permitted under IP allowlist policies.
     */
    public static function isIpAllowed(?string $ip): bool
    {
        $enabled = (bool) Setting::get('security_ip_allowlist_enabled', false);
        if (!$enabled || empty($ip)) {
            return true;
        }

        // Always whitelist local loopback to avoid administrative lockout
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return true;
        }

        $allowlistStr = (string) Setting::get('security_allowed_ips', '');
        $allowedList = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $allowlistStr)));

        if (empty($allowedList)) {
            return true;
        }

        return in_array($ip, $allowedList, true);
    }

    /**
     * Generate a new Base32 TOTP secret for 2FA setup.
     */
    public static function generateTotpSecret(): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < 16; $i++) {
            $secret .= $chars[random_int(0, 31)];
        }
        return $secret;
    }

    /**
     * Generate one-time recovery codes for 2FA.
     */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5) . '-' . Str::random(5));
        }
        return $codes;
    }

    /**
     * Calculate TOTP code for a secret at a given timestamp using standard RFC 6238.
     */
    public static function getTotpCode(string $secret, ?int $timestamp = null): string
    {
        $timeSlice = floor(($timestamp ?? time()) / 30);
        $secretKey = self::base32Decode($secret);

        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hm = hash_hmac('sha1', $time, $secretKey, true);
        $offset = ord(substr($hm, -1)) & 0x0F;
        $hashPart = substr($hm, $offset, 4);

        $value = unpack('N', $hashPart)[1] & 0x7FFFFFFF;
        $modulo = $value % 1000000;

        return str_pad((string) $modulo, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a 6-digit TOTP code against a secret with +/- 1 time step tolerance (90s window).
     */
    public static function verifyTotpCode(string $secret, string $code): bool
    {
        $code = trim($code);
        if (strlen($code) !== 6 || !ctype_digit($code)) {
            return false;
        }

        $currentTime = time();
        for ($drift = -1; $drift <= 1; $drift++) {
            $checkTime = $currentTime + ($drift * 30);
            if (hash_equals(self::getTotpCode($secret, $checkTime), $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Decode a Base32 string into raw binary.
     */
    protected static function base32Decode(string $b32): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $b32 = strtoupper($b32);
        $binary = '';

        for ($i = 0; $i < strlen($b32); $i++) {
            $pos = strpos($alphabet, $b32[$i]);
            if ($pos === false) {
                continue;
            }
            $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        for ($i = 0; $i + 8 <= strlen($binary); $i += 8) {
            $bytes .= chr(bindec(substr($binary, $i, 8)));
        }

        return $bytes;
    }

    /**
     * Gather live Security Dashboard metrics.
     */
    public static function getDashboardMetrics(): array
    {
        $failedLoginsToday = FailedLoginAttempt::where('attempted_at', '>=', Carbon::today())->count();
        $criticalEventsCount = SecurityEvent::where('severity', 'critical')
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->count();
        $twoFactorEnabledUsers = User::whereNotNull('two_factor_confirmed_at')->count();
        $suspendedUsers = User::where('status', 'suspended')->count();
        $activeUsers = User::where('status', 'active')->count();

        // Count active sessions from DB if sessions table exists
        $activeSessionsCount = 0;
        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            $activeSessionsCount = DB::table('sessions')
                ->where('last_activity', '>=', Carbon::now()->subHours(2)->timestamp)
                ->count();
        }

        $passwordChanges30d = SecurityEvent::where('event_type', 'password_changed')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->count();

        return [
            'active_sessions' => max(1, $activeSessionsCount),
            'failed_logins_today' => $failedLoginsToday,
            'critical_events_7d' => $criticalEventsCount,
            'suspicious_events_7d' => $criticalEventsCount,
            'two_factor_users' => $twoFactorEnabledUsers,
            'users_with_2fa' => $twoFactorEnabledUsers,
            'suspended_accounts' => $suspendedUsers,
            'locked_accounts' => $suspendedUsers,
            'active_accounts' => $activeUsers,
            'active_users' => $activeUsers,
            'password_changes_30d' => $passwordChanges30d,
        ];
    }

    /**
     * Generate an SVG QR-like visual code representation for verification or TOTP setup.
     * Pure PHP SVG generation requiring zero external dependencies or paid APIs.
     */
    public static function generateQrSvg(string $data, int $size = 160): string
    {
        $gridSize = 25; // Standard 25x25 grid
        $cellSize = $size / $gridSize;
        $hash = hash('sha256', $data);

        // Pre-fill 25x25 matrix
        $matrix = array_fill(0, $gridSize, array_fill(0, $gridSize, 0));

        // 1. Finder patterns (7x7) at Top-Left, Top-Right, Bottom-Left
        $corners = [[0, 0], [0, $gridSize - 7], [$gridSize - 7, 0]];
        foreach ($corners as [$top, $left]) {
            for ($r = 0; $r < 7; $r++) {
                for ($c = 0; $c < 7; $c++) {
                    if ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)) {
                        $matrix[$top + $r][$left + $c] = 1;
                    }
                }
            }
        }

        // 2. Timing patterns
        for ($i = 8; $i < $gridSize - 8; $i++) {
            $matrix[6][$i] = ($i % 2 === 0) ? 1 : 0;
            $matrix[$i][6] = ($i % 2 === 0) ? 1 : 0;
        }

        // 3. Fill remaining cells with pseudo-data derived deterministically from the payload hash
        $hashBits = '';
        for ($i = 0; $i < strlen($hash); $i++) {
            $hashBits .= str_pad(decbin(hexdec($hash[$i])), 4, '0', STR_PAD_LEFT);
        }
        $bitLen = strlen($hashBits);
        $bitIdx = 0;

        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                // Skip finder pattern zones
                if (($r < 8 && $c < 8) || ($r < 8 && $c >= $gridSize - 8) || ($r >= $gridSize - 8 && $c < 8)) {
                    continue;
                }
                // Skip timing patterns
                if ($r === 6 || $c === 6) {
                    continue;
                }
                $bit = (int) $hashBits[$bitIdx % $bitLen];
                $matrix[$r][$c] = $bit;
                $bitIdx++;
            }
        }

        // Build SVG rects
        $rects = '';
        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x = round($c * $cellSize, 2);
                    $y = round($r * $cellSize, 2);
                    $w = ceil($cellSize);
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$w}\" height=\"{$w}\" fill=\"#0f172a\"/>";
                }
            }
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$size}\" height=\"{$size}\" viewBox=\"0 0 {$size} {$size}\" style=\"display:block;margin:0 auto;background:#fff;\">{$rects}</svg>";
    }
}

