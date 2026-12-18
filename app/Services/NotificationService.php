<?php

namespace App\Services;

use App\Models\ApplicationNotification;
use App\Models\NotificationRule;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Create an in-app notification with deduplication.
     */
    public static function send(
        string $type,
        string $title,
        string $message,
        ?int $userId = null,
        string $priority = 'normal',
        ?string $actionUrl = null,
        ?array $data = null
    ): ?ApplicationNotification {
        // Check if rule is active for this type
        if (!self::isTypeEnabled($type)) {
            return null;
        }

        $referenceId = $data['reference_id'] ?? null;

        // Deduplication: Avoid duplicate unread notifications of the same type & reference
        $existing = ApplicationNotification::where('type', $type)
            ->whereNull('read_at')
            ->when($userId, fn($q) => $q->where('user_id', $userId))
            ->when($referenceId, function ($q) use ($referenceId) {
                $q->where('data->reference_id', $referenceId);
            }, function ($q) use ($title) {
                $q->where('title', $title);
            })
            ->first();

        if ($existing) {
            // Deduplicated: Do not create duplicate
            return $existing;
        }

        return ApplicationNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'priority' => $priority,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'data' => $data,
            'read_at' => null,
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * Check whether a given notification type is enabled via rules or settings.
     */
    public static function isTypeEnabled(string $type): bool
    {
        // Check NotificationRule table
        $rule = NotificationRule::where('trigger_event', $type)->first();
        if ($rule) {
            return (bool) $rule->is_active;
        }

        // Check settings key fallback: notification_rule_{type}
        return (bool) Setting::get("notification_rule_{$type}", true);
    }

    /**
     * Get real unread notification count for a user (including global notifications).
     */
    public static function getUnreadCount(?int $userId = null): int
    {
        return ApplicationNotification::whereNull('read_at')
            ->when($userId, function ($q) use ($userId) {
                $q->where(function ($sub) use ($userId) {
                    $sub->where('user_id', $userId)
                        ->orWhereNull('user_id');
                });
            })
            ->count();
    }

    /**
     * Mark a single notification as read.
     */
    public static function markAsRead(int $notificationId, ?int $userId = null): bool
    {
        $notification = ApplicationNotification::find($notificationId);
        if (!$notification) {
            return false;
        }

        $notification->update(['read_at' => Carbon::now()]);
        return true;
    }

    /**
     * Mark all notifications as read for a user (or globally).
     */
    public static function markAllAsRead(?int $userId = null): int
    {
        return ApplicationNotification::whereNull('read_at')
            ->when($userId, function ($q) use ($userId) {
                $q->where(function ($sub) use ($userId) {
                    $sub->where('user_id', $userId)
                        ->orWhereNull('user_id');
                });
            })
            ->update(['read_at' => Carbon::now()]);
    }

    /**
     * Helper to trigger low stock alert.
     */
    public static function alertLowStock(int $medicineId, string $medicineName, float $currentStock, float $reorderLevel): ?ApplicationNotification
    {
        return self::send(
            type: 'low_stock',
            title: "Low Stock Alert: {$medicineName}",
            message: "Stock has fallen to {$currentStock} units (Reorder threshold: {$reorderLevel}).",
            userId: null,
            priority: 'high',
            actionUrl: route('inventory'),
            data: [
                'reference_id' => $medicineId,
                'medicine_name' => $medicineName,
                'current_stock' => $currentStock,
                'reorder_level' => $reorderLevel,
            ]
        );
    }

    /**
     * Helper to trigger approval alert.
     */
    public static function alertApprovalRequest(string $requestNumber, string $requestType, float $amount, ?int $recipientId = null): ?ApplicationNotification
    {
        return self::send(
            type: 'approval_request',
            title: "Pending Approval: {$requestNumber}",
            message: "New {$requestType} request #{$requestNumber} of amount ৳" . number_format($amount, 2) . " requires your authorization.",
            userId: $recipientId,
            priority: 'urgent',
            actionUrl: route('approvals.index'),
            data: [
                'request_number' => $requestNumber,
                'request_type' => $requestType,
                'amount' => $amount,
            ]
        );
    }
}
