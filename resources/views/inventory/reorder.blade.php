@extends('layouts.app')

@section('title', 'Low Stock & Reorder Suggestions')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Reorder Suggestions & Low Stock</h2>
            <p class="text-muted small mb-0">Deterministic reorder calculations based on minimum stock levels & sellable inventory</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-0 pt-4 px-4 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Items Below Reorder Threshold</h5>
            <span class="badge bg-warning text-dark">{{ count($suggestions) }} Medicines Requiring Replenishment</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Medicine</th>
                            <th>Status</th>
                            <th class="text-center">Sellable Stock</th>
                            <th class="text-center">Reorder Level</th>
                            <th class="text-center">Suggested Order</th>
                            <th>Preferred Supplier</th>
                            <th class="text-end">Last Cost</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suggestions as $item)
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold text-dark d-block">{{ $item['medicine']->name }}</span>
                                <small class="text-muted">{{ $item['medicine']->generic_name }}</small>
                            </td>
                            <td>
                                @if($item['stock_status'] === 'OUT_OF_STOCK')
                                    <span class="badge bg-danger">OUT OF STOCK</span>
                                @else
                                    <span class="badge bg-warning text-dark">LOW STOCK</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold {{ $item['sellable_stock'] <= 0 ? 'text-danger' : 'text-warning text-dark' }}">
                                {{ number_format($item['sellable_stock']) }} {{ $item['medicine']->unit->name ?? 'units' }}
                            </td>
                            <td class="text-center text-muted">
                                {{ number_format($item['reorder_level']) }}
                            </td>
                            <td class="text-center fw-bold text-primary fs-6">
                                +{{ number_format($item['suggested_order_quantity']) }}
                            </td>
                            <td>
                                <span class="fw-medium text-dark">{{ $item['preferred_supplier']->name ?? 'Default Supplier' }}</span>
                            </td>
                            <td class="text-end font-monospace">
                                ${{ number_format($item['last_purchase_cost'] ?? 0, 2) }}
                            </td>
                            <td class="text-end pe-4">
                                <form action="{{ route('inventory.reorder.create-purchase') }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="medicine_id" value="{{ $item['medicine']->id }}">
                                    <input type="hidden" name="quantity" value="{{ $item['suggested_order_quantity'] }}">
                                    <input type="hidden" name="supplier_id" value="{{ $item['preferred_supplier']->id ?? '' }}">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-cart-plus me-1"></i> Draft PO
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-check-circle display-6 d-block mb-2 text-success opacity-50"></i>
                                All inventory levels are healthy! No medicines currently below reorder thresholds.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
