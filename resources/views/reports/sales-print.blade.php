<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sales Report — {{ Setting::get('pharmacy_name', 'Smart Pharmacy') }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #ffffff; color: #111827; margin: 0; padding: 24px; font-size: 12px; }
        .header { border-bottom: 2px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; }
        .pharmacy-title { font-size: 18px; font-weight: bold; }
        .report-title { font-size: 15px; font-weight: 600; color: #374151; margin-top: 4px; }
        .meta-text { font-size: 11px; color: #6b7280; }
        .summary-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; margin-bottom: 20px; }
        .summary-box { border: 1px solid #e5e7eb; padding: 10px; border-radius: 4px; text-align: center; }
        .summary-label { font-size: 10px; color: #6b7280; text-transform: uppercase; margin-bottom: 4px; }
        .summary-val { font-size: 13px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #f3f4f6; color: #374151; font-weight: 600; text-align: left; padding: 6px 8px; border: 1px solid #e5e7eb; font-size: 11px; }
        td { padding: 6px 8px; border: 1px solid #e5e7eb; font-size: 11px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        @media print {
            @page { margin: 12mm; size: landscape; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px;">
        <button onclick="window.print()" style="padding: 6px 16px; background: #0284c7; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">
            Print / Save as PDF
        </button>
        <button onclick="window.close()" style="padding: 6px 16px; background: #6b7280; color: #fff; border: none; border-radius: 4px; cursor: pointer; margin-left: 8px;">
            Close
        </button>
    </div>

    <div class="header">
        <div>
            <div class="pharmacy-title">{{ Setting::get('pharmacy_name', 'Smart Pharmacy Management System') }}</div>
            <div class="report-title">Sales Transactions Report</div>
            <div class="meta-text">{{ Setting::get('pharmacy_address', 'Main Pharmacy Dispensary') }} | Tel: {{ Setting::get('pharmacy_phone', '+1 800 000 0000') }}</div>
        </div>
        <div style="text-align: right;">
            <div class="meta-text"><strong>Date Period:</strong> {{ $report['date_range']['label'] }}</div>
            <div class="meta-text"><strong>Generated:</strong> {{ now()->format('Y-m-d H:i:s') }}</div>
            <div class="meta-text"><strong>Staff:</strong> {{ auth()->user()->name ?? 'System' }}</div>
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-box">
            <div class="summary-label">Gross Sales</div>
            <div class="summary-val">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_sales'], 2) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-label">Discounts</div>
            <div class="summary-val" style="color: #dc2626;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['discounts'], 2) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-label">Returns</div>
            <div class="summary-val" style="color: #dc2626;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['returns'], 2) }}</div>
        </div>
        <div class="summary-box" style="background: #f0fdf4; border-color: #86efac;">
            <div class="summary-label">Net Sales</div>
            <div class="summary-val" style="color: #16a34a;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_sales'], 2) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-label">Paid</div>
            <div class="summary-val">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['paid'], 2) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-label">Due</div>
            <div class="summary-val" style="color: #d97706;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['due'], 2) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Cashier</th>
                <th class="text-right">Subtotal</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Tax</th>
                <th class="text-right">Total</th>
                <th class="text-right">Paid</th>
                <th class="text-right">Due</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['sales'] as $sale)
                <tr>
                    <td>{{ $sale->invoice_number }}</td>
                    <td>{{ $sale->sale_date?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td>{{ $sale->customer?->name ?? 'Walk-in Patient' }}</td>
                    <td>{{ $sale->cashier?->name ?? 'System' }}</td>
                    <td class="text-right">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->subtotal, 2) }}</td>
                    <td class="text-right">{{ $sale->discount > 0 ? '-' . Setting::get('currency_symbol', '$') . number_format($sale->discount, 2) : '—' }}</td>
                    <td class="text-right">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->tax, 2) }}</td>
                    <td class="text-right" style="font-weight: 600;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->grand_total ?? $sale->total ?? 0, 2) }}</td>
                    <td class="text-right">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->paid_amount ?? $sale->paid ?? 0, 2) }}</td>
                    <td class="text-right">{{ Setting::get('currency_symbol', '$') }}{{ number_format($sale->due_amount ?? $sale->due ?? 0, 2) }}</td>
                    <td class="text-center">{{ ucfirst($sale->status->value ?? (string) $sale->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
