@extends('layouts.app')

@section('title', 'Purchases & Inbound Goods Receipts')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Purchases</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1 text-body" style="letter-spacing: -0.025em;">Purchases &amp; Goods Receipts</h1>
            <p class="text-muted small mb-0">Inbound medicine procurement, batch traceability, unit conversion, and supplier payable ledger.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if(auth()->user()->hasPermission('purchases.create'))
                <a href="{{ route('purchases.create') }}" class="btn btn-pharmacy-primary">
                    <i class="bi bi-plus-lg me-1"></i> New Purchase Entry
                </a>
            @endif
        </div>
    </div>

    <!-- 8 MULTI-COLOR 3D METRICS CARDS -->
    <div class="row g-3 mb-4">
        <!-- 1. Total Purchases -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-teal p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Purchases</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_purchases']) }}</div>
                        <div class="text-muted small mt-1">All recorded procurement</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-cart-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Today's Purchases -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Today's Purchases</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['today_purchases']) }}</div>
                        <div class="text-muted small mt-1">Logged today</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-calendar-event fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. This Month Purchases -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-blue p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">This Month</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['month_purchases']) }}</div>
                        <div class="text-muted small mt-1">Current calendar month</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-calendar-month fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Total Purchase Amount -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Amount</div>
                        <div class="h3 fw-bold mb-0 text-body">${{ number_format($metrics['total_amount'], 2) }}</div>
                        <div class="text-muted small mt-1">Received procurement total</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-currency-dollar fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Paid Amount -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Paid Amount</div>
                        <div class="h3 fw-bold mb-0 text-body">${{ number_format($metrics['paid_amount'], 2) }}</div>
                        <div class="text-muted small mt-1">Disbursed to suppliers</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Supplier Due / Payable -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-orange p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Supplier Due</div>
                        <div class="h3 fw-bold mb-0 text-body">${{ number_format($metrics['due_amount'], 2) }}</div>
                        <div class="text-muted small mt-1">Outstanding payable balance</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Draft Purchases -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-rose p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Draft Purchases</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['draft_purchases']) }}</div>
                        <div class="text-muted small mt-1">Pending receipt &amp; stock update</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-pencil-square fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- 8. Completed Purchases -->
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="card-variant-a card-theme-indigo p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Received / Final</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['completed_purchases']) }}</div>
                        <div class="text-muted small mt-1">Stock ledger posted</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-boxes fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card-variant-d p-3 mb-4">
        <form action="{{ route('purchases.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control form-control-sm border-start-0" placeholder="Search PO #, invoice #, supplier..." value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-6 col-md-2">
                <select name="supplier_id" class="form-select form-select-sm">
                    <option value="">All Suppliers</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                            {{ $sup->company_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>
                            {{ $st->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">All Payments</option>
                    @foreach($paymentStatuses as $pst)
                        <option value="{{ $pst->value }}" {{ request('payment_status') === $pst->value ? 'selected' : '' }}>
                            {{ $pst->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 d-flex gap-2">
                <div class="btn-group btn-group-sm w-100" role="group">
                    <a href="{{ route('purchases.index', array_merge(request()->except('quick_date'), ['quick_date' => 'today'])) }}" class="btn btn-outline-secondary {{ request('quick_date') === 'today' ? 'active' : '' }}">Today</a>
                    <a href="{{ route('purchases.index', array_merge(request()->except('quick_date'), ['quick_date' => 'this_week'])) }}" class="btn btn-outline-secondary {{ request('quick_date') === 'this_week' ? 'active' : '' }}">Week</a>
                    <a href="{{ route('purchases.index', array_merge(request()->except('quick_date'), ['quick_date' => 'this_month'])) }}" class="btn btn-outline-secondary {{ request('quick_date') === 'this_month' ? 'active' : '' }}">Month</a>
                </div>
                <button type="submit" class="btn btn-sm btn-pharmacy-primary px-3">Filter</button>
                @if(request()->anyFilled(['search', 'supplier_id', 'status', 'payment_status', 'quick_date', 'date_from', 'date_to']))
                    <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-outline-danger" title="Reset Filters"><i class="bi bi-x-circle"></i></a>
                @endif
            </div>
        </form>
    </div>

    <!-- PURCHASES DATA TABLE -->
    <div class="card-variant-d p-0 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                <thead class="table-light text-muted text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-3 py-3">PO Number</th>
                        <th class="py-3">Date</th>
                        <th class="py-3">Supplier</th>
                        <th class="py-3 text-center">Items</th>
                        <th class="py-3 text-end">Subtotal</th>
                        <th class="py-3 text-end">Discount</th>
                        <th class="py-3 text-end">Grand Total</th>
                        <th class="py-3 text-end">Paid</th>
                        <th class="py-3 text-end">Due</th>
                        <th class="py-3 text-center">Payment</th>
                        <th class="py-3 text-center">Status</th>
                        <th class="pe-3 py-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $p)
                        <tr>
                            <td class="ps-3 fw-bold">
                                <a href="{{ route('purchases.show', $p) }}" class="text-decoration-none text-body">
                                    {{ $p->purchase_number }}
                                </a>
                                @if($p->invoice_number)
                                    <div class="small text-muted font-monospace">Inv: {{ $p->invoice_number }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $p->purchase_date->format('M d, Y') }}</div>
                                <div class="small text-muted">{{ $p->purchase_date->diffForHumans() }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $p->supplier->company_name ?? '—' }}</div>
                                <div class="small text-muted font-monospace">{{ $p->supplier->supplier_code ?? '' }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">
                                    {{ $p->items_count }} {{ Str::plural('item', $p->items_count) }}
                                </span>
                            </td>
                            <td class="text-end font-monospace text-muted">${{ number_format($p->subtotal, 2) }}</td>
                            <td class="text-end font-monospace text-muted">
                                @if($p->discount_amount > 0)
                                    <span class="text-danger">-${{ number_format($p->discount_amount, 2) }}</span>
                                @else
                                    $0.00
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold text-body">${{ number_format($p->grand_total, 2) }}</td>
                            <td class="text-end font-monospace text-success">${{ number_format($p->paid_amount, 2) }}</td>
                            <td class="text-end font-monospace {{ $p->due_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                ${{ number_format($p->due_amount, 2) }}
                            </td>
                            <td class="text-center">
                                @php
                                    $payVal = is_object($p->payment_status) ? $p->payment_status->value : $p->payment_status;
                                @endphp
                                @if($payVal === 'paid')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Paid</span>
                                @elseif($payVal === 'partially_paid')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1">Partial</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Unpaid</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @php
                                    $statVal = is_object($p->status) ? $p->status->value : $p->status;
                                @endphp
                                @if($statVal === 'draft')
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">Draft</span>
                                @elseif(in_array($statVal, ['received', 'completed']))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Received</span>
                                @elseif($statVal === 'pending')
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1">Pending</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">{{ ucfirst($statVal) }}</span>
                                @endif
                            </td>
                            <td class="pe-3 text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-icon btn-ghost-secondary rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('purchases.show', $p) }}">
                                                <i class="bi bi-eye text-primary me-2"></i> View Details
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('purchases.print', $p) }}" target="_blank">
                                                <i class="bi bi-printer text-muted me-2"></i> Print Voucher
                                            </a>
                                        </li>
                                        @if($p->isDraft())
                                            @if(auth()->user()->hasPermission('purchases.edit'))
                                                <li>
                                                    <a class="dropdown-item py-2" href="{{ route('purchases.edit', $p) }}">
                                                        <i class="bi bi-pencil text-warning me-2"></i> Edit Draft
                                                    </a>
                                                </li>
                                            @endif
                                            @if(auth()->user()->hasPermission('purchases.receive'))
                                                <li>
                                                    <form action="{{ route('purchases.receive', $p) }}" method="POST" onsubmit="return confirm('Receive goods for purchase #{{ $p->purchase_number }}? This will update stock ledger and supplier payable.');">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item py-2 text-success">
                                                            <i class="bi bi-box-seam me-2"></i> Receive Purchase
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif
                                            @if(auth()->user()->hasPermission('purchases.delete'))
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <form action="{{ route('purchases.destroy', $p) }}" method="POST" onsubmit="return confirm('Delete this unconfirmed draft purchase?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item py-2 text-danger">
                                                            <i class="bi bi-trash me-2"></i> Delete Draft
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-5 text-muted">
                                <i class="bi bi-cart-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                <div class="fw-semibold">No purchase records found</div>
                                <div class="small">Try adjusting search parameters or create a new purchase entry.</div>
                                @if(auth()->user()->hasPermission('purchases.create'))
                                    <a href="{{ route('purchases.create') }}" class="btn btn-sm btn-pharmacy-primary mt-3">
                                        <i class="bi bi-plus-lg me-1"></i> Create First Purchase
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($purchases->hasPages())
            <div class="d-flex justify-content-between align-items-center p-3 border-top">
                <div class="small text-muted">
                    Showing {{ $purchases->firstItem() }} to {{ $purchases->lastItem() }} of {{ $purchases->total() }} purchases
                </div>
                <div>{{ $purchases->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection
