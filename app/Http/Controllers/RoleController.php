<?php

namespace App\Http\Controllers;

use App\Http\Requests\RolePermissionRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount(['users', 'permissions'])->get();
        $totalUsers = \App\Models\User::count();
        $totalPermissions = Permission::count();

        return view('roles.index', compact('roles', 'totalUsers', 'totalPermissions'));
    }

    public function create()
    {
        $allPermissions = Permission::all()->groupBy('module');

        return view('roles.create', compact('allPermissions'));
    }

    public function store(RolePermissionRequest $request)
    {
        $validated = $request->validated();
        $permissionIds = $validated['permissions'] ?? [];

        $role = DB::transaction(function () use ($validated, $permissionIds) {
            $baseSlug = Str::slug($validated['name'], '_');
            $slug = $baseSlug;
            $counter = 1;
            while (Role::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '_' . $counter++;
            }

            $role = Role::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_system' => false,
            ]);

            if (!empty($permissionIds)) {
                $role->permissions()->sync($permissionIds);
            }

            return $role;
        });

        AuditService::log('create', 'roles', $role, null, [
            'name' => $role->name,
            'slug' => $role->slug,
            'permissions_count' => count($permissionIds),
        ]);

        return redirect()->route('roles.index')
            ->with('success', "Custom role '{$role->name}' created successfully with " . count($permissionIds) . " permissions.");
    }

    public function edit(Role $role)
    {
        // Load role permissions
        $rolePermissions = $role->permissions->pluck('id')->toArray();

        // Get all permissions grouped by module
        $allPermissions = Permission::all()->groupBy('module');

        return view('roles.edit', compact('role', 'rolePermissions', 'allPermissions'));
    }

    public function update(RolePermissionRequest $request, Role $role)
    {
        $validated = $request->validated();
        $permissionIds = $validated['permissions'] ?? [];

        // Safety: Protect Super Admin from being stripped of core permissions
        if ($role->slug === 'super_admin') {
            $requiredCorePermissions = Permission::whereIn('slug', [
                'dashboard.view',
                'staff.view', 'staff.create', 'staff.edit',
                'roles.view', 'roles.create', 'roles.edit',
                'settings.view', 'settings.edit',
            ])->pluck('id')->toArray();

            // Ensure required core permissions remain attached
            $permissionIds = array_unique(array_merge($permissionIds, $requiredCorePermissions));
        }

        if ($request->filled('name') && !$role->is_system) {
            $role->name = $validated['name'];
        }
        if ($request->has('description')) {
            $role->description = $validated['description'];
        }
        $role->save();

        $oldPermissionIds = $role->permissions()->pluck('permissions.id')->toArray();
        $role->permissions()->sync($permissionIds);

        AuditService::log('update', 'roles', $role, [
            'permissions_count' => count($oldPermissionIds),
        ], [
            'permissions_count' => count($permissionIds),
        ]);

        return redirect()->route('roles.index')
            ->with('success', "Permissions updated successfully for role '{$role->name}'.");
    }

    public function destroy(Role $role)
    {
        $protectedSlugs = ['super_admin', 'admin', 'manager', 'pharmacist', 'cashier', 'inventory_staff'];

        if ($role->is_system || in_array($role->slug, $protectedSlugs, true)) {
            return redirect()->back()
                ->with('error', "System core role '{$role->name}' is protected and cannot be deleted.");
        }

        if ($role->users()->exists()) {
            $userCount = $role->users()->count();
            return redirect()->back()
                ->with('error', "Cannot delete role '{$role->name}' because {$userCount} staff members are assigned to it. Reassign them first.");
        }

        $roleName = $role->name;
        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->delete();
        });

        AuditService::log('delete', 'roles', null, [
            'id' => $role->id,
            'name' => $roleName,
        ], null);

        return redirect()->route('roles.index')
            ->with('success', "Role '{$roleName}' deleted successfully.");
    }
}
