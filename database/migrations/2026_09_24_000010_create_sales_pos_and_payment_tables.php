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
        // 1. Payment Methods Master
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code')->unique(); // cash, card, bank, bkash, nagad, rocket
            $table->enum('type', ['cash', 'card', 'bank', 'mobile_banking', 'other']);
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('instructions')->nullable();
            $table->timestamps();
        });

        // 2. Sales (POS / Dispensary Checkout Ledger)
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique()->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('prescription_id')->nullable()->constrained('prescriptions')->nullOnDelete();
            $table->dateTime('sale_date')->index();
            $table->decimal('subtotal', 14, 2);
            $table->enum('discount_type', ['fixed', 'percentage'])->nullable();
            $table->decimal('discount_amount', 14, 2)->default(0.00);
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->decimal('tax_amount', 14, 2)->default(0.00);
            $table->decimal('rounding_adjustment', 10, 2)->default(0.00);
            $table->decimal('grand_total', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0.00);
            $table->decimal('due_amount', 14, 2)->default(0.00);
            $table->decimal('change_amount', 14, 2)->default(0.00);
            $table->enum('payment_status', ['paid', 'partially_paid', 'due'])->default('paid')->index();
            $table->enum('status', ['completed', 'held', 'cancelled', 'returned'])->default('completed')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Sale Items (With Historical Cost for Accurate Gross Profit Margins)
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('medicine_batches')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('base_quantity', 12, 2); // Quantity in medicine base units
            $table->decimal('unit_price', 14, 2);    // Retail selling price at time of sale
            $table->decimal('unit_cost', 14, 2);     // Historical purchase cost of this batch
            $table->decimal('discount_percent', 5, 2)->default(0.00);
            $table->decimal('discount_amount', 14, 2)->default(0.00);
            $table->decimal('tax_percent', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 14, 2)->default(0.00);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('profit_margin', 14, 2)->default(0.00); // (unit_price - unit_cost - discount) * qty
            $table->timestamps();
        });

        // 4. Sale Payments (Supports Split Tenders: e.g. Part Cash + Part Mobile Banking)
        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->onDelete('cascade');
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('transaction_reference')->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('payment_date')->index();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // 5. Sales Returns Header
        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('sale_id')->constrained('sales')->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->dateTime('return_date')->index();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('tax_refund', 14, 2)->default(0.00);
            $table->decimal('total_refund_amount', 14, 2);
            $table->string('reason');
            $table->enum('status', ['pending_approval', 'approved', 'completed', 'rejected'])->default('completed')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 6. Sales Return Items
        Schema::create('sales_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->onDelete('cascade');
            $table->foreignId('sale_item_id')->constrained('sale_items')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('medicine_batches')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('return_quantity', 12, 2);
            $table->decimal('base_quantity', 12, 2);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('subtotal', 14, 2);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // 7. Customer Refunds
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->onDelete('cascade');
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->dateTime('refund_date')->index();
            $table->foreignId('processed_by')->constrained('users')->restrictOnDelete();
            $table->string('reference_number')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // 8. Customer Payments (Customer Due / Credit Settlements)
        Schema::create('customer_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->dateTime('payment_date')->index();
            $table->string('reference_no')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('collected_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // 9. Supplier Payments (Supplier Due / Accounts Payable Settlements)
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number')->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->dateTime('payment_date')->index();
            $table->string('reference_no')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('paid_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('customer_payments');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('payment_methods');
    }
};
