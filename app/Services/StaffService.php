<?php

namespace App\Services;

use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffService
{
    /**
     * Generate a unique, collision-resistant Staff ID / Employee Code.
     * Follows pattern: STF-00001
     */
    public static function generateStaffCode(): string
    {
        return DB::transaction(function () {
            // Find highest numeric suffix among STF- codes
            $latest = StaffProfile::where('employee_code', 'LIKE', 'STF-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $nextNumber = 1;
            if ($latest && preg_match('/STF-(\d+)/', $latest->employee_code, $matches)) {
                $nextNumber = ((int) $matches[1]) + 1;
            } else {
                $maxId = StaffProfile::max('id') ?? 0;
                $nextNumber = $maxId + 1;
            }

            // Ensure unique guarantee
            $code = 'STF-' . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
            while (StaffProfile::where('employee_code', $code)->exists()) {
                $nextNumber++;
                $code = 'STF-' . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
            }

            return $code;
        });
    }

    /**
     * Verify whether a given user is the final active Super Admin.
     */
    public static function isFinalSuperAdmin(User $user): bool
    {
        if (!$user->isSuperAdmin()) {
            return false;
        }

        $activeSuperAdmins = User::whereHas('role', function ($q) {
            $q->where('slug', 'super_admin');
        })->where('status', 'active')->count();

        return $activeSuperAdmins <= 1;
    }

    /**
     * Check if a staff member has recorded transactions that prevent hard deletion.
     */
    public static function hasTransactionalHistory(User $user): bool
    {
        return $user->sales()->exists()
            || $user->purchases()->exists()
            || $user->cashShifts()->exists()
            || DB::table('stock_movements')->where('user_id', $user->id)->exists()
            || DB::table('approval_actions')->where('user_id', $user->id)->exists();
    }
}
