<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\User;
use App\Services\CashShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashRegisterController extends Controller
{
    protected CashShiftService $shiftService;

    public function __construct(CashShiftService $shiftService)
    {
        $this->shiftService = $shiftService;
    }

    public function index()
    {
        $registers = CashRegister::with(['assignedUser', 'shifts.cashier'])->get();

        $activeShift = CashShift::where('user_id', Auth::id())
            ->where('status', 'open')
            ->latest('opening_time')
            ->first();

        $activeShiftFinancials = $activeShift ? $this->shiftService->calculateShiftFinancials($activeShift) : null;

        $recentShifts = CashShift::with(['register', 'cashier'])
            ->latest('opening_time')
            ->limit(10)
            ->get();

        return view('finance.registers.index', compact('registers', 'activeShift', 'activeShiftFinancials', 'recentShifts'));
    }

    public function create()
    {
        $users = User::where('is_active', true)->orderBy('name')->get();
        return view('finance.registers.create', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'register_code' => 'required|string|max:50|unique:cash_registers,register_code',
            'location' => 'nullable|string|max:100',
            'assigned_user_id' => 'nullable|exists:users,id',
            'is_active' => 'nullable|boolean',
        ]);

        $register = CashRegister::create([
            'name' => trim($validated['name']),
            'register_code' => trim($validated['register_code']),
            'location' => $validated['location'] ?? null,
            'assigned_user_id' => $validated['assigned_user_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('finance.registers.index')
            ->with('success', "Cash Register '{$register->name}' created successfully.");
    }
}
