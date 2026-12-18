<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Sales Invoice - {{ $sale->invoice_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
        }

        body {
            background: #f1f5f9;
            padding: 24px;
            display: flex;
            justify-content: center;
        }

        .invoice-card {
            width: 210mm;
            min-height: 297mm;
            background: #fff;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border-radius: 8px;
            display: flex;
            flex-column: column;
            justify-content: space-between;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 24px;
            margin-bottom: 24px;
        }

        .brand-title {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .brand-subtitle {
            font-size: 13px;
            color: #64748b;
            margin-top: 4px;
            line-height: 1.4;
        }

        .invoice-badge {
            text-align: right;
        }

        .invoice-number {
            font-size: 20px;
            font-weight: 700;
            color: #2563eb;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 28px;
            background: #f8fafc;
            padding: 16px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }

        .meta-block h4 {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 6px;
        }

        .meta-block p {
            font-size: 14px;
            line-height: 1.4;
            color: #0f172a;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        table.items-table th {
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 10px 12px;
            text-align: left;
            border-bottom: 2px solid #cbd5e1;
        }

        table.items-table td {
            padding: 12px;
            font-size: 13px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .financials-summary {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 30px;
        }

        .summary-table {
            width: 300px;
            font-size: 14px;
        }

        .summary-table div {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            color: #475569;
        }

        .summary-table .total-row {
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            margin: 6px 0;
            padding: 8px 0;
        }

        .payments-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 12px;
        }

        .payments-table th, .payments-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .footer-terms {
            border-top: 1px solid #e2e8f0;
            padding-top: 16px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
            line-height: 1.5;
        }

        .no-print {
            margin-bottom: 16px;
            text-align: center;
        }

        .btn-print {
            padding: 10px 20px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
        }

        @media print {
            body {
                background: none;
                padding: 0;
            }

            .invoice-card {
                width: 100%;
                min-height: auto;
                box-shadow: none;
                border-radius: 0;
                padding: 20px;
            }

            .no-print {
                display: none !important;
            }

            @page {
                size: A4;
                margin: 12mm;
            }
        }
    </style>
</head>
<body>
    <div>
        <div class="no-print">
            <button class="btn-print" onclick="window.print()">🖨️ Print A4 Invoice</button>
        </div>

        <div class="invoice-card">
            <div>
                <!-- HEADER -->
                <div class="header-section">
                    <div>
                        <div class="brand-title">{{ $pharmacy->name ?? config('app.name', 'SMART PHARMACY') }}</div>
                        <div class="brand-subtitle">
                            {{ $pharmacy->address ?? 'Main Road Outlet, Central Plaza' }}<br>
                            Phone: {{ $pharmacy->phone ?? '+880 1700-000000' }} | Email: {{ $pharmacy->email ?? 'info@pharmacy.com' }}<br>
                            @if(!empty($pharmacy->license_number)) Drug Lic: {{ $pharmacy->license_number }} | @endif
                            @if(!empty($pharmacy->tax_number)) BIN/VAT: {{ $pharmacy->tax_number }} @endif
                        </div>
                    </div>
                    <div class="invoice-badge">
                        <div style="font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Retail Sales Invoice</div>
                        <div class="invoice-number">{{ $sale->invoice_number }}</div>
                        <div style="font-size: 13px; color: #64748b; margin-top: 4px;">Date: {{ $sale->sale_date ? $sale->sale_date->format('d M Y, h:i A') : date('d M Y') }}</div>
                    </div>
                </div>

                <!-- METADATA: CUSTOMER & CASHIER -->
                <div class="meta-grid">
                    <div class="meta-block">
                        <h4>Customer Information</h4>
                        @if($sale->customer)
                            <p>
                                <strong>{{ $sale->customer->name }}</strong><br>
                                Phone: {{ $sale->customer->phone }}<br>
                                Code: {{ $sale->customer->customer_code }}
                                @if($sale->customer->address)<br>Address: {{ $sale->customer->address }}@endif
                            </p>
                        @else
                            <p>
                                <strong>Walk-in Customer</strong><br>
                                Direct dispensary counter cash checkout.
                            </p>
                        @endif
                    </div>
                    <div class="meta-block">
                        <h4>Billing &amp; Dispensary Details</h4>
                        <p>
                            Cashier: <strong>{{ $sale->cashier->name ?? 'System Staff' }}</strong><br>
                            Payment Status: <strong style="text-transform: capitalize;">{{ str_replace('_', ' ', $sale->payment_status?->value ?? $sale->payment_status) }}</strong><br>
                            Sale Status: <strong style="text-transform: capitalize;">{{ $sale->status?->value ?? $sale->status }}</strong>
                        </p>
                    </div>
                </div>

                <!-- ITEMS TABLE -->
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 40%;">Medicine / Product Details</th>
                            <th style="width: 15%;">Batch / Exp</th>
                            <th style="width: 10%;" class="text-right">Qty</th>
                            <th style="width: 12%;" class="text-right">Unit Price</th>
                            <th style="width: 8%;" class="text-right">Disc</th>
                            <th style="width: 10%;" class="text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sale->items as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <strong>{{ $item->medicine->name ?? 'Medicine' }}</strong>
                                    <div style="font-size: 11px; color: #64748b;">
                                        {{ $item->medicine->generic->name ?? '' }} | SKU: {{ $item->medicine->sku ?? '' }}
                                    </div>
                                </td>
                                <td style="font-size: 11px;">
                                    <strong>{{ $item->batch->batch_number ?? '-' }}</strong><br>
                                    <span style="color: #64748b;">{{ $item->batch ? $item->batch->expiry_date->format('M Y') : '' }}</span>
                                </td>
                                <td class="text-right">
                                    {{ (float) $item->quantity }} {{ $item->unit->name ?? '' }}
                                </td>
                                <td class="text-right">৳{{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-right" style="color: #16a34a;">
                                    {{ $item->discount_amount > 0 ? '-৳' . number_format($item->discount_amount, 2) : '—' }}
                                </td>
                                <td class="text-right" style="font-weight: 700;">
                                    ৳{{ number_format($item->subtotal, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- TOTALS SECTION -->
                <div class="financials-summary">
                    <div class="summary-table">
                        <div>
                            <span>Subtotal:</span>
                            <span>৳{{ number_format($sale->subtotal, 2) }}</span>
                        </div>
                        @if($sale->discount_amount > 0)
                            <div style="color: #16a34a;">
                                <span>Discount:</span>
                                <span>-৳{{ number_format($sale->discount_amount, 2) }}</span>
                            </div>
                        @endif
                        @if($sale->tax_amount > 0)
                            <div>
                                <span>Tax / VAT:</span>
                                <span>+৳{{ number_format($sale->tax_amount, 2) }}</span>
                            </div>
                        @endif
                        <div class="total-row">
                            <span>Grand Total:</span>
                            <span>৳{{ number_format($sale->grand_total, 2) }}</span>
                        </div>
                        <div style="color: #16a34a; font-weight: 600;">
                            <span>Paid Amount:</span>
                            <span>৳{{ number_format($sale->paid_amount, 2) }}</span>
                        </div>
                        @if($sale->change_amount > 0)
                            <div>
                                <span>Change Returned:</span>
                                <span>৳{{ number_format($sale->change_amount, 2) }}</span>
                            </div>
                        @endif
                        @if($sale->due_amount > 0)
                            <div style="color: #dc2626; font-weight: 700;">
                                <span>Balance Due:</span>
                                <span>৳{{ number_format($sale->due_amount, 2) }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- PAYMENT TENDERS -->
                @if($sale->payments->count() > 0)
                    <div style="margin-bottom: 24px;">
                        <h4 style="font-size: 12px; text-transform: uppercase; color: #64748b; margin-bottom: 6px;">Payment Settlements</h4>
                        <table class="payments-table">
                            <thead>
                                <tr style="background: #f8fafc;">
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sale->payments as $p)
                                    <tr>
                                        <td>{{ $p->payment_date ? $p->payment_date->format('d/m/Y h:i A') : '' }}</td>
                                        <td><strong>{{ $p->paymentMethod->name ?? 'Cash' }}</strong></td>
                                        <td>{{ $p->transaction_reference ?: '—' }}</td>
                                        <td class="text-right" style="font-weight: 600; color: #16a34a;">৳{{ number_format($p->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- FOOTER & QR VERIFICATION -->
            <div class="footer-terms" style="display: flex; justify-content: space-between; align-items: flex-end; gap: 20px;">
                <div style="flex: 1;">
                    <p><strong>{{ $invoiceSetting->footer_text ?? ($pharmacy->invoice_footer ?? 'Thank you for choosing our pharmacy!') }}</strong></p>
                    <p style="margin-top: 4px;">{{ $invoiceSetting->terms_conditions ?? 'Prescription medicines must be taken strictly as advised by registered physicians. Keep medicines away from children.' }}</p>
                    <p style="margin-top: 6px; font-size: 11px;">Computer Generated Invoice &bull; Smart Pharmacy Management System</p>
                </div>
                @if(($invoiceSetting->show_qr_verification ?? true) && !empty($sale->verification_url))
                    <div style="text-align: center; border: 1px solid #e2e8f0; padding: 6px; border-radius: 8px; background: #fff;">
                        {!! \App\Services\SecurityService::generateQrSvg($sale->verification_url, 85) !!}
                        <div style="font-size: 8px; font-weight: 600; color: #475569; margin-top: 2px;">SCAN TO VERIFY</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
