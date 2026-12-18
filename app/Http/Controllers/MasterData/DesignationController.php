<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\DesignationRequest;
use App\Models\Designation;
use App\Services\AuditService;
use Illuminate\Http\Request;

class DesignationController extends Controller
{
    public function index(Request $request)
    {
        $query = Designation::query()->withCount('staffProfiles');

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

        $designations = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Designation::count(),
            'active' => Designation::where('is_active', true)->count(),
            'inactive' => Designation::where('is_active', false)->count(),
        ];

        return view('master-data.designations.index', compact('designations', 'stats'));
    }

    public function store(DesignationRequest $request)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $designation = Designation::create($validated);

        AuditService::log('create', 'master_data', $designation, null, $designation->toArray());

        return redirect()->route('master-data.designations.index')
            ->with('success', "Designation '{$designation->name}' created successfully.");
    }

    public function update(DesignationRequest $request, Designation $designation)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $oldValues = $designation->toArray();
        $designation->update($validated);

        AuditService::log('update', 'master_data', $designation, $oldValues, $designation->fresh()->toArray());

        return redirect()->route('master-data.designations.index')
            ->with('success', "Designation '{$designation->name}' updated successfully.");
    }

    public function destroy(Designation $designation)
    {
        if ($designation->staffProfiles()->count() > 0) {
            return redirect()->route('master-data.designations.index')
                ->with('error', "Cannot delete designation '{$designation->name}' because {$designation->staffProfiles()->count()} staff member(s) are assigned to it.");
        }

        $oldValues = $designation->toArray();
        $designation->delete();

        AuditService::log('delete', 'master_data', $designation, $oldValues, null);

        return redirect()->route('master-data.designations.index')
            ->with('success', "Designation '{$designation->name}' removed successfully.");
    }
}
