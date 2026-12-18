<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Supplier;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TrashController extends Controller
{
    /**
     * Display unified Trash & Recovery catalog.
     */
    public function index(Request $request)
    {
        $selectedModule = $request->input('module', 'all');
        $search = trim($request->input('search', ''));

        $trashedItems = new Collection();

        // 1. Medicines
        if ($selectedModule === 'all' || $selectedModule === 'medicines') {
            $medicines = Medicine::onlyTrashed()
                ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")->orWhere('barcode', 'like', "%{$search}%"))
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'module' => 'medicines',
                        'module_label' => 'Medicine',
                        'title' => $item->name,
                        'identifier' => $item->sku ?: ($item->barcode ?: 'ID: ' . $item->id),
                        'deleted_at' => $item->deleted_at,
                        'model' => $item,
                    ];
                });
            $trashedItems = $trashedItems->concat($medicines);
        }

        // 2. Customers
        if ($selectedModule === 'all' || $selectedModule === 'customers') {
            $customers = Customer::onlyTrashed()
                ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->orWhere('customer_code', 'like', "%{$search}%"))
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'module' => 'customers',
                        'module_label' => 'Customer',
                        'title' => $item->name,
                        'identifier' => $item->customer_code ?: $item->phone,
                        'deleted_at' => $item->deleted_at,
                        'model' => $item,
                    ];
                });
            $trashedItems = $trashedItems->concat($customers);
        }

        // 3. Suppliers
        if ($selectedModule === 'all' || $selectedModule === 'suppliers') {
            $suppliers = Supplier::onlyTrashed()
                ->when($search, fn($q) => $q->where('company_name', 'like', "%{$search}%")->orWhere('contact_person', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'module' => 'suppliers',
                        'module_label' => 'Supplier',
                        'title' => $item->company_name,
                        'identifier' => $item->supplier_code ?: $item->phone,
                        'deleted_at' => $item->deleted_at,
                        'model' => $item,
                    ];
                });
            $trashedItems = $trashedItems->concat($suppliers);
        }

        // 4. Categories
        if ($selectedModule === 'all' || $selectedModule === 'categories') {
            $categories = MedicineCategory::onlyTrashed()
                ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'module' => 'categories',
                        'module_label' => 'Category',
                        'title' => $item->name,
                        'identifier' => $item->slug ?: 'ID: ' . $item->id,
                        'deleted_at' => $item->deleted_at,
                        'model' => $item,
                    ];
                });
            $trashedItems = $trashedItems->concat($categories);
        }

        // Sort descending by deleted_at
        $sortedItems = $trashedItems->sortByDesc('deleted_at')->values();

        // Paginate manually
        $page = (int) $request->input('page', 1);
        $perPage = 15;
        $items = new LengthAwarePaginator(
            $sortedItems->forPage($page, $perPage),
            $sortedItems->count(),
            $perPage,
            $page,
            ['path' => route('trash'), 'query' => $request->query()]
        );

        $metrics = [
            'total_trashed' => Medicine::onlyTrashed()->count() + Customer::onlyTrashed()->count() + Supplier::onlyTrashed()->count() + MedicineCategory::onlyTrashed()->count(),
            'medicines_trashed' => Medicine::onlyTrashed()->count(),
            'customers_trashed' => Customer::onlyTrashed()->count(),
            'suppliers_trashed' => Supplier::onlyTrashed()->count(),
            'categories_trashed' => MedicineCategory::onlyTrashed()->count(),
        ];

        return view('trash.index', compact('items', 'metrics', 'selectedModule'));
    }

    /**
     * Restore a trashed record with conflict validation.
     */
    public function restore(Request $request, string $module, int $id)
    {
        return DB::transaction(function () use ($module, $id) {
            if ($module === 'medicines') {
                $item = Medicine::onlyTrashed()->findOrFail($id);

                // Conflict check 1: SKU
                if (!empty($item->sku) && Medicine::where('sku', $item->sku)->exists()) {
                    return redirect()->back()
                        ->with('error', "Restore Conflict: An active medicine already exists with SKU '{$item->sku}'. Please resolve the conflicting record first.");
                }

                // Conflict check 2: Barcode
                if (!empty($item->barcode) && Medicine::where('barcode', $item->barcode)->exists()) {
                    return redirect()->back()
                        ->with('error', "Restore Conflict: An active medicine already exists with Barcode '{$item->barcode}'.");
                }

                $item->restore();
                AuditService::log('restore', 'medicines', $item);

                return redirect()->back()
                    ->with('success', "Medicine '{$item->name}' restored successfully.");
            }

            if ($module === 'customers') {
                $item = Customer::onlyTrashed()->findOrFail($id);

                if (!empty($item->phone) && Customer::where('phone', $item->phone)->exists()) {
                    return redirect()->back()
                        ->with('error', "Restore Conflict: An active customer already exists with phone number '{$item->phone}'.");
                }

                $item->restore();
                AuditService::log('restore', 'customers', $item);

                return redirect()->back()
                    ->with('success', "Customer '{$item->name}' restored successfully.");
            }

            if ($module === 'suppliers') {
                $item = Supplier::onlyTrashed()->findOrFail($id);

                if (!empty($item->supplier_code) && Supplier::where('supplier_code', $item->supplier_code)->exists()) {
                    return redirect()->back()
                        ->with('error', "Restore Conflict: An active supplier already exists with code '{$item->supplier_code}'.");
                }

                $item->restore();
                AuditService::log('restore', 'suppliers', $item);

                return redirect()->back()
                    ->with('success', "Supplier '{$item->company_name}' restored successfully.");
            }

            if ($module === 'categories') {
                $item = MedicineCategory::onlyTrashed()->findOrFail($id);

                if (MedicineCategory::where('slug', $item->slug)->exists()) {
                    return redirect()->back()
                        ->with('error', "Restore Conflict: An active category already exists with slug '{$item->slug}'.");
                }

                $item->restore();
                AuditService::log('restore', 'categories', $item);

                return redirect()->back()
                    ->with('success', "Category '{$item->name}' restored successfully.");
            }

            return redirect()->back()->with('error', 'Unrecognized module.');
        });
    }

    /**
     * Permanently purge a record with strict financial/inventory dependency guards.
     */
    public function forceDelete(Request $request, string $module, int $id)
    {
        if ($module === 'medicines') {
            $item = Medicine::onlyTrashed()->findOrFail($id);

            // Safety guard: check batches, sales items, purchase items
            if ($item->batches()->exists() || DB::table('sale_items')->where('medicine_id', $id)->exists() || DB::table('purchase_items')->where('medicine_id', $id)->exists()) {
                return redirect()->back()
                    ->with('error', "Action Blocked: Medicine '{$item->name}' has existing batches, purchase records, or sale invoices. Immutable retention policy prohibits permanent deletion.");
            }

            $name = $item->name;
            $item->forceDelete();
            AuditService::log('purge', 'medicines', null, ['id' => $id, 'name' => $name]);

            return redirect()->back()
                ->with('success', "Medicine '{$name}' permanently purged from database.");
        }

        if ($module === 'customers') {
            $item = Customer::onlyTrashed()->findOrFail($id);

            if ($item->sales()->exists()) {
                return redirect()->back()
                    ->with('error', "Action Blocked: Customer '{$item->name}' has associated sales records and cannot be permanently deleted.");
            }

            $name = $item->name;
            $item->forceDelete();
            AuditService::log('purge', 'customers', null, ['id' => $id, 'name' => $name]);

            return redirect()->back()
                ->with('success', "Customer '{$name}' permanently purged.");
        }

        if ($module === 'suppliers') {
            $item = Supplier::onlyTrashed()->findOrFail($id);

            if ($item->purchases()->exists()) {
                return redirect()->back()
                    ->with('error', "Action Blocked: Supplier '{$item->company_name}' has associated purchase orders and cannot be permanently deleted.");
            }

            $name = $item->company_name;
            $item->forceDelete();
            AuditService::log('purge', 'suppliers', null, ['id' => $id, 'name' => $name]);

            return redirect()->back()
                ->with('success', "Supplier '{$name}' permanently purged.");
        }

        if ($module === 'categories') {
            $item = MedicineCategory::onlyTrashed()->findOrFail($id);

            if ($item->medicines()->exists()) {
                return redirect()->back()
                    ->with('error', "Action Blocked: Category '{$item->name}' has medicines assigned to it.");
            }

            $name = $item->name;
            $item->forceDelete();
            AuditService::log('purge', 'categories', null, ['id' => $id, 'name' => $name]);

            return redirect()->back()
                ->with('success', "Category '{$name}' permanently purged.");
        }

        return redirect()->back()->with('error', 'Unrecognized module.');
    }
}
