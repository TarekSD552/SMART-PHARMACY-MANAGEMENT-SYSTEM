<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DosageForm;
use App\Models\GenericName;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ImportExportService
{
    /**
     * Parse and preview an uploaded CSV file.
     */
    public static function parseCsvPreview(UploadedFile $file, string $targetType): array
    {
        $path = $file->getRealPath();
        $handle = fopen($path, 'r');
        if (!$handle) {
            throw new RuntimeException('Unable to open uploaded file for reading.');
        }

        $headers = [];
        $firstLine = fgetcsv($handle);
        if ($firstLine) {
            // Remove UTF-8 BOM if present
            $firstLine[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $firstLine[0]);
            $headers = array_map('trim', $firstLine);
        }

        $previewRows = [];
        $totalRows = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $totalRows++;
            if (count($previewRows) < 10) {
                $combined = [];
                foreach ($headers as $index => $colName) {
                    $combined[$colName] = $row[$index] ?? '';
                }
                $previewRows[] = $combined;
            }
        }
        fclose($handle);

        $suggestedMapping = self::guessColumnMapping($headers, $targetType);
        $requiredFields = self::getRequiredFields($targetType);

        return [
            'target_type' => $targetType,
            'total_rows' => $totalRows,
            'headers' => $headers,
            'preview_rows' => $previewRows,
            'suggested_mapping' => $suggestedMapping,
            'required_fields' => $requiredFields,
        ];
    }

    /**
     * Guess column mapping from uploaded header names.
     */
    protected static function guessColumnMapping(array $headers, string $targetType): array
    {
        $mapping = [];
        $targetFields = self::getAvailableFields($targetType);

        foreach ($headers as $header) {
            $normalized = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $header)));

            foreach ($targetFields as $field => $aliases) {
                foreach ($aliases as $alias) {
                    $aliasNorm = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $alias)));
                    if ($normalized === $aliasNorm || str_contains($normalized, $aliasNorm)) {
                        $mapping[$header] = $field;
                        break 2;
                    }
                }
            }
        }

        return $mapping;
    }

    /**
     * Get target fields and their common aliases for column mapping.
     */
    public static function getAvailableFields(string $targetType): array
    {
        if ($targetType === 'medicines') {
            return [
                'name' => ['name', 'medicine_name', 'product_name', 'item_name'],
                'generic_name' => ['generic', 'generic_name', 'formula'],
                'category' => ['category', 'category_name', 'type'],
                'sku' => ['sku', 'item_code', 'product_code', 'code'],
                'barcode' => ['barcode', 'upc', 'ean'],
                'strength' => ['strength', 'dosage_strength', 'power'],
                'purchase_price' => ['purchase_price', 'cost', 'cost_price', 'buying_price'],
                'selling_price' => ['selling_price', 'mrp', 'price', 'retail_price'],
                'reorder_level' => ['reorder_level', 'min_stock', 'alert_quantity'],
            ];
        }

        if ($targetType === 'stock') {
            return [
                'medicine_identifier' => ['medicine', 'sku', 'barcode', 'medicine_name', 'medicine_id'],
                'batch_number' => ['batch', 'batch_number', 'batch_no', 'lot_number'],
                'quantity' => ['quantity', 'qty', 'units', 'stock'],
                'purchase_cost' => ['purchase_cost', 'cost', 'purchase_price', 'buying_price'],
                'selling_price' => ['selling_price', 'mrp', 'retail_price'],
                'expiry_date' => ['expiry', 'expiry_date', 'exp_date', 'valid_until'],
            ];
        }

        if ($targetType === 'customers') {
            return [
                'name' => ['name', 'customer_name', 'client_name', 'full_name'],
                'phone' => ['phone', 'mobile', 'contact', 'telephone'],
                'email' => ['email', 'email_address'],
                'address' => ['address', 'location'],
            ];
        }

        if ($targetType === 'suppliers') {
            return [
                'company_name' => ['company_name', 'supplier_name', 'vendor', 'name'],
                'contact_person' => ['contact_person', 'representative', 'contact'],
                'phone' => ['phone', 'mobile', 'telephone'],
                'email' => ['email', 'email_address'],
            ];
        }

        return [];
    }

    /**
     * Get mandatory required fields for import validation.
     */
    public static function getRequiredFields(string $targetType): array
    {
        return match ($targetType) {
            'medicines' => ['name', 'selling_price'],
            'stock' => ['medicine_identifier', 'batch_number', 'quantity', 'expiry_date'],
            'customers' => ['name', 'phone'],
            'suppliers' => ['company_name', 'phone'],
            default => ['name'],
        };
    }

    /**
     * Execute CSV import with column mapping and duplicate resolution strategy.
     */
    public static function executeImport(
        string $filePath,
        string $targetType,
        array $columnMapping,
        string $duplicateStrategy = 'skip' // skip, update, reject
    ): array {
        if (!file_exists($filePath)) {
            throw new InvalidArgumentException('Import file does not exist.');
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new RuntimeException('Failed to open import file for execution.');
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            throw new RuntimeException('Import file is empty.');
        }
        $headers[0] = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $headers[0]);
        $headers = array_map('trim', $headers);

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];
        $rowNum = 1;

        // Normalize mapping whether passed as [csvHeader => systemField] or [systemField => csvHeader]
        $normalizedMapping = [];
        foreach ($columnMapping as $k => $v) {
            if ($v === '' || $v === null) {
                continue;
            }
            if (in_array($v, $headers, true)) {
                $normalizedMapping[$v] = $k;
            } elseif (in_array($k, $headers, true)) {
                $normalizedMapping[$k] = $v;
            } else {
                $normalizedMapping[$k] = $v;
            }
        }

        $defaultUnit = Unit::first() ?? Unit::create(['name' => 'Piece', 'short_name' => 'pcs']);
        $defaultCategory = MedicineCategory::first() ?? MedicineCategory::create(['name' => 'General', 'slug' => 'general']);

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                $data = [];
                foreach ($headers as $idx => $headerName) {
                    $mappedField = $normalizedMapping[$headerName] ?? null;
                    if ($mappedField) {
                        $data[$mappedField] = trim($row[$idx] ?? '');
                    }
                }

                // Skip completely blank rows
                if (empty(array_filter($row, fn($c) => trim((string)$c) !== ''))) {
                    continue;
                }

                // Check required fields
                $required = self::getRequiredFields($targetType);
                $missingRequired = false;
                foreach ($required as $reqField) {
                    if ($targetType === 'stock' && $reqField === 'medicine_identifier') {
                        if (empty($data['medicine_identifier']) && empty($data['medicine_sku']) && empty($data['sku'])) {
                            $missingRequired = true;
                            break;
                        }
                        continue;
                    }
                    if (empty($data[$reqField])) {
                        $missingRequired = true;
                        break;
                    }
                }

                if ($missingRequired) {
                    $failed++;
                    $errors[] = "Row {$rowNum}: Missing mandatory fields for {$targetType}.";
                    continue;
                }

                try {
                    if ($targetType === 'medicines') {
                        $result = self::importMedicineRow($data, $duplicateStrategy, $defaultUnit, $defaultCategory);
                    } elseif ($targetType === 'stock') {
                        $result = self::importStockRow($data, $duplicateStrategy);
                    } elseif ($targetType === 'customers') {
                        $result = self::importCustomerRow($data, $duplicateStrategy);
                    } elseif ($targetType === 'suppliers') {
                        $result = self::importSupplierRow($data, $duplicateStrategy);
                    } else {
                        throw new InvalidArgumentException("Unsupported import target: {$targetType}");
                    }

                    if ($result === 'imported') {
                        $imported++;
                    } elseif ($result === 'updated') {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } catch (\Throwable $e) {
                    if ($duplicateStrategy === 'reject') {
                        throw $e;
                    }
                    $failed++;
                    $errors[] = "Row {$rowNum}: " . $e->getMessage();
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            throw $e;
        }

        fclose($handle);

        AuditService::log('import', $targetType, null, null, [
            'target_type' => $targetType,
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'strategy' => $duplicateStrategy,
        ]);

        return [
            'total' => $imported + $updated + $skipped + $failed,
            'total_processed' => $imported + $updated + $skipped + $failed,
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'errors' => array_slice($errors, 0, 50),
        ];
    }

    /**
     * Import a single medicine record.
     */
    protected static function importMedicineRow(array $data, string $strategy, Unit $defaultUnit, MedicineCategory $defaultCategory): string
    {
        if (empty($data['name'])) {
            throw new InvalidArgumentException("Medicine name is required.");
        }

        $sellingPrice = (float) ($data['selling_price'] ?? 0);
        if ($sellingPrice <= 0) {
            throw new InvalidArgumentException("Selling price must be greater than zero for '{$data['name']}'.");
        }

        $sku = !empty($data['sku']) ? trim($data['sku']) : 'MED-' . strtoupper(Str::random(6));
        $barcode = !empty($data['barcode']) ? trim($data['barcode']) : null;

        // Check for duplicates
        $existing = Medicine::where('sku', $sku)
            ->when($barcode, fn($q) => $q->orWhere('barcode', $barcode))
            ->orWhere('name', $data['name'])
            ->first();

        if ($existing) {
            if ($strategy === 'reject') {
                throw new InvalidArgumentException("Duplicate medicine found with SKU '{$sku}' or Barcode '{$barcode}'.");
            }
            if ($strategy === 'skip') {
                return 'skipped';
            }
            if ($strategy === 'update') {
                $existing->update([
                    'purchase_price' => (float) ($data['purchase_price'] ?? $existing->purchase_price),
                    'selling_price' => $sellingPrice,
                    'strength' => $data['strength'] ?? $existing->strength,
                ]);
                return 'updated';
            }
        }

        // Category resolution
        $categoryId = $defaultCategory->id;
        if (!empty($data['category'])) {
            $cat = MedicineCategory::firstOrCreate(
                ['name' => trim($data['category'])],
                ['slug' => Str::slug(trim($data['category']))]
            );
            $categoryId = $cat->id;
        }

        Medicine::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::random(4),
            'category_id' => $categoryId,
            'unit_id' => $defaultUnit->id,
            'base_unit_id' => $defaultUnit->id,
            'sku' => $sku,
            'barcode' => $barcode,
            'strength' => $data['strength'] ?? null,
            'purchase_price' => (float) ($data['purchase_price'] ?? 0),
            'selling_price' => $sellingPrice,
            'reorder_level' => (int) ($data['reorder_level'] ?? 10),
            'status' => 'active',
        ]);

        return 'imported';
    }

    /**
     * Import a stock batch atomically through stock ledger.
     */
    protected static function importStockRow(array $data, string $strategy): string
    {
        $identifier = $data['medicine_sku'] ?? $data['medicine_identifier'] ?? $data['sku'] ?? $data['barcode'] ?? null;
        if (empty($identifier)) {
            throw new InvalidArgumentException("Medicine identifier is required.");
        }

        $medicine = Medicine::where('sku', $identifier)
            ->orWhere('barcode', $identifier)
            ->orWhere('name', $identifier)
            ->first();

        if (!$medicine) {
            throw new InvalidArgumentException("Medicine '{$identifier}' not found in catalog.");
        }

        $batchNumber = trim($data['batch_number'] ?? '');
        if (empty($batchNumber)) {
            throw new InvalidArgumentException("Batch number is required.");
        }

        $qty = (float) ($data['quantity'] ?? 0);
        if ($qty <= 0) {
            throw new InvalidArgumentException("Stock quantity must be greater than zero.");
        }

        $expiry = Carbon::parse($data['expiry_date'])->format('Y-m-d');
        $cost = (float) ($data['purchase_cost'] ?? $medicine->purchase_price);
        $price = (float) ($data['selling_price'] ?? $medicine->selling_price);

        $existingBatch = MedicineBatch::where('medicine_id', $medicine->id)
            ->where('batch_number', $batchNumber)
            ->first();

        if ($existingBatch) {
            if ($strategy === 'reject') {
                throw new InvalidArgumentException("Batch '{$batchNumber}' already exists for medicine '{$medicine->name}'.");
            }
            if ($strategy === 'skip') {
                return 'skipped';
            }
            if ($strategy === 'update') {
                $existingBatch->increment('available_quantity', $qty);
                $existingBatch->increment('received_quantity', $qty);

                StockMovement::create([
                    'medicine_id' => $medicine->id,
                    'batch_id' => $existingBatch->id,
                    'unit_id' => $medicine->base_unit_id,
                    'movement_type' => 'opening_stock',
                    'quantity_in' => $qty,
                    'quantity_out' => 0,
                    'base_quantity' => $qty,
                    'unit_cost' => $cost,
                    'total_cost' => $cost * $qty,
                    'balance_after' => $existingBatch->available_quantity,
                    'reason' => 'Imported batch stock increment',
                    'created_at' => now(),
                ]);
                return 'updated';
            }
        }

        // Create new batch & stock ledger entry
        $batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'supplier_id' => $medicine->supplier_id ?? null,
            'batch_number' => $batchNumber,
            'expiry_date' => $expiry,
            'purchase_cost' => $cost,
            'selling_price' => $price,
            'received_quantity' => $qty,
            'available_quantity' => $qty,
            'status' => 'active',
        ]);

        StockMovement::create([
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'unit_id' => $medicine->base_unit_id,
            'movement_type' => 'opening_stock',
            'quantity_in' => $qty,
            'quantity_out' => 0,
            'base_quantity' => $qty,
            'balance_after' => $qty,
            'unit_cost' => $cost,
            'total_cost' => $cost * $qty,
            'reason' => 'Imported opening batch stock',
            'created_at' => now(),
        ]);

        return 'imported';
    }

    /**
     * Import a customer record.
     */
    protected static function importCustomerRow(array $data, string $strategy): string
    {
        $phone = trim($data['phone'] ?? '');
        $name = trim($data['name'] ?? '');

        if (empty($phone) || empty($name)) {
            throw new InvalidArgumentException("Customer name and phone are required.");
        }

        $existing = Customer::where('phone', $phone)->first();
        if ($existing) {
            if ($strategy === 'reject') {
                throw new InvalidArgumentException("Customer with phone '{$phone}' already exists.");
            }
            if ($strategy === 'skip') {
                return 'skipped';
            }
            if ($strategy === 'update') {
                $existing->update([
                    'name' => $name,
                    'email' => $data['email'] ?? $existing->email,
                    'address' => $data['address'] ?? $existing->address,
                ]);
                return 'updated';
            }
        }

        Customer::create([
            'customer_code' => 'CUST-' . strtoupper(Str::random(6)),
            'name' => $name,
            'phone' => $phone,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'loyalty_points' => 0,
        ]);

        return 'imported';
    }

    /**
     * Import a supplier record.
     */
    protected static function importSupplierRow(array $data, string $strategy): string
    {
        $companyName = trim($data['company_name'] ?? '');
        $phone = trim($data['phone'] ?? '');

        if (empty($companyName) || empty($phone)) {
            throw new InvalidArgumentException("Supplier company name and phone are required.");
        }

        $existing = Supplier::where('phone', $phone)->orWhere('company_name', $companyName)->first();
        if ($existing) {
            if ($strategy === 'reject') {
                throw new InvalidArgumentException("Supplier '{$companyName}' already exists.");
            }
            if ($strategy === 'skip') {
                return 'skipped';
            }
            if ($strategy === 'update') {
                $existing->update([
                    'contact_person' => $data['contact_person'] ?? $existing->contact_person,
                    'email' => $data['email'] ?? $existing->email,
                ]);
                return 'updated';
            }
        }

        Supplier::create([
            'supplier_code' => 'SUP-' . strtoupper(Str::random(6)),
            'company_name' => $companyName,
            'contact_person' => $data['contact_person'] ?? $companyName,
            'phone' => $phone,
            'email' => $data['email'] ?? null,
            'is_active' => true,
        ]);

        return 'imported';
    }
}
