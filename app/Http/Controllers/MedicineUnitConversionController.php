<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicineUnitConversionRequest;
use App\Models\Medicine;
use App\Models\MedicineUnitConversion;
use App\Services\AuditService;
use Illuminate\Http\Request;

class MedicineUnitConversionController extends Controller
{
    public function store(MedicineUnitConversionRequest $request, Medicine $medicine)
    {
        $validated = $request->validated();
        $validated['medicine_id'] = $medicine->id;
        $validated['is_purchase_unit'] = $request->boolean('is_purchase_unit');
        $validated['is_sale_unit'] = $request->boolean('is_sale_unit', true);

        $conversion = MedicineUnitConversion::create($validated);

        AuditService::log('create', 'medicines', $conversion, null, $conversion->toArray());

        return redirect()->route('medicines.show', ['medicine' => $medicine, 'tab' => 'conversions'])
            ->with('success', "Packaging conversion rule added (1 {$conversion->unit->name} = {$conversion->conversion_factor} {$medicine->baseUnit->name}).");
    }

    public function destroy(Medicine $medicine, MedicineUnitConversion $conversion)
    {
        if ($conversion->medicine_id !== $medicine->id) {
            abort(404);
        }

        $oldValues = $conversion->toArray();
        $conversion->delete();

        AuditService::log('delete', 'medicines', $conversion, $oldValues, null);

        return redirect()->route('medicines.show', ['medicine' => $medicine, 'tab' => 'conversions'])
            ->with('success', "Unit conversion rule removed successfully.");
    }
}
