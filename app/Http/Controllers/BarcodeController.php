<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Services\AuditService;
use App\Services\BarcodeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarcodeController extends Controller
{
    /**
     * Barcode & Labels Index.
     */
    public function index(Request $request)
    {
        $query = Medicine::with(['category', 'batches' => function ($q) {
            $q->where('available_quantity', '>', 0)->orderBy('expiry_date');
        }]);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('barcode_status')) {
            if ($request->barcode_status === 'with_barcode') {
                $query->whereNotNull('barcode')->where('barcode', '!=', '');
            } elseif ($request->barcode_status === 'missing_barcode') {
                $query->where(function ($q) {
                    $q->whereNull('barcode')->orWhere('barcode', '');
                });
            }
        }

        $medicines = $query->orderBy('name')->paginate(15)->withQueryString();

        $metrics = [
            'total' => Medicine::count(),
            'with_barcode' => Medicine::whereNotNull('barcode')->where('barcode', '!=', '')->count(),
            'missing_barcode' => Medicine::where(function ($q) {
                $q->whereNull('barcode')->orWhere('barcode', '');
            })->count(),
        ];

        $categories = MedicineCategory::orderBy('name')->get();

        return view('barcodes.index', compact('medicines', 'metrics', 'categories'));
    }

    /**
     * Automatically generate a unique internal barcode for a medicine.
     */
    public function generate(Medicine $medicine)
    {
        $newBarcode = BarcodeService::generateInternalBarcode($medicine->id);
        $oldBarcode = $medicine->barcode;

        $medicine->update(['barcode' => $newBarcode]);

        AuditService::log('update', 'barcodes', $medicine, [
            'barcode' => $oldBarcode,
        ], [
            'barcode' => $newBarcode,
            'generation_type' => 'internal_auto',
        ]);

        return redirect()->back()
            ->with('success', "Unique barcode {$newBarcode} generated for {$medicine->name}.");
    }

    /**
     * Assign a manual barcode to a medicine with uniqueness validation.
     */
    public function assignManual(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'barcode' => [
                'required',
                'string',
                'min:3',
                'max:50',
                Rule::unique('medicines', 'barcode')->ignore($medicine->id),
            ],
        ], [
            'barcode.required' => 'Please enter a barcode value.',
            'barcode.unique' => 'This barcode is already assigned to another medicine in the catalog.',
        ]);

        $oldBarcode = $medicine->barcode;
        $medicine->update(['barcode' => $validated['barcode']]);

        AuditService::log('update', 'barcodes', $medicine, [
            'barcode' => $oldBarcode,
        ], [
            'barcode' => $validated['barcode'],
            'generation_type' => 'manual_assigned',
        ]);

        return redirect()->back()
            ->with('success', "Barcode updated to '{$validated['barcode']}' for {$medicine->name}.");
    }

    /**
     * Render printable label sheet (Single or Bulk).
     */
    public function print(Request $request)
    {
        $validated = $request->validate([
            'medicine_id' => ['required', 'exists:medicines,id'],
            'batch_id' => ['nullable', 'exists:medicine_batches,id'],
            'template' => ['nullable', 'in:small,medium,large'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $medicine = Medicine::with('category')->findOrFail($validated['medicine_id']);

        if (empty($medicine->barcode)) {
            return redirect()->back()
                ->with('error', "Medicine '{$medicine->name}' does not have a barcode. Please generate or assign one first.");
        }

        $batch = null;
        if (!empty($validated['batch_id'])) {
            $batch = MedicineBatch::find($validated['batch_id']);
        } else {
            // Find earliest expiring batch with stock or latest created
            $batch = MedicineBatch::where('medicine_id', $medicine->id)
                ->where('available_quantity', '>', 0)
                ->orderBy('expiry_date')
                ->first()
                ?? MedicineBatch::where('medicine_id', $medicine->id)->latest('id')->first();
        }

        $template = $validated['template'] ?? 'medium';
        $quantity = (int) ($validated['quantity'] ?? 1);

        $barcodeSvg = BarcodeService::generateCode128Svg(
            $medicine->barcode,
            $template === 'small' ? 32 : ($template === 'large' ? 55 : 42),
            $template === 'small' ? 1 : 2
        );

        return view('barcodes.print', compact('medicine', 'batch', 'template', 'quantity', 'barcodeSvg'));
    }
}
