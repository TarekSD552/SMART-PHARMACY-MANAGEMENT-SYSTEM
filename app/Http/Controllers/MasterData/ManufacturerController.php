<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\ManufacturerRequest;
use App\Models\Manufacturer;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ManufacturerController extends Controller
{
    public function index(Request $request)
    {
        $query = Manufacturer::query()->withCount('medicines');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $manufacturers = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Manufacturer::count(),
            'active' => Manufacturer::where('is_active', true)->count(),
            'inactive' => Manufacturer::where('is_active', false)->count(),
        ];

        return view('master-data.manufacturers.index', compact('manufacturers', 'stats'));
    }

    public function store(ManufacturerRequest $request)
    {
        $validated = $request->validated();
        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        $baseSlug = $validated['slug'];
        $count = 1;
        while (Manufacturer::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$baseSlug}-" . $count++;
        }

        $manufacturer = Manufacturer::create($validated);

        AuditService::log('create', 'master_data', $manufacturer, null, $manufacturer->toArray());

        return redirect()->route('master-data.manufacturers.index')
            ->with('success', "Manufacturer '{$manufacturer->name}' added successfully.");
    }

    public function update(ManufacturerRequest $request, Manufacturer $manufacturer)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($manufacturer->name !== $validated['name']) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $count = 1;
            while (Manufacturer::where('slug', $slug)->where('id', '!=', $manufacturer->id)->exists()) {
                $slug = "{$baseSlug}-" . $count++;
            }
            $validated['slug'] = $slug;
        }

        $oldValues = $manufacturer->toArray();
        $manufacturer->update($validated);

        AuditService::log('update', 'master_data', $manufacturer, $oldValues, $manufacturer->fresh()->toArray());

        return redirect()->route('master-data.manufacturers.index')
            ->with('success', "Manufacturer '{$manufacturer->name}' updated successfully.");
    }

    public function destroy(Manufacturer $manufacturer)
    {
        if ($manufacturer->medicines()->count() > 0) {
            return redirect()->route('master-data.manufacturers.index')
                ->with('error', "Cannot delete manufacturer '{$manufacturer->name}' because {$manufacturer->medicines()->count()} medicine(s) are associated with it.");
        }

        $oldValues = $manufacturer->toArray();
        $manufacturer->delete();

        AuditService::log('delete', 'master_data', $manufacturer, $oldValues, null);

        return redirect()->route('master-data.manufacturers.index')
            ->with('success', "Manufacturer '{$manufacturer->name}' deleted successfully.");
    }
}
