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
        // 1. Enhance stock_adjustments with applied metadata
        Schema::table('stock_adjustments', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_adjustments', 'applied_by')) {
                $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_adjustments', 'applied_at')) {
                $table->timestamp('applied_at')->nullable();
            }
        });

        // 2. Enhance stock_counts with scope, variance sums, and application metadata
        Schema::table('stock_counts', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_counts', 'scope')) {
                $table->string('scope', 40)->default('all')->index(); // all, category, manufacturer, selected
            }
            if (!Schema::hasColumn('stock_counts', 'scope_id')) {
                $table->unsignedBigInteger('scope_id')->nullable()->index();
            }
            if (!Schema::hasColumn('stock_counts', 'applied_by')) {
                $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('stock_counts', 'applied_at')) {
                $table->timestamp('applied_at')->nullable();
            }
            if (!Schema::hasColumn('stock_counts', 'total_gain_amount')) {
                $table->decimal('total_gain_amount', 14, 2)->default(0.00);
            }
            if (!Schema::hasColumn('stock_counts', 'total_loss_amount')) {
                $table->decimal('total_loss_amount', 14, 2)->default(0.00);
            }
            if (!Schema::hasColumn('stock_counts', 'net_difference_amount')) {
                $table->decimal('net_difference_amount', 14, 2)->default(0.00);
            }
        });

        // 3. Enhance medicine_batches with quarantine reason & metadata
        Schema::table('medicine_batches', function (Blueprint $table) {
            if (!Schema::hasColumn('medicine_batches', 'blocked_reason')) {
                $table->string('blocked_reason')->nullable();
            }
            if (!Schema::hasColumn('medicine_batches', 'blocked_at')) {
                $table->timestamp('blocked_at')->nullable();
            }
            if (!Schema::hasColumn('medicine_batches', 'blocked_by')) {
                $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        // 4. Enhance medicines with preferred reorder quantity
        Schema::table('medicines', function (Blueprint $table) {
            if (!Schema::hasColumn('medicines', 'preferred_reorder_quantity')) {
                $table->decimal('preferred_reorder_quantity', 12, 2)->default(0.00);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            if (Schema::hasColumn('medicines', 'preferred_reorder_quantity')) {
                $table->dropColumn('preferred_reorder_quantity');
            }
        });

        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropForeign(['blocked_by']);
            $table->dropColumn(['blocked_reason', 'blocked_at', 'blocked_by']);
        });

        Schema::table('stock_counts', function (Blueprint $table) {
            $table->dropForeign(['applied_by']);
            $table->dropColumn([
                'scope',
                'scope_id',
                'applied_by',
                'applied_at',
                'total_gain_amount',
                'total_loss_amount',
                'net_difference_amount',
            ]);
        });

        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropForeign(['applied_by']);
            $table->dropColumn(['applied_by', 'applied_at']);
        });
    }
};
