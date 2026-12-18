<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\InvoiceSetting;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BarcodeService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InvoiceManagementController extends Controller
{
    /**
     * Display central Invoice Management listing.
     */
    public function index(Request $request)
    {
        $query = Sale::with(['customer', 'cashier', 'items.medicine', 'payments.paymentMethod']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('cashier_id')) {
            $query->where('cashier_id', $request->cashier_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sale_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sale_date', '<=', $request->date_to);
        }

        $sales = $query->latest('sale_date')->paginate(15)->withQueryString();

        $metrics = [
            'total_invoices' => Sale::count(),
            'total_revenue' => Sale::sum('grand_total'),
            'total_paid' => Sale::sum('paid_amount'),
            'total_due' => Sale::sum('due_amount'),
        ];

        $cashiers = User::orderBy('name')->get();
        $invoiceSetting = InvoiceSetting::first() ?? new InvoiceSetting();

        return view('sales.index', compact('sales', 'metrics', 'cashiers', 'invoiceSetting'));
    }

    /**
     * Display detailed invoice inspection.
     */
    public function show(Sale $sale)
    {
        $sale->load(['customer', 'cashier', 'items.medicine', 'items.batch', 'items.unit', 'payments.paymentMethod', 'returns']);
        $invoiceSetting = InvoiceSetting::first() ?? new InvoiceSetting();
        $verificationUrl = $sale->verification_url;

        return view('sales.show', compact('sale', 'invoiceSetting', 'verificationUrl'));
    }

    /**
     * Print thermal receipt layout (58mm / 80mm).
     */
    public function thermal(Sale $sale)
    {
        $sale->load(['customer', 'cashier', 'items.medicine', 'items.batch', 'items.unit', 'payments.paymentMethod']);
        $invoiceSetting = InvoiceSetting::first() ?? new InvoiceSetting();
        $verificationUrl = $sale->verification_url;

        // Generate SVG QR / Barcode for receipt
        $barcodeSvg = BarcodeService::generateCode128Svg($sale->invoice_number, 35, 2);

        return view('sales.invoice-thermal', compact('sale', 'invoiceSetting', 'verificationUrl', 'barcodeSvg'));
    }

    /**
     * Print A4 full invoice layout.
     */
    public function a4(Sale $sale)
    {
        $sale->load(['customer', 'cashier', 'items.medicine', 'items.batch', 'items.unit', 'payments.paymentMethod']);
        $invoiceSetting = InvoiceSetting::first() ?? new InvoiceSetting();
        $verificationUrl = $sale->verification_url;
        $barcodeSvg = BarcodeService::generateCode128Svg($sale->invoice_number, 40, 2);

        return view('sales.invoice-a4', compact('sale', 'invoiceSetting', 'verificationUrl', 'barcodeSvg'));
    }

    /**
     * Display invoice template customization settings.
     */
    public function settings()
    {
        $setting = InvoiceSetting::first() ?? InvoiceSetting::create([
            'invoice_prefix' => 'INV-',
            'paper_size' => 'thermal_80mm',
            'show_logo' => true,
            'show_tax_number' => true,
            'show_barcode' => true,
            'show_qr_code' => true,
            'header_text' => 'Smart Pharmacy - Comprehensive Healthcare',
            'footer_text' => 'Thank you for choosing us for your pharmaceutical care. Get well soon!',
            'terms_conditions' => 'Prescription medicines cannot be returned once opened or unsealed.',
        ]);

        return view('sales.settings', compact('setting'));
    }

    /**
     * Update invoice template settings.
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'paper_size' => ['required', 'in:thermal_80mm,thermal_58mm,a4,a5'],
            'header_text' => ['nullable', 'string', 'max:500'],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'terms_conditions' => ['nullable', 'string', 'max:1000'],
            'show_logo' => ['nullable', 'boolean'],
            'show_tax_number' => ['nullable', 'boolean'],
            'show_barcode' => ['nullable', 'boolean'],
            'show_qr_code' => ['nullable', 'boolean'],
        ]);

        $setting = InvoiceSetting::first() ?? new InvoiceSetting();
        $oldValues = $setting->toArray();

        $setting->fill([
            'invoice_prefix' => $validated['invoice_prefix'],
            'paper_size' => $validated['paper_size'],
            'header_text' => $validated['header_text'] ?? null,
            'footer_text' => $validated['footer_text'] ?? null,
            'terms_conditions' => $validated['terms_conditions'] ?? null,
            'show_logo' => $request->boolean('show_logo'),
            'show_tax_number' => $request->boolean('show_tax_number'),
            'show_barcode' => $request->boolean('show_barcode'),
            'show_qr_code' => $request->boolean('show_qr_code'),
        ]);
        $setting->save();

        AuditService::log('update', 'invoice_settings', $setting, $oldValues, $setting->toArray());

        return redirect()->back()
            ->with('success', 'Invoice template settings updated successfully.');
    }

    /**
     * Public QR Invoice Verification Route.
     * Displays a safe, read-only summary for patients/authorities without exposing private data.
     */
    public function verify(string $token)
    {
        $sale = Sale::where('verification_token', $token)->first();

        if (!$sale) {
            return response()->view('sales.public-verify-not-found', [], 404);
        }

        $sale->load(['items.medicine', 'payments']);

        $pharmacyName = Setting::get('pharmacy_name', config('app.name', 'Smart Pharmacy'));
        $pharmacyAddress = Setting::get('pharmacy_address', '123 Medical Center Avenue');
        $pharmacyPhone = Setting::get('pharmacy_phone', '+1 (555) 019-2831');

        return view('sales.public-verify', compact('sale', 'pharmacyName', 'pharmacyAddress', 'pharmacyPhone'));
    }
}
