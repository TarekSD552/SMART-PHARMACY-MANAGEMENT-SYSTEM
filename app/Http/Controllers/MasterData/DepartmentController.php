<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\DepartmentRequest;
use App\Models\Department;
use App\Services\AuditService;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Department::query()->withCount('staffProfiles');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $departments = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Department::count(),
            'active' => Department::where('is_active', true)->count(),
            'inactive' => Department::where('is_active', false)->count(),
        ];

        return view('master-data.departments.index', compact('departments', 'stats'));
    }

    public function store(DepartmentRequest $request)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $department = Department::create($validated);

        AuditService::log('create', 'master_data', $department, null, $department->toArray());

        return redirect()->route('master-data.departments.index')
            ->with('success', "Department '{$department->name}' created successfully.");
    }

    public function update(DepartmentRequest $request, Department $department)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $oldValues = $department->toArray();
        $department->update($validated);

        AuditService::log('update', 'master_data', $department, $oldValues, $department->fresh()->toArray());

        return redirect()->route('master-data.departments.index')
            ->with('success', "Department '{$department->name}' updated successfully.");
    }

    public function destroy(Department $department)
    {
        if ($department->staffProfiles()->count() > 0) {
            return redirect()->route('master-data.departments.index')
                ->with('error', "Cannot delete department '{$department->name}' because {$department->staffProfiles()->count()} staff member(s) are assigned to it.");
        }

        $oldValues = $department->toArray();
        $department->delete();

        AuditService::log('delete', 'master_data', $department, $oldValues, null);

        return redirect()->route('master-data.departments.index')
            ->with('success', "Department '{$department->name}' removed successfully.");
    }
}
