<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Prescription::with(['customer', 'creator', 'items.medicine']);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('prescription_number', 'like', "%{$s}%")
                    ->orWhere('patient_name', 'like', "%{$s}%")
                    ->orWhere('patient_phone', 'like', "%{$s}%")
                    ->orWhere('doctor_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $prescriptions = $query->orderBy('prescription_date', 'desc')->paginate(15)->withQueryString();

        $counts = [
            'total' => Prescription::count(),
            'pending' => Prescription::where('status', 'pending')->count(),
            'partially_dispensed' => Prescription::where('status', 'partially_dispensed')->count(),
            'dispensed' => Prescription::where('status', 'dispensed')->count(),
        ];

        return view('prescriptions.index', compact('prescriptions', 'counts'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get();
        $medicines = Medicine::with('batches')->where('status', 'active')->orderBy('name')->get();

        return view('prescriptions.create', compact('customers', 'medicines'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'patient_name' => 'required|string|max:150',
            'prescription_date' => 'required|date',
            'customer_id' => 'nullable|exists:customers,id',
            'patient_phone' => 'nullable|string|max:50',
            'patient_age' => 'nullable|string|max:20',
            'doctor_name' => 'nullable|string|max:150',
            'doctor_hospital' => 'nullable|string|max:150',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.dosage' => 'nullable|string|max:100',
            'items.*.frequency' => 'nullable|string|max:100',
            'items.*.duration' => 'nullable|string|max:100',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.instructions' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $prescriptionNumber = 'RX-' . strtoupper(Str::random(8));

            $prescription = Prescription::create([
                'prescription_number' => $prescriptionNumber,
                'customer_id' => $request->customer_id,
                'patient_name' => $request->patient_name,
                'patient_phone' => $request->patient_phone,
                'patient_age' => $request->patient_age,
                'doctor_name' => $request->doctor_name,
                'doctor_hospital' => $request->doctor_hospital,
                'prescription_date' => $request->prescription_date,
                'notes' => $request->notes,
                'status' => 'pending',
                'created_by' => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                $med = Medicine::find($item['medicine_id']);
                $instructions = $item['instructions'] ?? $item['frequency'] ?? null;
                PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'medicine_id' => $item['medicine_id'],
                    'medicine_name' => $item['medicine_name'] ?? $med?->name ?? 'Medicine',
                    'dosage' => $item['dosage'] ?? null,
                    'duration' => $item['duration'] ?? null,
                    'quantity' => $item['quantity'],
                    'instructions' => $instructions,
                ]);
            }

            AuditLog::record(
                'Prescription created',
                'prescriptions',
                $prescription->id,
                null,
                ['prescription_number' => $prescriptionNumber, 'patient_name' => $request->patient_name]
            );
        });

        return redirect()->route('prescriptions.index')->with('success', 'Prescription recorded successfully.');
    }

    public function show(Prescription $prescription)
    {
        $prescription->load(['customer', 'creator', 'items.medicine.batches', 'sales']);

        return view('prescriptions.show', compact('prescription'));
    }

    public function updateStatus(Request $request, Prescription $prescription)
    {
        $request->validate([
            'status' => 'required|in:pending,partially_dispensed,dispensed,cancelled',
        ]);

        $oldStatus = $prescription->status;
        $prescription->update(['status' => $request->status]);

        AuditLog::record(
            'Prescription status updated',
            'prescriptions',
            $prescription->id,
            ['status' => $oldStatus],
            ['status' => $request->status]
        );

        return redirect()->back()->with('success', 'Prescription status updated to ' . ucfirst(str_replace('_', ' ', $request->status)) . '.');
    }
}
