<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\MedicineCategoryRequest;
use App\Models\MedicineCategory;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MedicineCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = MedicineCategory::query()->withCount('medicines');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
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

        $categories = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => MedicineCategory::count(),
            'active' => MedicineCategory::where('is_active', true)->count(),
            'inactive' => MedicineCategory::where('is_active', false)->count(),
        ];

        return view('master-data.categories.index', compact('categories', 'stats'));
    }

    public function store(MedicineCategoryRequest $request)
    {
        $validated = $request->validated();
        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        // Ensure unique slug
        $baseSlug = $validated['slug'];
        $count = 1;
        while (MedicineCategory::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$baseSlug}-" . $count++;
        }

        $category = MedicineCategory::create($validated);

        AuditService::log('create', 'master_data', $category, null, $category->toArray());

        return redirect()->route('master-data.categories.index')
            ->with('success', "Category '{$category->name}' created successfully.");
    }

    public function update(MedicineCategoryRequest $request, MedicineCategory $category)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($category->name !== $validated['name']) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $count = 1;
            while (MedicineCategory::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = "{$baseSlug}-" . $count++;
            }
            $validated['slug'] = $slug;
        }

        $oldValues = $category->toArray();
        $category->update($validated);

        AuditService::log('update', 'master_data', $category, $oldValues, $category->fresh()->toArray());

        return redirect()->route('master-data.categories.index')
            ->with('success', "Category '{$category->name}' updated successfully.");
    }

    public function destroy(MedicineCategory $category)
    {
        // Safe delete check: verify no medicines are assigned to this category
        if ($category->medicines()->count() > 0) {
            return redirect()->route('master-data.categories.index')
                ->with('error', "Cannot delete category '{$category->name}' because {$category->medicines()->count()} medicine(s) are linked to it. Please reassign or delete the medicines first.");
        }

        $oldValues = $category->toArray();
        $category->delete();

        AuditService::log('delete', 'master_data', $category, $oldValues, null);

        return redirect()->route('master-data.categories.index')
            ->with('success', "Category '{$category->name}' removed successfully.");
    }
}
