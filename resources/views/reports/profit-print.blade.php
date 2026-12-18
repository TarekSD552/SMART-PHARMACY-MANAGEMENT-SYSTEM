<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profit Report — {{ Setting::get('pharmacy_name', 'Smart Pharmacy') }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #ffffff; color: #111827; margin: 0; padding: 24px; font-size: 12px; }
        .header { border-bottom: 2px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; }
        .pharmacy-title { font-size: 18px; font-weight: bold; }
        .report-title { font-size: 15px; font-weight: 600; color: #374151; margin-top: 4px; }
        .meta-text { font-size: 11px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #f3f4f6; color: #374151; font-weight: 600; text-align: left; padding: 8px 10px; border: 1px solid #e5e7eb; font-size: 11px; }
        td { padding: 8px 10px; border: 1px solid #e5e7eb; font-size: 11px; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .highlight { background: #f0fdf4; }
        @media print {
            @page { margin: 15mm; size: portrait; }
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
            <div class="report-title">Gross &amp; Net Profit Statement</div>
            <div class="meta-text">{{ Setting::get('pharmacy_address', 'Main Pharmacy Dispensary') }}</div>
        </div>
        <div style="text-align: right;">
            <div class="meta-text"><strong>Date Period:</strong> {{ $report['date_range']['label'] }}</div>
            <div class="meta-text"><strong>Generated:</strong> {{ now()->format('Y-m-d H:i:s') }}</div>
            <div class="meta-text"><strong>Confidentiality:</strong> Strictly Restricted / Internal Financial Use</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Account / Line Item</th>
                <th>Classification</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Gross Dispensary Sales</td>
                <td>Revenue</td>
                <td class="text-right">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_sales'], 2) }}</td>
            </tr>
            <tr>
                <td>Less: Sales Returns</td>
                <td>Contra Revenue</td>
                <td class="text-right" style="color: #dc2626;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['returns'], 2) }}</td>
            </tr>
            <tr class="font-bold">
                <td>Net Sales Revenue</td>
                <td>Net Revenue</td>
                <td class="text-right">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_sales'], 2) }}</td>
            </tr>
            <tr>
                <td>Less: Cost of Goods Sold (COGS)</td>
                <td>Direct Batch Cost</td>
                <td class="text-right" style="color: #dc2626;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['cogs'], 2) }}</td>
            </tr>
            <tr class="font-bold highlight">
                <td>Gross Profit</td>
                <td>Operating Margin ({{ $report['summary']['gross_margin_percent'] }}%)</td>
                <td class="text-right" style="color: #16a34a;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['gross_profit'], 2) }}</td>
            </tr>
            <tr>
                <td>Plus: Other Operating Income</td>
                <td>Miscellaneous</td>
                <td class="text-right">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['other_income'], 2) }}</td>
            </tr>
            <tr>
                <td>Less: Operating Expenses</td>
                <td>Operating Overheads</td>
                <td class="text-right" style="color: #dc2626;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['expenses'], 2) }}</td>
            </tr>
            <tr class="font-bold highlight" style="border-top: 2px solid #000; font-size: 13px;">
                <td>NET PROFIT / LOSS</td>
                <td>Bottom Line Margin ({{ $report['summary']['net_margin_percent'] }}%)</td>
                <td class="text-right" style="color: #16a34a;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['summary']['net_profit'], 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
