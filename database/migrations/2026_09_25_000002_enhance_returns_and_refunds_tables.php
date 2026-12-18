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
        // 1. Enhance sales_returns
        Schema::table('sales_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_returns', 'due_adjusted')) {
                $table->decimal('due_adjusted', 14, 2)->default(0.00)->after('total_refund_amount');
            }
            if (!Schema::hasColumn('sales_returns', 'refunded_amount')) {
                $table->decimal('refunded_amount', 14, 2)->default(0.00)->after('due_adjusted');
            }
        });

        // 2. Enhance sales_return_items
        Schema::table('sales_return_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_return_items', 'disposition')) {
                $table->string('disposition', 30)->default('restock')->after('subtotal'); // restock, damaged, expired, quarantine, waste
            }
            if (!Schema::hasColumn('sales_return_items', 'discount_amount')) {
                $table->decimal('discount_amount', 14, 2)->default(0.00)->after('unit_price');
            }
            if (!Schema::hasColumn('sales_return_items', 'tax_amount')) {
                $table->decimal('tax_amount', 14, 2)->default(0.00)->after('discount_amount');
            }
        });

        // 3. Enhance sales
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'return_status')) {
                $table->string('return_status', 30)->default('no_return')->after('status')->index(); // no_return, partially_returned, fully_returned
            }
        });

        // 4. Enhance purchase_returns
        Schema::table('purchase_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_returns', 'due_adjusted')) {
                $table->decimal('due_adjusted', 14, 2)->default(0.00)->after('total_amount');
            }
            if (!Schema::hasColumn('purchase_returns', 'refund_amount')) {
                $table->decimal('refund_amount', 14, 2)->default(0.00)->after('due_adjusted');
            }
            if (!Schema::hasColumn('purchase_returns', 'refund_status')) {
                $table->string('refund_status', 30)->default('none')->after('refund_amount')->index(); // none, pending, received
            }
        });

        // 5. Enhance purchase_return_items
        Schema::table('purchase_return_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_return_items', 'purchase_item_id')) {
                $table->foreignId('purchase_item_id')->nullable()->after('purchase_return_id')->constrained('purchase_items')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchase_return_items', 'free_quantity')) {
                $table->decimal('free_quantity', 12, 2)->default(0.00)->after('quantity');
            }
            if (!Schema::hasColumn('purchase_return_items', 'discount_amount')) {
                $table->decimal('discount_amount', 14, 2)->default(0.00)->after('unit_cost');
            }
            if (!Schema::hasColumn('purchase_return_items', 'tax_amount')) {
                $table->decimal('tax_amount', 14, 2)->default(0.00)->after('discount_amount');
            }
        });

        // 6. Enhance purchases
        Schema::table('purchases', function (Blueprint $table) {
            if (!Schema::hasColumn('purchases', 'return_status')) {
                $table->string('return_status', 30)->default('no_return')->after('status')->index(); // no_return, partially_returned, fully_returned
            }
        });

        // 7. Supplier Refunds table (for receiving refund cash/bank/mobile money from suppliers)
        if (!Schema::hasTable('supplier_refunds')) {
            Schema::create('supplier_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('refund_number')->unique();
                $table->foreignId('purchase_return_id')->constrained('purchase_returns')->onDelete('cascade');
                $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
                $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
                $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->decimal('amount', 14, 2);
                $table->dateTime('refund_date')->index();
                $table->foreignId('processed_by')->constrained('users')->restrictOnDelete();
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_refunds');

        Schema::table('purchases', function (Blueprint $table) {
            if (Schema::hasColumn('purchases', 'return_status')) {
                $table->dropColumn('return_status');
            }
        });

        Schema::table('purchase_return_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_return_items', 'purchase_item_id')) {
                $table->dropForeign(['purchase_item_id']);
                $table->dropColumn('purchase_item_id');
            }
            if (Schema::hasColumn('purchase_return_items', 'free_quantity')) {
                $table->dropColumn(['free_quantity', 'discount_amount', 'tax_amount']);
            }
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_returns', 'due_adjusted')) {
                $table->dropColumn(['due_adjusted', 'refund_amount', 'refund_status']);
            }
        });

        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'return_status')) {
                $table->dropColumn('return_status');
            }
        });

        Schema::table('sales_return_items', function (Blueprint $table) {
            if (Schema::hasColumn('sales_return_items', 'disposition')) {
                $table->dropColumn(['disposition', 'discount_amount', 'tax_amount']);
            }
        });

        Schema::table('sales_returns', function (Blueprint $table) {
            if (Schema::hasColumn('sales_returns', 'due_adjusted')) {
                $table->dropColumn(['due_adjusted', 'refunded_amount']);
            }
        });
    }
};
