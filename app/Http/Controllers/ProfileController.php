<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the user profile page.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['role.permissions', 'staffProfile.department', 'staffProfile.designation']);

        // Fetch recent security / account audit events for this user
        $recentActivities = AuditLog::where('user_id', $user->id)
            ->latest('created_at')
            ->take(8)
            ->get();

        // Fetch active sessions from database
        $sessions = collect();
        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            $currentSessionId = $request->session()->getId();
            $sessions = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get()
                ->map(function ($sess) use ($currentSessionId) {
                    $agent = $sess->user_agent ?? 'Unknown Device';
                    $browser = 'Web Browser';
                    if (str_contains($agent, 'Chrome')) {
                        $browser = 'Google Chrome';
                    } elseif (str_contains($agent, 'Firefox')) {
                        $browser = 'Mozilla Firefox';
                    } elseif (str_contains($agent, 'Safari')) {
                        $browser = 'Apple Safari';
                    } elseif (str_contains($agent, 'Edge')) {
                        $browser = 'Microsoft Edge';
                    }

                    return [
                        'id' => $sess->id,
                        'ip_address' => $sess->ip_address,
                        'browser' => $browser,
                        'user_agent' => $agent,
                        'last_active' => Carbon::createFromTimestamp($sess->last_activity),
                        'is_current' => $sess->id === $currentSessionId,
                    ];
                });
        }

        return view('profile.index', compact('user', 'recentActivities', 'sessions'));
    }

    /**
     * Update the user profile details (name, email, phone, avatar).
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ];

        // Safe profile photo upload
        if ($request->hasFile('avatar')) {
            $avatarFile = $request->file('avatar');
            $uploadDir = public_path('uploads/avatars');

            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true, true);
            }

            // Delete old avatar if existing
            if ($user->avatar && File::exists(public_path($user->avatar))) {
                File::delete(public_path($user->avatar));
            }

            $fileName = 'avatar_' . $user->id . '_' . time() . '.' . $avatarFile->getClientOriginalExtension();
            $avatarFile->move($uploadDir, $fileName);
            $updateData['avatar'] = 'uploads/avatars/' . $fileName;
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $user->update($updateData);

        AuditService::log('update', 'profile', $user, $oldValues, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ]);

        return back()->with('success', 'Profile information updated successfully.');
    }

    /**
     * Update the user's password securely.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        AuditService::log('update', 'security', $user, null, [
            'action' => 'password_change',
            'user_id' => $user->id,
        ]);

        return back()->with('success', 'Your password has been changed securely.');
    }

    /**
     * Terminate all other browser sessions for this user.
     */
    public function logoutOtherSessions(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $currentSessionId = $request->session()->getId();

        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', Auth::id())
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        AuditService::log('logout', 'security', Auth::user(), null, [
            'action' => 'logout_other_sessions',
        ]);

        return back()->with('success', 'All other active device sessions have been logged out.');
    }
}
