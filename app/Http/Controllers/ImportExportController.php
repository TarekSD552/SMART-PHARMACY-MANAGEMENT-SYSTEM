<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ImportExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportExportController extends Controller
{
    /**
     * Display centralized Import / Export dashboard.
     */
    public function index()
    {
        $counts = [
            'medicines' => Medicine::count(),
            'batches' => MedicineBatch::where('available_quantity', '>', 0)->count(),
            'customers' => Customer::count(),
            'suppliers' => Supplier::count(),
            'sales' => Sale::count(),
            'purchases' => Purchase::count(),
        ];
        $metrics = $counts;

        return view('import-export.index', compact('counts', 'metrics'));
    }

    /**
     * Upload and preview CSV file with column mapping suggestions.
     */
    public function preview(Request $request)
    {
        $file = $request->file('file') ?? $request->file('import_file');
        if (!$file) {
            return redirect()->back()->withErrors(['file' => 'Please upload a CSV or TXT file to preview.']);
        }

        $type = $request->input('type') ?? $request->input('target_type') ?? 'medicines';
        $duplicateStrategy = $request->input('duplicate_strategy', 'skip');

        // Store file temporarily in private storage
        $tempDir = storage_path('app/temp-imports');
        if (!File::isDirectory($tempDir)) {
            File::makeDirectory($tempDir, 0755, true, true);
        }

        $tempFileName = 'import_' . (auth()->id() ?? 'sys') . '_' . time() . '.csv';
        $tempPath = "{$tempDir}/{$tempFileName}";
        $file->move($tempDir, $tempFileName);

        $uploadedFileObj = new \Illuminate\Http\UploadedFile($tempPath, $tempFileName);
        $targetServiceType = ($type === 'opening_stock') ? 'stock' : $type;
        $previewData = ImportExportService::parseCsvPreview($uploadedFileObj, $targetServiceType);
        $previewData['temp_file_name'] = $tempFileName;
        $previewData['filepath'] = $tempPath;
        $previewData['type'] = $type;
        $previewData['duplicateStrategy'] = $duplicateStrategy;

        // View expects these variables
        return view('import-export.preview', array_merge([
            'filepath' => $tempPath,
            'type' => $type,
            'duplicateStrategy' => $duplicateStrategy,
            'previewData' => $previewData,
            'headers' => $previewData['headers'] ?? [],
            'systemFields' => $previewData['system_fields'] ?? [],
            'currentMapping' => $previewData['suggested_mapping'] ?? [],
        ], $previewData));
    }

    /**
     * Alias for upload route.
     */
    public function upload(Request $request)
    {
        return $this->preview($request);
    }

    /**
     * Execute the validated import with selected column mappings and duplicate strategy.
     */
    public function execute(Request $request)
    {
        $rawPath = $request->input('filepath') ?? $request->input('temp_file_name');
        if (!$rawPath) {
            return redirect()->route('import-export')
                ->with('error', 'Import file path was not provided.');
        }

        $tempPath = file_exists($rawPath) ? $rawPath : storage_path('app/temp-imports/' . basename($rawPath));
        if (!file_exists($tempPath)) {
            return redirect()->route('import-export')
                ->with('error', 'The import file session has expired. Please upload your file again.');
        }

        $type = $request->input('type') ?? $request->input('target_type') ?? 'medicines';
        $targetServiceType = ($type === 'opening_stock') ? 'stock' : $type;
        $mapping = $request->input('mapping') ?? $request->input('column_mapping') ?? [];
        $duplicateStrategy = $request->input('duplicate_strategy', 'skip');

        try {
            $summary = ImportExportService::executeImport(
                filePath: $tempPath,
                targetType: $targetServiceType,
                columnMapping: $mapping,
                duplicateStrategy: $duplicateStrategy
            );

            // Clean up temporary file
            @unlink($tempPath);

            return view('import-export.result', [
                'type' => $type,
                'target_type' => $type,
                'result' => $summary,
                'summary' => $summary,
            ]);
        } catch (\Throwable $e) {
            @unlink($tempPath);
            return redirect()->route('import-export')
                ->with('error', 'Import Failed: ' . $e->getMessage());
        }
    }

    /**
     * Alias for process route.
     */
    public function process(Request $request)
    {
        return $this->execute($request);
    }

    /**
     * Download sample CSV templates.
     */
    public function sampleTemplate(string $type)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"sample_{$type}_import.csv\"",
        ];

        return new StreamedResponse(function () use ($type) {
            $handle = fopen('php://output', 'w');

            if ($type === 'medicines') {
                fputcsv($handle, ['Medicine Name', 'Generic Name', 'Category', 'SKU', 'Barcode', 'Strength', 'Purchase Price', 'Selling Price', 'Reorder Level']);
                fputcsv($handle, ['Napa Extra 500mg', 'Paracetamol + Caffeine', 'Tablet', 'MED-NPA-01', '200100000001', '500mg/65mg', '2.50', '3.00', '50']);
                fputcsv($handle, ['Ciprocin 500mg', 'Ciprofloxacin', 'Capsule', 'MED-CPR-01', '200100000002', '500mg', '12.00', '15.00', '20']);
            } elseif ($type === 'stock') {
                fputcsv($handle, ['Medicine SKU or Barcode', 'Batch Number', 'Quantity', 'Purchase Cost', 'Selling Price', 'Expiry Date']);
                fputcsv($handle, ['MED-NPA-01', 'BATCH-2026-A', '100', '2.50', '3.00', '2027-12-31']);
            } elseif ($type === 'customers') {
                fputcsv($handle, ['Name', 'Phone', 'Email', 'Address']);
                fputcsv($handle, ['John Doe', '+15551234567', 'john@example.com', '123 Medical Center Way']);
            } elseif ($type === 'suppliers') {
                fputcsv($handle, ['Company Name', 'Contact Person', 'Phone', 'Email']);
                fputcsv($handle, ['Square Pharmaceuticals', 'Ahmed Khan', '+15559876543', 'orders@square.test']);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Stream filtered CSV export for authorized system datasets.
     */
    public function export(Request $request, string $dataset)
    {
        $validDatasets = [
            'medicines', 'inventory', 'batches', 'low-stock', 'near-expiry',
            'suppliers', 'customers', 'purchases', 'sales', 'returns',
            'expenses', 'staff', 'audit',
        ];

        if (!in_array($dataset, $validDatasets, true)) {
            abort(404, 'Invalid export dataset requested.');
        }

        AuditService::log('export', 'import_export', null, null, [
            'dataset' => $dataset,
            'filters' => $request->all(),
        ]);

        $filename = "export_{$dataset}_" . date('Y-m-d_His') . ".csv";

        return new StreamedResponse(function () use ($dataset, $request) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            if ($dataset === 'medicines') {
                fputcsv($handle, ['ID', 'Name', 'SKU', 'Barcode', 'Category', 'Purchase Price', 'Selling Price', 'Status', 'Created At']);
                Medicine::with('category')->chunk(200, function ($records) use ($handle) {
                    foreach ($records as $m) {
                        fputcsv($handle, [
                            $m->id, $m->name, $m->sku, $m->barcode, $m->category?->name ?? 'N/A',
                            $m->purchase_price, $m->selling_price, $m->status, $m->created_at->format('Y-m-d H:i'),
                        ]);
                    }
                });
            } elseif ($dataset === 'inventory' || $dataset === 'batches') {
                fputcsv($handle, ['ID', 'Medicine', 'Batch No', 'Quantity', 'Purchase Cost', 'Selling Price', 'Expiry Date', 'Status']);
                MedicineBatch::with('medicine')->chunk(200, function ($batches) use ($handle) {
                    foreach ($batches as $b) {
                        fputcsv($handle, [
                            $b->id, $b->medicine?->name ?? 'N/A', $b->batch_number, $b->quantity,
                            $b->purchase_price, $b->selling_price, $b->expiry_date->format('Y-m-d'), $b->status,
                        ]);
                    }
                });
            } elseif ($dataset === 'customers') {
                fputcsv($handle, ['ID', 'Code', 'Name', 'Phone', 'Email', 'Loyalty Points', 'Address']);
                Customer::chunk(200, function ($customers) use ($handle) {
                    foreach ($customers as $c) {
                        fputcsv($handle, [$c->id, $c->customer_code, $c->name, $c->phone, $c->email, $c->loyalty_points, $c->address]);
                    }
                });
            } elseif ($dataset === 'suppliers') {
                fputcsv($handle, ['ID', 'Code', 'Company Name', 'Contact Person', 'Phone', 'Email', 'Status']);
                Supplier::chunk(200, function ($suppliers) use ($handle) {
                    foreach ($suppliers as $s) {
                        fputcsv($handle, [$s->id, $s->supplier_code, $s->company_name, $s->contact_person, $s->phone, $s->email, $s->is_active ? 'Active' : 'Inactive']);
                    }
                });
            } elseif ($dataset === 'sales') {
                fputcsv($handle, ['Invoice No', 'Date', 'Customer', 'Subtotal', 'Discount', 'Tax', 'Grand Total', 'Paid', 'Due', 'Status']);
                Sale::with('customer')->latest('id')->chunk(200, function ($sales) use ($handle) {
                    foreach ($sales as $s) {
                        fputcsv($handle, [
                            $s->invoice_number, $s->sale_date->format('Y-m-d H:i'), $s->customer?->name ?? 'Walking Customer',
                            $s->subtotal, $s->discount_amount, $s->tax_amount, $s->grand_total, $s->paid_amount, $s->due_amount,
                            $s->status->value ?? $s->status,
                        ]);
                    }
                });
            } elseif ($dataset === 'audit') {
                fputcsv($handle, ['ID', 'Date', 'User', 'Action', 'Module', 'IP Address']);
                AuditLog::with('user')->latest('id')->chunk(200, function ($logs) use ($handle) {
                    foreach ($logs as $l) {
                        fputcsv($handle, [
                            $l->id, $l->created_at->format('Y-m-d H:i:s'), $l->user?->name ?? 'System',
                            $l->action, $l->module, $l->ip_address,
                        ]);
                    }
                });
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
