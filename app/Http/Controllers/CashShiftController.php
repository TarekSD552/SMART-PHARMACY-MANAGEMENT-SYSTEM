<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\User;
use App\Services\CashShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashShiftController extends Controller
{
    protected CashShiftService $shiftService;

    public function __construct(CashShiftService $shiftService)
    {
        $this->shiftService = $shiftService;
    }

    public function index(Request $request)
    {
        $query = CashShift::with(['register', 'cashier']);

        // Non-admin cashiers can only view their own shifts unless they have cash-shift.view-all
        if (!Auth::user()->can('cash-shift.view-all') && !Auth::user()->hasRole('super_admin') && !Auth::user()->hasRole('admin')) {
            $query->where('user_id', Auth::id());
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('cash_register_id')) {
            $query->where('cash_register_id', $request->cash_register_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('opening_time', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('opening_time', '<=', $request->date_to);
        }

        $shifts = $query->latest('opening_time')->paginate(15)->withQueryString();
        $registers = CashRegister::where('is_active', true)->get();
        $cashiers = User::where('is_active', true)->orderBy('name')->get();

        return view('finance.shifts.index', compact('shifts', 'registers', 'cashiers'));
    }

    public function create()
    {
        $registers = CashRegister::where('is_active', true)->get();
        return view('finance.shifts.create', compact('registers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'cash_register_id' => 'required|exists:cash_registers,id',
            'opening_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $shift = $this->shiftService->openShift($validated, Auth::id());

        return redirect()->route('finance.shifts.show', $shift)
            ->with('success', "Cash shift #{$shift->id} opened successfully with " . number_format($shift->opening_balance, 2) . " opening cash.");
    }

    public function show(CashShift $shift)
    {
        $shift->load(['register', 'cashier', 'transactions.creator']);
        $financials = $this->shiftService->calculateShiftFinancials($shift);

        return view('finance.shifts.show', compact('shift', 'financials'));
    }

    public function closeForm(CashShift $shift)
    {
        if ($shift->isClosed()) {
            return redirect()->route('finance.shifts.show', $shift)
                ->with('error', 'This shift is already closed.');
        }

        $shift->load(['register', 'cashier']);
        $financials = $this->shiftService->calculateShiftFinancials($shift);

        return view('finance.shifts.close', compact('shift', 'financials'));
    }

    public function close(Request $request, CashShift $shift)
    {
        $validated = $request->validate([
            'actual_closing_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $closed = $this->shiftService->closeShift($shift, $validated, Auth::id());

        $variance = (float) $closed->difference;
        $statusMsg = $variance === 0.00
            ? 'Cash counted matches expected cash perfectly.'
            : ($variance > 0
                ? "Shift closed with Cash Excess of +" . number_format($variance, 2) . "."
                : "Shift closed with Cash Shortage of " . number_format($variance, 2) . ".");

        return redirect()->route('finance.shifts.show', $closed)
            ->with('success', "Shift #{$closed->id} closed successfully. {$statusMsg}");
    }

    public function addTransaction(Request $request, CashShift $shift)
    {
        $validated = $request->validate([
            'type' => 'required|in:cash_in,cash_out',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:200',
        ]);

        $this->shiftService->recordShiftTransaction($shift, $validated['type'], (float) $validated['amount'], $validated['reason'], Auth::id());

        return redirect()->route('finance.shifts.show', $shift)
            ->with('success', "Drawer {$validated['type']} of " . number_format($validated['amount'], 2) . " recorded.");
    }
}
