<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>P&amp;L Statement — {{ Setting::get('pharmacy_name', 'Smart Pharmacy') }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #ffffff; color: #111827; margin: 0; padding: 32px; font-size: 13px; }
        .header { text-align: center; border-bottom: 2px solid #e5e7eb; padding-bottom: 16px; margin-bottom: 24px; }
        .pharmacy-title { font-size: 20px; font-weight: bold; }
        .report-title { font-size: 16px; font-weight: 600; color: #374151; margin-top: 6px; }
        .meta-text { font-size: 12px; color: #6b7280; margin-top: 4px; }
        .section-header { font-weight: bold; font-size: 13px; text-transform: uppercase; color: #4b5563; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; margin-top: 20px; margin-bottom: 8px; }
        .row { display: flex; justify-content: space-between; padding: 4px 0; }
        .row.indent { padding-left: 16px; }
        .row.subtotal { border-top: 1px solid #e5e7eb; font-weight: bold; margin-top: 4px; padding-top: 6px; }
        .row.highlight { background: #f0fdf4; padding: 8px 12px; border-radius: 4px; font-weight: bold; font-size: 14px; }
        .total-box { margin-top: 28px; border: 2px solid #16a34a; background: #f0fdf4; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; border-radius: 6px; }
        .total-box.loss { border-color: #dc2626; background: #fef2f2; }
        .total-label { font-size: 15px; font-weight: bold; }
        .total-val { font-size: 18px; font-weight: bold; font-family: monospace; }
        @media print {
            @page { margin: 15mm; size: portrait; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 6px 16px; background: #0284c7; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 600;">
            Print / Save as PDF
        </button>
        <button onclick="window.close()" style="padding: 6px 16px; background: #6b7280; color: #fff; border: none; border-radius: 4px; cursor: pointer; margin-left: 8px;">
            Close
        </button>
    </div>

    <div class="header">
        <div class="pharmacy-title">{{ Setting::get('pharmacy_name', 'Smart Pharmacy Management System') }}</div>
        <div class="report-title">Statement of Profit and Loss (P&amp;L)</div>
        <div class="meta-text">For the period: <strong>{{ $report['date_range']['label'] }}</strong></div>
        <div class="meta-text">Generated: {{ now()->format('Y-m-d H:i:s') }}</div>
    </div>

    <!-- Revenue -->
    <div class="section-header">1. Revenue</div>
    <div class="row">
        <span>Gross Dispensary Sales</span>
        <span style="font-family: monospace;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['revenue']['gross_sales'], 2) }}</span>
    </div>
    <div class="row indent" style="color: #dc2626;">
        <span>Less: Sales Returns &amp; Patient Refunds</span>
        <span style="font-family: monospace;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['revenue']['sales_returns'], 2) }}</span>
    </div>
    <div class="row subtotal">
        <span>Net Sales Revenue</span>
        <span style="font-family: monospace;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['revenue']['net_sales'], 2) }}</span>
    </div>

    <!-- COGS -->
    <div class="section-header">2. Cost of Goods Sold</div>
    <div class="row indent" style="color: #dc2626;">
        <span>Historical Product Cost (Direct Batch FEFO)</span>
        <span style="font-family: monospace;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['cogs']['total_cogs'], 2) }}</span>
    </div>
    <div class="row highlight" style="margin-top: 8px;">
        <span style="color: #16a34a;">GROSS PROFIT</span>
        <span style="color: #16a34a; font-family: monospace;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['gross_profit'], 2) }}</span>
    </div>

    <!-- Operating Expenses -->
    <div class="section-header">3. Operating Expenses</div>
    @foreach($report['expenses']['by_category'] as $cat => $amt)
        <div class="row indent">
            <span>{{ $cat }}</span>
            <span style="font-family: monospace;">{{ Setting::get('currency_symbol', '$') }}{{ number_format($amt, 2) }}</span>
        </div>
    @endforeach
    <div class="row subtotal" style="color: #dc2626;">
        <span>Total Operating Expenses</span>
        <span style="font-family: monospace;">-{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['expenses']['total_expenses'], 2) }}</span>
    </div>

    <!-- Other Income -->
    <div class="section-header">4. Other Operating Income</div>
    <div class="row indent" style="color: #16a34a;">
        <span>Miscellaneous Income &amp; Rebates</span>
        <span style="font-family: monospace;">+{{ Setting::get('currency_symbol', '$') }}{{ number_format($report['other_income']['total_income'], 2) }}</span>
    </div>

    <!-- Bottom Line -->
    <div class="total-box {{ $report['net_profit'] < 0 ? 'loss' : '' }}">
        <div class="total-label" style="{{ $report['net_profit'] >= 0 ? 'color: #16a34a;' : 'color: #dc2626;' }}">
            NET PROFIT / (LOSS) FOR THE PERIOD
        </div>
        <div class="total-val" style="{{ $report['net_profit'] >= 0 ? 'color: #16a34a;' : 'color: #dc2626;' }}">
            {{ Setting::get('currency_symbol', '$') }}{{ number_format($report['net_profit'], 2) }}
        </div>
    </div>
</body>
</html>
