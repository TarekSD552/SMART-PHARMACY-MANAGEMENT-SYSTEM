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
        // 1. Cash Registers (Physical Dispensary Checkouts / POS Terminals)
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('register_code')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Cash Shifts (Cashier Daily In/Out Session Tracking)
        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained('cash_registers')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('opening_balance', 14, 2);
            $table->dateTime('opening_time')->index();
            $table->dateTime('closing_time')->nullable();
            $table->decimal('expected_closing_balance', 14, 2)->nullable();
            $table->decimal('actual_closing_balance', 14, 2)->nullable();
            $table->decimal('difference', 14, 2)->nullable();
            $table->enum('status', ['open', 'closed'])->default('open')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Cash Shift Transactions (Cash In / Cash Out / Safe Drops)
        Schema::create('cash_shift_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_shift_id')->constrained('cash_shifts')->onDelete('cascade');
            $table->enum('type', ['cash_in', 'cash_out'])->index();
            $table->decimal('amount', 14, 2);
            $table->string('reason');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->index();
        });

        // 4. Discount Rules (Campaigns / Institutional Discounts)
        Schema::create('discount_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['fixed', 'percentage']);
            $table->decimal('amount', 12, 2);
            $table->decimal('min_purchase', 14, 2)->default(0.00);
            $table->decimal('max_discount', 14, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. Coupons
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->enum('discount_type', ['fixed', 'percentage']);
            $table->decimal('discount_value', 12, 2);
            $table->decimal('min_purchase', 14, 2)->default(0.00);
            $table->decimal('max_discount', 14, 2)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_count')->default(0);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 6. Medicine Recalls (Regulatory / Manufacturer Recalls)
        Schema::create('medicine_recalls', function (Blueprint $table) {
            $table->id();
            $table->string('recall_number')->unique();
            $table->date('recall_date')->index();
            $table->string('reason');
            $table->string('initiated_by')->nullable(); // e.g. FDA, Manufacturer, Ministry of Health
            $table->enum('status', ['active', 'resolved'])->default('active')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. Medicine Recall Items (Linked Batches Quarantined)
        Schema::create('medicine_recall_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_recall_id')->constrained('medicine_recalls')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medicines')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('medicine_batches')->restrictOnDelete();
            $table->decimal('recalled_quantity', 12, 2)->default(0.00);
            $table->enum('status', ['quarantined', 'returned_to_supplier', 'destroyed'])->default('quarantined');
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicine_recall_items');
        Schema::dropIfExists('medicine_recalls');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('discount_rules');
        Schema::dropIfExists('cash_shift_transactions');
        Schema::dropIfExists('cash_shifts');
        Schema::dropIfExists('cash_registers');
    }
};
