<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicineRequest;
use App\Models\DosageForm;
use App\Models\GenericName;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Unit;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        $query = Medicine::query()
            ->with(['category', 'generic', 'manufacturer', 'dosageForm', 'baseUnit'])
            ->withSum('batches as total_stock', 'available_quantity');

        // Search filters
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('internal_code', 'like', "%{$search}%")
                  ->orWhereHas('generic', function ($gq) use ($search) {
                      $gq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('manufacturer', function ($mq) use ($search) {
                      $mq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('generic_id')) {
            $query->where('generic_id', $request->generic_id);
        }

        if ($request->filled('manufacturer_id')) {
            $query->where('manufacturer_id', $request->manufacturer_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('prescription')) {
            $query->where('is_prescription_required', $request->prescription === 'yes');
        }

        $medicines = $query->latest()->paginate(15)->withQueryString();

        // Exact database metrics
        $metrics = [
            'total' => Medicine::count(),
            'active' => Medicine::where('status', 'active')->count(),
            'inactive' => Medicine::where('status', 'inactive')->count(),
            'prescription' => Medicine::where('is_prescription_required', true)->count(),
        ];

        // Master lists for filter dropdowns
        $categories = MedicineCategory::where('is_active', true)->orderBy('name')->get();
        $generics = GenericName::where('is_active', true)->orderBy('name')->get();
        $manufacturers = Manufacturer::where('is_active', true)->orderBy('name')->get();

        return view('medicines.index', compact('medicines', 'metrics', 'categories', 'generics', 'manufacturers'));
    }

    public function create()
    {
        $categories = MedicineCategory::where('is_active', true)->orderBy('name')->get();
        $generics = GenericName::where('is_active', true)->orderBy('name')->get();
        $manufacturers = Manufacturer::where('is_active', true)->orderBy('name')->get();
        $dosageForms = DosageForm::where('is_active', true)->orderBy('name')->get();
        $units = Unit::where('is_active', true)->orderBy('name')->get();

        return view('medicines.create', compact('categories', 'generics', 'manufacturers', 'dosageForms', 'units'));
    }

    public function store(MedicineRequest $request)
    {
        $validated = $request->validated();
        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_prescription_required'] = $request->boolean('is_prescription_required');
        $validated['is_taxable'] = $request->boolean('is_taxable');
        $validated['is_narcotic'] = $request->boolean('is_narcotic');

        // Handle unique slug
        $baseSlug = $validated['slug'];
        $count = 1;
        while (Medicine::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$baseSlug}-" . $count++;
        }

        // Handle image upload if present
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('medicines', $filename, 'public');
            $validated['image'] = $path;
        }

        $medicine = Medicine::create($validated);

        AuditService::log('create', 'medicines', $medicine, null, $medicine->toArray());

        return redirect()->route('medicines.show', $medicine)
            ->with('success', "Medicine '{$medicine->name}' added to catalog successfully.");
    }

    public function show(Medicine $medicine)
    {
        $medicine->load([
            'category',
            'generic',
            'manufacturer',
            'dosageForm',
            'baseUnit',
            'unitConversions.unit',
            'batches' => function ($b) {
                $b->latest();
            },
            'batches.supplier',
            'stockMovements' => function ($sm) {
                $sm->latest('created_at')->take(20);
            },
            'stockMovements.batch',
            'stockMovements.unit',
            'stockMovements.user',
        ]);

        $availableUnits = Unit::where('is_active', true)
            ->where('id', '!=', $medicine->base_unit_id)
            ->whereNotIn('id', $medicine->unitConversions->pluck('unit_id'))
            ->get();

        $suppliers = \App\Models\Supplier::where('status', 'active')->orderBy('company_name')->get();

        return view('medicines.show', compact('medicine', 'availableUnits', 'suppliers'));
    }

    public function edit(Medicine $medicine)
    {
        $categories = MedicineCategory::where('is_active', true)->orderBy('name')->get();
        $generics = GenericName::where('is_active', true)->orderBy('name')->get();
        $manufacturers = Manufacturer::where('is_active', true)->orderBy('name')->get();
        $dosageForms = DosageForm::where('is_active', true)->orderBy('name')->get();
        $units = Unit::where('is_active', true)->orderBy('name')->get();

        return view('medicines.edit', compact('medicine', 'categories', 'generics', 'manufacturers', 'dosageForms', 'units'));
    }

    public function update(MedicineRequest $request, Medicine $medicine)
    {
        $validated = $request->validated();
        $validated['is_prescription_required'] = $request->boolean('is_prescription_required');
        $validated['is_taxable'] = $request->boolean('is_taxable');
        $validated['is_narcotic'] = $request->boolean('is_narcotic');

        if ($medicine->name !== $validated['name']) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $count = 1;
            while (Medicine::where('slug', $slug)->where('id', '!=', $medicine->id)->exists()) {
                $slug = "{$baseSlug}-" . $count++;
            }
            $validated['slug'] = $slug;
        }

        if ($request->hasFile('image')) {
            if ($medicine->image) {
                Storage::disk('public')->delete($medicine->image);
            }
            $file = $request->file('image');
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('medicines', $filename, 'public');
            $validated['image'] = $path;
        }

        $oldValues = $medicine->toArray();
        $medicine->update($validated);

        AuditService::log('update', 'medicines', $medicine, $oldValues, $medicine->fresh()->toArray());

        return redirect()->route('medicines.show', $medicine)
            ->with('success', "Medicine '{$medicine->name}' updated successfully.");
    }

    public function destroy(Medicine $medicine)
    {
        // Safe delete check: check active batches with stock, or sales/purchase history
        $hasActiveStock = $medicine->batches()->where('available_quantity', '>', 0)->exists();
        $hasSales = $medicine->saleItems()->exists();
        $hasPurchases = $medicine->purchaseItems()->exists();

        if ($hasActiveStock || $hasSales || $hasPurchases) {
            return redirect()->back()
                ->with('error', "Cannot delete medicine '{$medicine->name}' because it has active inventory stock or historical transaction records. You can set its status to Inactive or Discontinued instead.");
        }

        $oldValues = $medicine->toArray();
        $medicine->delete();

        AuditService::log('delete', 'medicines', $medicine, $oldValues, null);

        return redirect()->route('medicines.index')
            ->with('success', "Medicine '{$medicine->name}' moved to trash successfully.");
    }
}
