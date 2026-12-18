<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\GenericName;
use App\Models\Manufacturer;
use Illuminate\Http\Request;

class MedicineLookupController extends Controller
{
    /**
     * Fast Medicine Lookup & Inventory Catalog Directory.
     * Provides brand, generic, strength, sellable batches, and price.
     * Does NOT provide autonomous clinical prescribing advice.
     */
    public function index(Request $request)
    {
        $query = Medicine::with(['category', 'generic', 'manufacturer', 'batches' => function ($b) {
            $b->where('status', 'active')->where('available_quantity', '>', 0);
        }]);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('sku', 'like', "%{$s}%")
                    ->orWhere('barcode', 'like', "%{$s}%")
                    ->orWhereHas('generic', function ($g) use ($s) {
                        $g->where('name', 'like', "%{$s}%");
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

        $medicines = $query->orderBy('name')->paginate(20)->withQueryString();

        $categories = MedicineCategory::orderBy('name')->get();
        $generics = GenericName::orderBy('name')->get();
        $manufacturers = Manufacturer::orderBy('name')->get();

        return view('lookup.index', compact('medicines', 'categories', 'generics', 'manufacturers'));
    }

    /**
     * Live search endpoint returning JSON for fast autocomplete.
     */
    public function search(Request $request)
    {
        $term = trim($request->get('q', ''));
        if (strlen($term) < 2) {
            return response()->json([]);
        }

        $results = Medicine::with(['category', 'generic', 'batches' => function ($b) {
            $b->where('status', 'active')->where('available_quantity', '>', 0);
        }])
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%")
                    ->orWhereHas('generic', function ($g) use ($term) {
                        $g->where('name', 'like', "%{$term}%");
                    });
            })
            ->limit(15)
            ->get()
            ->map(function ($med) {
                $totalStock = (float) $med->batches->sum('available_quantity');
                return [
                    'id' => $med->id,
                    'name' => $med->name,
                    'generic' => $med->generic?->name ?? '—',
                    'category' => $med->category?->name ?? '—',
                    'strength' => $med->strength ?? '—',
                    'form' => $med->dosageForm?->name ?? '—',
                    'price' => (float) ($med->selling_price ?? 0),
                    'total_stock' => $totalStock,
                    'is_available' => $totalStock > 0,
                    'batches_count' => $med->batches->count(),
                ];
            });

        return response()->json($results);
    }
}
