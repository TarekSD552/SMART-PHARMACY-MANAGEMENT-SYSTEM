<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\UnitRequest;
use App\Models\Medicine;
use App\Models\MedicineUnitConversion;
use App\Models\Unit;
use App\Services\AuditService;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        $query = Unit::query()->withCount(['medicines', 'unitConversions']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('symbol', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $units = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Unit::count(),
            'active' => Unit::where('is_active', true)->count(),
            'inactive' => Unit::where('is_active', false)->count(),
        ];

        return view('master-data.units.index', compact('units', 'stats'));
    }

    public function store(UnitRequest $request)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $unit = Unit::create($validated);

        AuditService::log('create', 'master_data', $unit, null, $unit->toArray());

        return redirect()->route('master-data.units.index')
            ->with('success', "Unit '{$unit->name}' added successfully.");
    }

    public function update(UnitRequest $request, Unit $unit)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $oldValues = $unit->toArray();
        $unit->update($validated);

        AuditService::log('update', 'master_data', $unit, $oldValues, $unit->fresh()->toArray());

        return redirect()->route('master-data.units.index')
            ->with('success', "Unit '{$unit->name}' updated successfully.");
    }

    public function destroy(Unit $unit)
    {
        $baseCount = Medicine::where('base_unit_id', $unit->id)->count();
        $convCount = MedicineUnitConversion::where('unit_id', $unit->id)->count();

        if ($baseCount > 0 || $convCount > 0) {
            return redirect()->route('master-data.units.index')
                ->with('error', "Cannot delete unit '{$unit->name}' because it is in use by {$baseCount} medicine(s) as base unit and {$convCount} unit conversion rule(s).");
        }

        $oldValues = $unit->toArray();
        $unit->delete();

        AuditService::log('delete', 'master_data', $unit, $oldValues, null);

        return redirect()->route('master-data.units.index')
            ->with('success', "Unit '{$unit->name}' deleted successfully.");
    }
}
