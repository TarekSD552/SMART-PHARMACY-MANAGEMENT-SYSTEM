<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thermal Receipt - {{ $sale->invoice_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Courier New', Courier, monospace, 'Consolas', sans-serif;
            color: #000;
        }

        body {
            background: #f4f6f8;
            padding: 10px;
            display: flex;
            justify-content: center;
        }

        .receipt-container {
            width: 80mm;
            max-width: 80mm;
            background: #fff;
            padding: 12px 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .fw-bold { font-weight: bold; }
        .fs-title { font-size: 14px; font-weight: bold; }
        .fs-normal { font-size: 11px; }
        .fs-small { font-size: 9.5px; }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .divider-double {
            border-top: 2px dashed #000;
            margin: 6px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }

        th, td {
            padding: 3px 1px;
            vertical-align: top;
        }

        .no-print {
            margin-bottom: 12px;
            text-align: center;
        }

        .btn-print {
            padding: 8px 16px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            font-size: 12px;
        }

        @media print {
            body {
                background: none;
                padding: 0;
                margin: 0;
            }

            .receipt-container {
                width: 80mm;
                max-width: 80mm;
                padding: 4px 2px;
                box-shadow: none;
            }

            .no-print {
                display: none !important;
            }

            @page {
                size: 80mm auto;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div>
        <div class="no-print">
            <button class="btn-print" onclick="window.print()">🖨️ Print Receipt [80mm]</button>
        </div>

        <div class="receipt-container">
            <!-- PHARMACY HEADER -->
            <div class="text-center">
                <div class="fs-title">{{ $pharmacy->name ?? config('app.name', 'SMART PHARMACY') }}</div>
                <div class="fs-small">{{ $pharmacy->address ?? 'Main Dispensary Outlet' }}</div>
                <div class="fs-small">Phone: {{ $pharmacy->phone ?? '+880 1700-000000' }}</div>
                @if(!empty($pharmacy->license_number))
                    <div class="fs-small">Drug Lic: {{ $pharmacy->license_number }}</div>
                @endif
                @if(!empty($pharmacy->tax_number))
                    <div class="fs-small">BIN/VAT: {{ $pharmacy->tax_number }}</div>
                @endif
            </div>

            <div class="divider"></div>

            <!-- INVOICE METADATA -->
            <div class="fs-small">
                <div style="display: flex; justify-content: space-between;">
                    <span>INV: <strong>{{ $sale->invoice_number }}</strong></span>
                    <span>{{ $sale->sale_date ? $sale->sale_date->format('d/m/Y') : date('d/m/Y') }}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Time: {{ $sale->sale_date ? $sale->sale_date->format('h:i A') : date('h:i A') }}</span>
                    <span>Cashier: {{ $sale->cashier->name ?? 'Staff' }}</span>
                </div>
                <div>
                    Cust: {{ $sale->customer ? $sale->customer->name : 'Walk-in Customer' }}
                    @if($sale->customer && $sale->customer->phone)
                        ({{ $sale->customer->phone }})
                    @endif
                </div>
            </div>

            <div class="divider"></div>

            <!-- ITEMS TABLE -->
            <table>
                <thead>
                    <tr style="border-bottom: 1px dashed #000;">
                        <th class="text-left" style="width: 45%;">Item</th>
                        <th class="text-right" style="width: 15%;">Qty</th>
                        <th class="text-right" style="width: 18%;">Rate</th>
                        <th class="text-right" style="width: 22%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="text-left">
                                <div class="fw-bold">{{ $item->medicine->name ?? 'Medicine' }}</div>
                                <div class="fs-small" style="font-size: 8px;">
                                    B:{{ $item->batch->batch_number ?? '-' }}
                                    @if($item->batch)
                                        Exp:{{ $item->batch->expiry_date->format('m/y') }}
                                    @endif
                                </div>
                            </td>
                            <td class="text-right">{{ (float) $item->quantity }} {{ $item->unit->symbol ?? $item->unit->name ?? '' }}</td>
                            <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-right fw-bold">{{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="divider"></div>

            <!-- FINANCIAL TOTALS -->
            <div class="fs-normal">
                <div style="display: flex; justify-content: space-between;">
                    <span>Subtotal:</span>
                    <span>৳{{ number_format($sale->subtotal, 2) }}</span>
                </div>
                @if($sale->discount_amount > 0)
                    <div style="display: flex; justify-content: space-between;">
                        <span>Discount:</span>
                        <span>-৳{{ number_format($sale->discount_amount, 2) }}</span>
                    </div>
                @endif
                @if($sale->tax_amount > 0)
                    <div style="display: flex; justify-content: space-between;">
                        <span>Tax / VAT:</span>
                        <span>+৳{{ number_format($sale->tax_amount, 2) }}</span>
                    </div>
                @endif

                <div class="divider"></div>

                <div style="display: flex; justify-content: space-between;" class="fw-bold fs-title">
                    <span>GRAND TOTAL:</span>
                    <span>৳{{ number_format($sale->grand_total, 2) }}</span>
                </div>

                <div class="divider"></div>

                <!-- PAYMENTS -->
                <div style="display: flex; justify-content: space-between;">
                    <span>Paid Amount:</span>
                    <span class="fw-bold">৳{{ number_format($sale->paid_amount, 2) }}</span>
                </div>

                @if($sale->change_amount > 0)
                    <div style="display: flex; justify-content: space-between;">
                        <span>Change Returned:</span>
                        <span>৳{{ number_format($sale->change_amount, 2) }}</span>
                    </div>
                @endif

                @if($sale->due_amount > 0)
                    <div style="display: flex; justify-content: space-between; font-weight: bold;">
                        <span>Due / Receivable:</span>
                        <span>৳{{ number_format($sale->due_amount, 2) }}</span>
                    </div>
                @endif

                @if($sale->payments->count() > 0)
                    <div class="fs-small" style="margin-top: 4px;">
                        Tenders:
                        @foreach($sale->payments as $p)
                            <span>{{ $p->paymentMethod->name ?? 'Cash' }}: ৳{{ number_format($p->amount, 2) }}@if(!$loop->last), @endif</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="divider-double"></div>

            <!-- QR VERIFICATION -->
            @if(($invoiceSetting->show_qr_verification ?? true) && !empty($sale->verification_url))
                <div class="text-center" style="margin: 8px 0;">
                    {!! \App\Services\SecurityService::generateQrSvg($sale->verification_url, 90) !!}
                    <div style="font-size: 8px; margin-top: 2px; color: #475569;">Scan to Verify Official Invoice</div>
                </div>
                <div class="divider"></div>
            @endif

            <!-- FOOTER & TERMS -->
            <div class="text-center fs-small">
                <div>{{ $invoiceSetting->footer_text ?? ($pharmacy->invoice_footer ?? 'Thank you for your purchase!') }}</div>
                <div style="margin-top: 2px;">{{ $invoiceSetting->terms_and_conditions ?? 'Goods once sold cannot be returned without original receipt.' }}</div>
                <div style="margin-top: 4px; font-size: 8px;">Software by Smart Pharmacy POS</div>
            </div>
        </div>
    </div>
</body>
</html>
