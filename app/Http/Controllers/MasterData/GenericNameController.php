<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\GenericNameRequest;
use App\Models\GenericName;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GenericNameController extends Controller
{
    public function index(Request $request)
    {
        $query = GenericName::query()->withCount('medicines');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('side_effects', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $generics = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => GenericName::count(),
            'active' => GenericName::where('is_active', true)->count(),
            'inactive' => GenericName::where('is_active', false)->count(),
        ];

        return view('master-data.generics.index', compact('generics', 'stats'));
    }

    public function store(GenericNameRequest $request)
    {
        $validated = $request->validated();
        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        $baseSlug = $validated['slug'];
        $count = 1;
        while (GenericName::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$baseSlug}-" . $count++;
        }

        $generic = GenericName::create($validated);

        AuditService::log('create', 'master_data', $generic, null, $generic->toArray());

        return redirect()->route('master-data.generics.index')
            ->with('success', "Generic '{$generic->name}' added successfully.");
    }

    public function update(GenericNameRequest $request, GenericName $generic)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($generic->name !== $validated['name']) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $count = 1;
            while (GenericName::where('slug', $slug)->where('id', '!=', $generic->id)->exists()) {
                $slug = "{$baseSlug}-" . $count++;
            }
            $validated['slug'] = $slug;
        }

        $oldValues = $generic->toArray();
        $generic->update($validated);

        AuditService::log('update', 'master_data', $generic, $oldValues, $generic->fresh()->toArray());

        return redirect()->route('master-data.generics.index')
            ->with('success', "Generic '{$generic->name}' updated successfully.");
    }

    public function destroy(GenericName $generic)
    {
        if ($generic->medicines()->count() > 0) {
            return redirect()->route('master-data.generics.index')
                ->with('error', "Cannot delete generic formulation '{$generic->name}' because {$generic->medicines()->count()} medicine(s) are linked to it.");
        }

        $oldValues = $generic->toArray();
        $generic->delete();

        AuditService::log('delete', 'master_data', $generic, $oldValues, null);

        return redirect()->route('master-data.generics.index')
            ->with('success', "Generic '{$generic->name}' deleted successfully.");
    }
}
