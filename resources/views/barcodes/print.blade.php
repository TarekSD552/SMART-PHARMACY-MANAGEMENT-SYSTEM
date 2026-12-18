@extends('layouts.app')

@section('title', 'Print Barcode Labels - ' . $medicine->name)

@section('content')
<style>
    /* Screen styling */
    .label-preview-container {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        justify-content: flex-start;
        padding: 20px;
        background: var(--bg-surface, #fff);
        border: 1px dashed var(--border-color, #cbd5e1);
        border-radius: 12px;
    }
    .barcode-label {
        background: #ffffff;
        color: #111827;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 8px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        text-align: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        page-break-inside: avoid;
    }

    /* Template sizes */
    .barcode-label.template-small {
        width: 160px;
        min-height: 100px;
        font-size: 9px;
        padding: 6px;
    }
    .barcode-label.template-medium {
        width: 210px;
        min-height: 130px;
        font-size: 11px;
        padding: 10px;
    }
    .barcode-label.template-large {
        width: 290px;
        min-height: 175px;
        font-size: 13px;
        padding: 14px;
    }

    .barcode-label .store-title {
        font-size: 0.75em;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        margin-bottom: 2px;
    }
    .barcode-label .med-title {
        font-weight: 700;
        line-height: 1.15;
        color: #0f172a;
    }
    .barcode-label .batch-info {
        font-size: 0.85em;
        color: #334155;
        margin: 3px 0;
    }
    .barcode-label .price-tag {
        font-weight: 800;
        font-size: 1.05em;
        color: #0f172a;
    }

    /* Print media styles */
    @media print {
        body * {
            visibility: hidden;
        }
        .printable-sheet, .printable-sheet * {
            visibility: visible;
        }
        .printable-sheet {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            background: #fff;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
        }
        .no-print {
            display: none !important;
        }
        .barcode-label {
            box-shadow: none !important;
            border: 1px solid #94a3b8 !important;
        }
    }
</style>

<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2 no-print">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('barcodes.index') }}" class="text-decoration-none">Barcode &amp; Labels</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Print Sheet</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-0 text-body">Print Barcode Labels: {{ $medicine->name }}</h1>
            <p class="text-muted small mb-0">Select template dimension and quantity to generate print-ready thermal labels.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-pharmacy-primary px-4" onclick="window.print()">
                <i class="bi bi-printer me-2"></i>Print Labels (Ctrl + P)
            </button>
            <a href="{{ route('barcodes.index') }}" class="btn btn-pharmacy-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Catalog
            </a>
        </div>
    </div>

    <!-- CONFIGURATION PANEL -->
    <div class="card-variant-d p-3 mb-4 no-print">
        <form method="GET" action="{{ route('barcodes.print') }}" class="row g-3 align-items-end">
            <input type="hidden" name="medicine_id" value="{{ $medicine->id }}">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Select Batch (for Expiry &amp; MRP):</label>
                <select name="batch_id" class="form-select">
                    <option value="">Default / Earliest Expiry Batch</option>
                    @foreach($medicine->batches as $b)
                        <option value="{{ $b->id }}" {{ ($batch && $batch->id == $b->id) ? 'selected' : '' }}>
                            Batch #{{ $b->batch_number }} &bull; Exp: {{ $b->expiry_date->format('M Y') }} &bull; MRP: ৳{{ number_format($b->selling_price, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Label Dimension Template:</label>
                <select name="template" class="form-select">
                    <option value="small" {{ $template === 'small' ? 'selected' : '' }}>Small (38mm × 25mm)</option>
                    <option value="medium" {{ $template === 'medium' ? 'selected' : '' }}>Medium (50mm × 30mm)</option>
                    <option value="large" {{ $template === 'large' ? 'selected' : '' }}>Large (75mm × 50mm)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Label Quantity:</label>
                <input type="number" name="quantity" class="form-control" min="1" max="100" value="{{ $quantity }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-pharmacy-secondary w-100">
                    <i class="bi bi-arrow-repeat me-1"></i>Update Sheet
                </button>
            </div>
        </form>
    </div>

    <!-- PRINTABLE LABELS GRID -->
    <div class="label-preview-container printable-sheet">
        @for($i = 0; $i < $quantity; $i++)
            <div class="barcode-label template-{{ $template }}">
                <div class="store-title">
                    {{ \App\Models\Setting::get('pharmacy_name', 'SMART DISPENSARY') }}
                </div>
                <div class="med-title">
                    {{ $medicine->name }}
                    @if($medicine->strength)
                        <span style="font-weight: 500;">{{ $medicine->strength }}</span>
                    @endif
                </div>
                <div class="batch-info">
                    @if($batch)
                        <span>B: {{ $batch->batch_number }}</span> &bull; 
                        <span>Exp: {{ $batch->expiry_date->format('m/y') }}</span>
                    @else
                        <span>SKU: {{ $medicine->sku ?: 'N/A' }}</span>
                    @endif
                </div>
                <div class="my-1">
                    {!! $barcodeSvg !!}
                </div>
                <div class="price-tag">
                    MRP: ৳{{ number_format($batch ? $batch->selling_price : 0, 2) }}
                </div>
            </div>
        @endfor
    </div>
</div>
@endsection
