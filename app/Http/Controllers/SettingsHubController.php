<?php

namespace App\Http\Controllers;

use App\Models\InvoiceSetting;
use App\Models\Setting;
use App\Services\AuditService;
use App\Services\SystemHealthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingsHubController extends Controller
{
    /**
     * Display centralized System Settings Hub.
     */
    public function index(Request $request)
    {
        $currentSection = $request->input('section', 'general');

        // Fetch all existing settings mapped by key
        $allSettings = Setting::all()->pluck('value', 'key')->toArray();

        $invoiceSetting = InvoiceSetting::first() ?? new InvoiceSetting();
        $diagnostics = SystemHealthService::getDiagnostics();

        return view('settings.index', compact('currentSection', 'allSettings', 'invoiceSetting', 'diagnostics'));
    }

    /**
     * Update settings for a specific section with server-side validation and audit logging.
     */
    public function updateSection(Request $request, string $section)
    {
        $validSections = [
            'general', 'pharmacy', 'localization', 'pos', 'sales',
            'purchase', 'inventory', 'accounts', 'invoice', 'notifications',
            'loyalty', 'backup', 'security', 'numbering',
        ];

        if (!in_array($section, $validSections, true)) {
            abort(404, "Unknown settings section: {$section}");
        }

        // Auto-normalize short aliases to canonical section keys with smart fallbacks
        if ($section === 'inventory') {
            $request->merge([
                'inventory_near_expiry_days' => $request->input('inventory_near_expiry_days') ?? $request->input('near_expiry_days') ?? (int) Setting::get('inventory_near_expiry_days', 60),
                'inventory_low_stock_threshold' => $request->input('inventory_low_stock_threshold') ?? $request->input('low_stock_threshold') ?? (int) Setting::get('inventory_low_stock_threshold', 10),
                'inventory_stock_adjustment_approval_threshold' => $request->input('inventory_stock_adjustment_approval_threshold') ?? $request->input('stock_adjustment_approval_threshold') ?? (float) Setting::get('inventory_stock_adjustment_approval_threshold', 500),
            ]);
        }

        if ($section === 'numbering') {
            $prefixDefaults = ['invoice' => 'INV', 'purchase' => 'PO', 'return' => 'RET', 'expense' => 'EXP', 'staff' => 'STF', 'customer' => 'CUST', 'supplier' => 'SUP'];
            foreach ($prefixDefaults as $pfx => $def) {
                $val = $request->input('numbering_' . $pfx . '_prefix') ?? $request->input($pfx . '_prefix') ?? (string) Setting::get('numbering_' . $pfx . '_prefix', $def);
                $request->merge(['numbering_' . $pfx . '_prefix' => $val]);
            }
        }

        $rules = $this->getValidationRulesForSection($section);
        $validated = $request->validate($rules);

        $oldValues = [];
        $newValues = [];

        foreach ($validated as $key => $val) {
            $oldValues[$key] = Setting::get($key);
            $type = is_bool($val) ? 'boolean' : (is_numeric($val) ? 'integer' : 'string');

            // Format boolean inputs
            if (is_bool($val)) {
                $valStr = $val ? '1' : '0';
            } else {
                $valStr = (string) $val;
            }

            Setting::set($key, $valStr, $type, ucfirst($section));
            $newValues[$key] = $valStr;

            // Dual-store aliases for backwards compatibility
            if (str_starts_with($key, 'numbering_')) {
                $shortKey = substr($key, 10);
                Setting::set($shortKey, $valStr, $type, ucfirst($section));
            }
            if (str_starts_with($key, 'inventory_')) {
                $shortKey = substr($key, 10);
                Setting::set($shortKey, $valStr, $type, ucfirst($section));
            }
        }

        AuditService::log('update', 'system_settings', null, $oldValues, [
            'section' => $section,
            'changes' => $newValues,
        ]);

        return redirect()->route('settings', ['section' => $section])
            ->with('success', ucfirst($section) . ' settings saved successfully.');
    }

    /**
     * Execute safe maintenance cache flush.
     */
    public function clearCache(Request $request)
    {
        $rawType = $request->input('type') ?? $request->input('cache_type') ?? 'cache';
        if ($rawType === 'application') {
            $rawType = 'cache';
        }
        if ($rawType === 'views') {
            $rawType = 'view';
        }

        $result = SystemHealthService::flushCache($rawType);

        if ($result['success']) {
            return redirect()->route('settings', ['section' => 'health'])
                ->with('success', $result['message']);
        }

        return redirect()->route('settings', ['section' => 'health'])
            ->with('error', $result['message']);
    }

    /**
     * Alias for maintenance flush.
     */
    public function maintenanceFlush(Request $request)
    {
        return $this->clearCache($request);
    }

    /**
     * Define strict validation rules per settings section.
     */
    protected function getValidationRulesForSection(string $section): array
    {
        return match ($section) {
            'general' => [
                'app_name' => ['required', 'string', 'max:100'],
                'pharmacy_name' => ['required', 'string', 'max:150'],
                'tagline' => ['nullable', 'string', 'max:255'],
                'business_email' => ['nullable', 'email', 'max:100'],
                'business_phone' => ['nullable', 'string', 'max:50'],
                'business_address' => ['nullable', 'string', 'max:255'],
            ],
            'pharmacy' => [
                'pharmacy_license_no' => ['nullable', 'string', 'max:100'],
                'pharmacy_vat_no' => ['nullable', 'string', 'max:100'],
                'pharmacy_contact_person' => ['nullable', 'string', 'max:100'],
            ],
            'localization' => [
                'currency_code' => ['required', 'string', 'max:10'],
                'currency_symbol' => ['required', 'string', 'max:10'],
                'currency_position' => ['required', 'in:before,after'],
                'decimal_precision' => ['required', 'integer', 'min:0', 'max:4'],
                'date_format' => ['required', 'string', 'max:30'],
                'time_format' => ['required', 'string', 'max:30'],
                'timezone' => ['required', 'string', 'timezone'],
            ],
            'pos' => [
                'pos_allow_due_sales' => ['nullable', 'boolean'],
                'pos_allow_discount' => ['nullable', 'boolean'],
                'pos_max_cashier_discount' => ['required', 'numeric', 'min:0', 'max:100'],
                'pos_auto_print_receipt' => ['nullable', 'boolean'],
                'pos_fefo_enforced' => ['nullable', 'boolean'],
                'pos_block_expired_sales' => ['nullable', 'boolean'],
            ],
            'sales' => [
                'sales_invoice_prefix' => ['required', 'string', 'max:20'],
                'sales_return_window_days' => ['required', 'integer', 'min:1', 'max:365'],
                'sales_return_approval_threshold' => ['required', 'numeric', 'min:0'],
                'sales_default_tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            ],
            'purchase' => [
                'purchase_prefix' => ['required', 'string', 'max:20'],
                'purchase_approval_threshold' => ['required', 'numeric', 'min:0'],
                'purchase_default_payment_terms' => ['nullable', 'string', 'max:100'],
            ],
            'inventory' => [
                'inventory_low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
                'inventory_near_expiry_days' => ['required', 'integer', 'min:1', 'max:730'],
                'inventory_fefo_enabled' => ['nullable', 'boolean'],
                'inventory_stock_adjustment_approval_threshold' => ['required', 'numeric', 'min:0'],
            ],
            'accounts' => [
                'financial_negative_balance_allowed' => ['nullable', 'boolean'],
                'financial_expense_approval_threshold' => ['required', 'numeric', 'min:0'],
                'financial_transfer_approval_threshold' => ['required', 'numeric', 'min:0'],
            ],
            'numbering' => [
                'numbering_invoice_prefix' => ['required', 'string', 'max:20'],
                'numbering_purchase_prefix' => ['required', 'string', 'max:20'],
                'numbering_return_prefix' => ['required', 'string', 'max:20'],
                'numbering_expense_prefix' => ['required', 'string', 'max:20'],
                'numbering_staff_prefix' => ['required', 'string', 'max:20'],
                'numbering_customer_prefix' => ['required', 'string', 'max:20'],
                'numbering_supplier_prefix' => ['required', 'string', 'max:20'],
            ],
            default => [],
        };
    }
}
