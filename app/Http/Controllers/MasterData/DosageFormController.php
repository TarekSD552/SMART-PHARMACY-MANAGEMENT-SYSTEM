<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\DosageFormRequest;
use App\Models\DosageForm;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DosageFormController extends Controller
{
    public function index(Request $request)
    {
        $query = DosageForm::query()->withCount('medicines');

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

        $dosageForms = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => DosageForm::count(),
            'active' => DosageForm::where('is_active', true)->count(),
            'inactive' => DosageForm::where('is_active', false)->count(),
        ];

        return view('master-data.dosage-forms.index', compact('dosageForms', 'stats'));
    }

    public function store(DosageFormRequest $request)
    {
        $validated = $request->validated();
        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);

        $baseSlug = $validated['slug'];
        $count = 1;
        while (DosageForm::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$baseSlug}-" . $count++;
        }

        $form = DosageForm::create($validated);

        AuditService::log('create', 'master_data', $form, null, $form->toArray());

        return redirect()->route('master-data.dosage-forms.index')
            ->with('success', "Dosage Form '{$form->name}' added successfully.");
    }

    public function update(DosageFormRequest $request, DosageForm $dosageForm)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($dosageForm->name !== $validated['name']) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $count = 1;
            while (DosageForm::where('slug', $slug)->where('id', '!=', $dosageForm->id)->exists()) {
                $slug = "{$baseSlug}-" . $count++;
            }
            $validated['slug'] = $slug;
        }

        $oldValues = $dosageForm->toArray();
        $dosageForm->update($validated);

        AuditService::log('update', 'master_data', $dosageForm, $oldValues, $dosageForm->fresh()->toArray());

        return redirect()->route('master-data.dosage-forms.index')
            ->with('success', "Dosage Form '{$dosageForm->name}' updated successfully.");
    }

    public function destroy(DosageForm $dosageForm)
    {
        if ($dosageForm->medicines()->count() > 0) {
            return redirect()->route('master-data.dosage-forms.index')
                ->with('error', "Cannot delete dosage form '{$dosageForm->name}' because {$dosageForm->medicines()->count()} medicine(s) are linked to it.");
        }

        $oldValues = $dosageForm->toArray();
        $dosageForm->delete();

        AuditService::log('delete', 'master_data', $dosageForm, $oldValues, null);

        return redirect()->route('master-data.dosage-forms.index')
            ->with('success', "Dosage Form '{$dosageForm->name}' deleted successfully.");
    }
}
