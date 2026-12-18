<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Medicine Batches (Multiple batches per medicine with distinct expiry, cost & selling price)
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('batch_number');
            $table->date('manufacturing_date')->nullable();
            $table->date('expiry_date')->index(); // Indexed for FEFO querying
            $table->decimal('purchase_cost', 14, 2);
            $table->decimal('selling_price', 14, 2);
            $table->decimal('mrp', 14, 2)->nullable();
            $table->decimal('received_quantity', 12, 2)->default(0.00);  // In base units
            $table->decimal('available_quantity', 12, 2)->default(0.00); // In base units
            $table->boolean('is_recalled')->default(false)->index();
            $table->boolean('is_blocked')->default(false)->index();
            $table->enum('status', ['active', 'near_expiry', 'expired', 'recalled', 'depleted'])->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['medicine_id', 'batch_number']);
        });

        // 2. Stock Movements (Stock Ledger - Comprehensive Audit Trail of all Inventory Deltas)
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('movement_type', 40)->index(); // opening_stock, purchase, sale, sales_return, purchase_return, adjustment_increase, adjustment_decrease, damaged, expired, recall, stock_count_difference, transfer
            $table->nullableMorphs('reference'); // reference_type, reference_id (e.g. SaleItem, PurchaseItem, StockAdjustmentItem)
            $table->decimal('quantity_in', 12, 2)->default(0.00);
            $table->decimal('quantity_out', 12, 2)->default(0.00);
            $table->decimal('base_quantity', 12, 2); // Net delta in base unit (positive or negative)
            $table->decimal('balance_after', 12, 2)->nullable(); // Running batch or medicine balance snapshot
            $table->decimal('unit_cost', 14, 2)->default(0.00);
            $table->decimal('total_cost', 14, 2)->default(0.00);
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->index();
        });

        // 3. Stock Adjustments Header
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_number')->unique();
            $table->date('adjustment_date')->index();
            $table->enum('adjustment_type', ['increase', 'decrease']);
            $table->string('reason');
            $table->decimal('total_cost', 14, 2)->default(0.00);
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected'])->default('draft')->index();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 4. Stock Adjustment Items
        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained('stock_adjustments')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('base_quantity', 12, 2);
            $table->decimal('unit_cost', 14, 2)->default(0.00);
            $table->decimal('subtotal', 14, 2)->default(0.00);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // 5. Stock Counts (Physical Stock Taking / Reconciliation)
        Schema::create('stock_counts', function (Blueprint $table) {
            $table->id();
            $table->string('count_number')->unique();
            $table->date('count_date')->index();
            $table->foreignId('counted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['draft', 'in_progress', 'completed', 'cancelled'])->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 6. Stock Count Items
        Schema::create('stock_count_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_count_id')->constrained('stock_counts')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->decimal('system_quantity', 12, 2);
            $table->decimal('physical_quantity', 12, 2);
            $table->decimal('difference_quantity', 12, 2); // physical - system
            $table->decimal('unit_cost', 14, 2)->default(0.00);
            $table->decimal('difference_amount', 14, 2)->default(0.00);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_count_items');
        Schema::dropIfExists('stock_counts');
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('medicine_batches');
    }
};
