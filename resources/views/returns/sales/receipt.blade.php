<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Credit Note - {{ $salesReturn->return_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Courier New', Courier, monospace;
        }
        body {
            background-color: #f8f9fa;
            color: #000;
            display: flex;
            justify-content: center;
            padding: 20px;
        }
        .receipt-container {
            width: 80mm;
            background: #fff;
            padding: 12px;
            border: 1px dashed #ccc;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .pharmacy-name {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .pharmacy-sub {
            font-size: 11px;
            margin-top: 2px;
        }
        .receipt-title {
            font-size: 13px;
            font-weight: bold;
            margin-top: 6px;
            text-decoration: underline;
        }
        .meta-section {
            font-size: 11px;
            border-bottom: 1px dashed #000;
            padding-bottom: 6px;
            margin-bottom: 6px;
            line-height: 1.4;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 6px;
        }
        .items-table th {
            text-align: left;
            border-bottom: 1px solid #000;
            padding: 3px 0;
            font-size: 10px;
        }
        .items-table td {
            padding: 3px 0;
            vertical-align: top;
        }
        .totals-section {
            border-top: 1px dashed #000;
            padding-top: 6px;
            font-size: 11px;
            line-height: 1.4;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        .total-row.grand {
            font-size: 13px;
            font-weight: bold;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 4px 0;
            margin-top: 4px;
        }
        .footer {
            text-align: center;
            font-size: 10px;
            border-top: 1px dashed #000;
            margin-top: 10px;
            padding-top: 8px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .receipt-container {
                width: 100%;
                border: none;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <!-- Actions (Hidden in Print) -->
        <div class="no-print" style="margin-bottom: 15px; text-align: center;">
            <button onclick="window.print()" style="padding: 6px 12px; background: #dc3545; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
                Print Credit Note
            </button>
            <button onclick="window.close()" style="padding: 6px 12px; background: #6c757d; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                Close
            </button>
        </div>

        <!-- Header -->
        <div class="header">
            <div class="pharmacy-name">Smart Pharmacy</div>
            <div class="pharmacy-sub">Certified Dispensary &amp; Healthcare</div>
            <div class="pharmacy-sub">Tel: +880 1700-000000</div>
            <div class="receipt-title">SALES RETURN CREDIT NOTE</div>
        </div>

        <!-- Meta Section -->
        <div class="meta-section">
            <div class="meta-row">
                <span>Credit Note #:</span>
                <strong>{{ $salesReturn->return_number }}</strong>
            </div>
            <div class="meta-row">
                <span>Orig. Invoice:</span>
                <span>{{ $salesReturn->sale->invoice_number }}</span>
            </div>
            <div class="meta-row">
                <span>Date &amp; Time:</span>
                <span>{{ $salesReturn->return_date->format('d/m/Y h:i A') }}</span>
            </div>
            <div class="meta-row">
                <span>Customer:</span>
                <span>{{ $salesReturn->customer->name ?? 'Walk-in Customer' }}</span>
            </div>
            <div class="meta-row">
                <span>Processed By:</span>
                <span>{{ $salesReturn->creator->name ?? 'Staff' }}</span>
            </div>
            <div class="meta-row">
                <span>Reason:</span>
                <span>{{ $salesReturn->reason }}</span>
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Item / Batch</th>
                    <th style="width: 20%; text-align: center;">Qty</th>
                    <th style="width: 30%; text-align: right;">Refund</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salesReturn->items as $item)
                <tr>
                    <td>
                        {{ $item->medicine->name }}<br>
                        <small style="font-size: 9px; color: #555;">B:{{ $item->batch->batch_number ?? 'N/A' }} | {{ ucfirst($item->disposition) }}</small>
                    </td>
                    <td style="text-align: center;">
                        {{ number_format($item->return_quantity, 1) }}
                    </td>
                    <td style="text-align: right;">
                        ৳{{ number_format($item->subtotal, 2) }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals Section -->
        <div class="totals-section">
            <div class="total-row">
                <span>Items Subtotal:</span>
                <span>৳{{ number_format($salesReturn->subtotal, 2) }}</span>
            </div>
            @if($salesReturn->tax_refund > 0)
            <div class="total-row">
                <span>Tax Refund:</span>
                <span>+৳{{ number_format($salesReturn->tax_refund, 2) }}</span>
            </div>
            @endif
            <div class="total-row grand">
                <span>TOTAL RETURN VALUE:</span>
                <span>৳{{ number_format($salesReturn->total_refund_amount, 2) }}</span>
            </div>

            @if($salesReturn->due_adjusted > 0)
            <div class="total-row" style="margin-top: 4px; color: #0d6efd;">
                <span>Due Balance Adjusted:</span>
                <span>-৳{{ number_format($salesReturn->due_adjusted, 2) }}</span>
            </div>
            @endif

            @if($salesReturn->refunded_amount > 0)
            <div class="total-row" style="font-weight: bold; color: #dc3545;">
                <span>CASH / REFUND PAID:</span>
                <span>৳{{ number_format($salesReturn->refunded_amount, 2) }}</span>
            </div>
            @foreach($salesReturn->refunds as $ref)
            <div class="total-row" style="font-size: 10px; color: #555;">
                <span>Via {{ $ref->paymentMethod->name ?? 'Cash' }}:</span>
                <span>৳{{ number_format($ref->amount, 2) }}</span>
            </div>
            @endforeach
            @endif
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Retain this credit note for your records.</p>
            <p style="margin-top: 4px;">Thank you for your visit!</p>
        </div>
    </div>

    <script>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 350);
        });
    </script>
</body>
</html>
