<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\AuditService;
use App\Services\StaffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()
            ->with(['role', 'staffProfile.department', 'staffProfile.designation']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereHas('staffProfile', function ($sq) use ($search) {
                      $sq->where('employee_code', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('department_id')) {
            $query->whereHas('staffProfile', function ($sq) use ($request) {
                $sq->where('department_id', $request->department_id);
            });
        }

        $staffMembers = $query->latest()->paginate(15)->withQueryString();

        $metrics = [
            'total' => User::count(),
            'active' => User::where('status', 'active')->count(),
            'inactive' => User::where('status', 'inactive')->count(),
            'suspended' => User::where('status', 'suspended')->count(),
            'roles_count' => Role::count(),
        ];

        $roles = Role::orderBy('name')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('staff.index', compact('staffMembers', 'metrics', 'roles', 'departments'));
    }

    public function create()
    {
        $roles = Role::orderBy('name')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $designations = Designation::where('is_active', true)->orderBy('name')->get();

        $suggestedCode = StaffService::generateStaffCode();

        return view('staff.create', compact('roles', 'departments', 'designations', 'suggestedCode'));
    }

    public function store(StaffRequest $request)
    {
        $validated = $request->validated();
        $employeeCode = !empty($validated['employee_code']) ? $validated['employee_code'] : StaffService::generateStaffCode();

        $user = DB::transaction(function () use ($validated, $employeeCode) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role_id' => $validated['role_id'],
                'status' => $validated['status'],
                'password' => Hash::make($validated['password']),
            ]);

            StaffProfile::create([
                'user_id' => $user->id,
                'employee_code' => $employeeCode,
                'department_id' => $validated['department_id'] ?? null,
                'designation_id' => $validated['designation_id'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'emergency_contact' => $validated['emergency_contact'] ?? null,
                'national_id' => $validated['national_id'] ?? null,
                'address' => $validated['address'] ?? null,
                'qualification' => $validated['qualification'] ?? null,
                'salary' => $validated['salary'] ?? null,
            ]);

            return $user;
        });

        AuditService::log('create', 'staff', $user, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'status' => $user->status,
            'employee_code' => $employeeCode,
        ]);

        return redirect()->route('staff.index')
            ->with('success', "Staff member '{$user->name}' created successfully with ID: {$employeeCode}.");
    }

    public function show(User $staff)
    {
        $staff->load(['role.permissions', 'staffProfile.department', 'staffProfile.designation']);

        $recentAudits = AuditLog::where('user_id', $staff->id)
            ->latest('created_at')
            ->take(10)
            ->get();

        $stats = [
            'sales_count' => $staff->sales()->count(),
            'purchases_count' => $staff->purchases()->count(),
            'shifts_count' => $staff->cashShifts()->count(),
        ];

        return view('staff.show', compact('staff', 'recentAudits', 'stats'));
    }

    public function edit(User $staff)
    {
        $staff->load('staffProfile');
        $roles = Role::orderBy('name')->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $designations = Designation::where('is_active', true)->orderBy('name')->get();

        return view('staff.edit', compact('staff', 'roles', 'departments', 'designations'));
    }

    public function update(StaffRequest $request, User $staff)
    {
        $validated = $request->validated();

        // Safety: Prevent self-lockout or removing own super_admin role
        if (auth()->id() === $staff->id) {
            if ($staff->isSuperAdmin() && (int)$validated['role_id'] !== $staff->role_id) {
                return redirect()->back()
                    ->with('error', 'You cannot change your own Super Admin role.');
            }
            if (in_array($validated['status'], ['inactive', 'suspended'])) {
                return redirect()->back()
                    ->with('error', 'You cannot deactivate your own active session account.');
            }
        }

        // Safety: Prevent deactivating or demoting the final Super Admin
        if (StaffService::isFinalSuperAdmin($staff)) {
            $targetRole = Role::find($validated['role_id']);
            if (!$targetRole || $targetRole->slug !== 'super_admin') {
                return redirect()->back()
                    ->with('error', 'Action blocked: This is the system\'s only active Super Admin account. At least one Super Admin must remain.');
            }
            if ($validated['status'] !== 'active') {
                return redirect()->back()
                    ->with('error', 'Action blocked: Cannot deactivate or suspend the final active Super Admin account.');
            }
        }

        $oldUserData = [
            'name' => $staff->name,
            'email' => $staff->email,
            'phone' => $staff->phone,
            'role_id' => $staff->role_id,
            'status' => $staff->status,
        ];

        DB::transaction(function () use ($staff, $validated) {
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role_id' => $validated['role_id'],
                'status' => $validated['status'],
            ];

            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $staff->update($userData);

            $profileData = [
                'employee_code' => $validated['employee_code'] ?? ($staff->staffProfile->employee_code ?? StaffService::generateStaffCode()),
                'department_id' => $validated['department_id'] ?? null,
                'designation_id' => $validated['designation_id'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'emergency_contact' => $validated['emergency_contact'] ?? null,
                'national_id' => $validated['national_id'] ?? null,
                'address' => $validated['address'] ?? null,
                'qualification' => $validated['qualification'] ?? null,
                'salary' => $validated['salary'] ?? null,
            ];

            $staff->staffProfile()->updateOrCreate(
                ['user_id' => $staff->id],
                $profileData
            );
        });

        AuditService::log('update', 'staff', $staff, $oldUserData, [
            'name' => $staff->name,
            'email' => $staff->email,
            'role_id' => $staff->role_id,
            'status' => $staff->status,
        ]);

        return redirect()->route('staff.index')
            ->with('success', "Staff member '{$staff->name}' updated successfully.");
    }

    public function destroy(User $staff)
    {
        if (auth()->id() === $staff->id) {
            return redirect()->back()
                ->with('error', 'You cannot delete your own account.');
        }

        // Safety: Prevent deleting final Super Admin
        if (StaffService::isFinalSuperAdmin($staff)) {
            return redirect()->back()
                ->with('error', 'Action blocked: This is the system\'s only active Super Admin account. At least one Super Admin must remain.');
        }

        // Safety: Check for transactional dependencies
        if (StaffService::hasTransactionalHistory($staff)) {
            return redirect()->back()
                ->with('error', "Cannot delete staff member '{$staff->name}' because they have recorded sales, purchases, or register shifts. Please deactivate or suspend the account instead.");
        }

        $oldValues = $staff->toArray();
        $staff->delete();

        AuditService::log('delete', 'staff', $staff, $oldValues, null);

        return redirect()->route('staff.index')
            ->with('success', "Staff member '{$staff->name}' deleted successfully.");
    }

    public function resetPassword(Request $request, User $staff)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $staff->update([
            'password' => Hash::make($validated['password']),
        ]);

        AuditService::log('update', 'staff', $staff, null, [
            'action' => 'admin_password_reset',
            'user_id' => $staff->id,
        ]);

        return redirect()->back()
            ->with('success', "Password for '{$staff->name}' has been reset successfully.");
    }
}
