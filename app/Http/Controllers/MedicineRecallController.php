<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineRecall;
use App\Services\MedicineRecallService;
use Illuminate\Http\Request;

class MedicineRecallController extends Controller
{
    public function __construct(protected MedicineRecallService $recallService) {}

    /**
     * Display list of medicine recalls.
     */
    public function index(Request $request)
    {
        $query = MedicineRecall::with(['creator'])->withCount('items');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->get('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('recall_number', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%")
                  ->orWhere('initiated_by', 'like', "%{$search}%");
            });
        }

        $recalls = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('inventory.recalls.index', compact('recalls'));
    }

    /**
     * Show form to initiate medicine batch recall.
     */
    public function create()
    {
        $batches = MedicineBatch::with(['medicine.baseUnit', 'supplier'])
            ->where('available_quantity', '>', 0)
            ->where('is_recalled', false)
            ->orderBy('batch_number')
            ->get();

        return view('inventory.recalls.create', compact('batches'));
    }

    /**
     * Store and activate medicine recall.
     */
    public function store(Request $request)
    {
        $request->validate([
            'recall_date' => 'required|date',
            'reason' => 'required|string|max:255',
            'initiated_by' => 'required|string|max:150',
            'notes' => 'nullable|string',
            'batch_ids' => 'required|array|min:1',
            'batch_ids.*' => 'required|exists:medicine_batches,id',
        ]);

        $recall = $this->recallService->createRecall($request->all(), auth()->id());

        return redirect()->route('inventory.recalls.show', $recall->id)
            ->with('success', "Recall #{$recall->recall_number} activated. Targeted batches have been quarantined and blocked from dispensary sales.");
    }

    /**
     * Show recall details and complete patient/customer traceability.
     */
    public function show(MedicineRecall $recall)
    {
        $recall->loadMissing([
            'creator',
            'items.medicine.baseUnit',
            'items.batch.supplier',
        ]);

        $traceability = $this->recallService->getRecallTraceability($recall);

        return view('inventory.recalls.show', compact('recall', 'traceability'));
    }

    /**
     * Resolve recall with explicit disposition per batch.
     */
    public function resolve(Request $request, MedicineRecall $recall)
    {
        $request->validate([
            'resolutions' => 'required|array',
            'resolutions.*' => 'required|in:released,quarantined,destroyed,returned_to_supplier',
        ]);

        $this->recallService->resolveRecall($recall, $request->resolutions, auth()->id());

        return redirect()->route('inventory.recalls.show', $recall->id)
            ->with('success', "Medicine recall #{$recall->recall_number} has been resolved.");
    }
}
