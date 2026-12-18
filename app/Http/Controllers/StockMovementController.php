<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::query()
            ->with(['medicine', 'batch', 'unit', 'user']);

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        if ($request->filled('batch_id')) {
            $query->where('batch_id', $request->batch_id);
        }

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $movements = $query->latest('created_at')->paginate(20)->withQueryString();

        $medicines = Medicine::orderBy('name')->get(['id', 'name', 'sku']);
        $movementTypes = StockMovementType::cases();

        // Summary calculations
        $totalIn = (float)StockMovement::sum('quantity_in');
        $totalOut = (float)StockMovement::sum('quantity_out');
        $totalMovements = StockMovement::count();

        return view('inventory.stock-movements', compact(
            'movements',
            'medicines',
            'movementTypes',
            'totalIn',
            'totalOut',
            'totalMovements'
        ));
    }
}
