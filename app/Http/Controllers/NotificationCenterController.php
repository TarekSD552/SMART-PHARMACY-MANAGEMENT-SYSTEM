<?php

namespace App\Http\Controllers;

use App\Models\ApplicationNotification;
use App\Models\NotificationRule;
use App\Models\Setting;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationCenterController extends Controller
{
    /**
     * Display Notification Center listing.
     */
    public function index(Request $request)
    {
        $status = $request->input('status', 'unread');
        $userId = Auth::id();

        $query = ApplicationNotification::query()
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhereNull('user_id');
            });

        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $notifications = $query->latest('id')->paginate(15)->withQueryString();

        $counts = [
            'unread' => ApplicationNotification::whereNull('read_at')
                ->where(fn($q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
                ->count(),
            'read' => ApplicationNotification::whereNotNull('read_at')
                ->where(fn($q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
                ->count(),
            'urgent' => ApplicationNotification::whereIn('priority', ['urgent', 'high'])
                ->whereNull('read_at')
                ->where(fn($q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
                ->count(),
            'all' => ApplicationNotification::where(fn($q) => $q->where('user_id', $userId)->orWhereNull('user_id'))->count(),
        ];

        $availableTypes = ApplicationNotification::distinct()->pluck('type')->filter()->values();

        return view('notifications.index', compact('notifications', 'counts', 'status', 'availableTypes'));
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(ApplicationNotification $notification)
    {
        NotificationService::markAsRead($notification->id);

        return redirect()->back()
            ->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead()
    {
        $count = NotificationService::markAllAsRead(Auth::id());

        return redirect()->back()
            ->with('success', "{$count} notifications marked as read.");
    }

    /**
     * Dismiss / delete notification.
     */
    public function destroy(ApplicationNotification $notification)
    {
        $notification->delete();

        return redirect()->back()
            ->with('success', 'Notification dismissed.');
    }

    /**
     * View Notification Rules configuration.
     */
    public function rules()
    {
        $rules = NotificationRule::all();

        $settings = [
            'low_stock' => (bool) Setting::get('notification_rule_low_stock', true),
            'out_of_stock' => (bool) Setting::get('notification_rule_out_of_stock', true),
            'near_expiry' => (bool) Setting::get('notification_rule_near_expiry', true),
            'expiry_warning_days' => (int) Setting::get('notification_expiry_warning_days', 60),
            'approval_request' => (bool) Setting::get('notification_rule_approval_request', true),
            'recall' => (bool) Setting::get('notification_rule_recall', true),
        ];

        return view('notifications.rules', compact('rules', 'settings'));
    }

    /**
     * Update Notification Rules configuration.
     */
    public function updateRules(Request $request)
    {
        $validated = $request->validate([
            'low_stock' => ['nullable', 'boolean'],
            'out_of_stock' => ['nullable', 'boolean'],
            'near_expiry' => ['nullable', 'boolean'],
            'expiry_warning_days' => ['required', 'integer', 'min:1', 'max:365'],
            'approval_request' => ['nullable', 'boolean'],
            'recall' => ['nullable', 'boolean'],
        ]);

        Setting::set('notification_rule_low_stock', $request->boolean('low_stock'), 'notifications', 'boolean', 'Enable low stock notifications');
        Setting::set('notification_rule_out_of_stock', $request->boolean('out_of_stock'), 'notifications', 'boolean', 'Enable out of stock notifications');
        Setting::set('notification_rule_near_expiry', $request->boolean('near_expiry'), 'notifications', 'boolean', 'Enable near expiry notifications');
        Setting::set('notification_expiry_warning_days', (int) $validated['expiry_warning_days'], 'notifications', 'integer', 'Threshold days for near expiry');
        Setting::set('notification_rule_approval_request', $request->boolean('approval_request'), 'notifications', 'boolean', 'Enable approval notifications');
        Setting::set('notification_rule_recall', $request->boolean('recall'), 'notifications', 'boolean', 'Enable medicine recall notifications');

        // Also sync NotificationRule model rows if present
        $events = [
            'low_stock' => $request->boolean('low_stock'),
            'out_of_stock' => $request->boolean('out_of_stock'),
            'near_expiry' => $request->boolean('near_expiry'),
            'approval_request' => $request->boolean('approval_request'),
            'recall' => $request->boolean('recall'),
        ];

        foreach ($events as $event => $isActive) {
            NotificationRule::updateOrCreate(
                ['trigger_event' => $event],
                [
                    'name' => ucwords(str_replace('_', ' ', $event)) . ' Alert',
                    'is_active' => $isActive,
                    'threshold_days' => $event === 'near_expiry' ? (int) $validated['expiry_warning_days'] : null,
                ]
            );
        }

        return redirect()->route('notifications.rules')
            ->with('success', 'Notification preferences and operational rules updated successfully.');
    }
}
