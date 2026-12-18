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
        Schema::table('purchases', function (Blueprint $table) {
            // Support draft, pending, received, completed, cancelled
            $table->string('status', 30)->default('draft')->change();
            if (!Schema::hasColumn('purchases', 'received_by')) {
                $table->foreignId('received_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchases', 'received_at')) {
                $table->timestamp('received_at')->nullable()->after('received_by');
            }
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_items', 'manufacturing_date')) {
                $table->date('manufacturing_date')->nullable()->after('batch_number');
            }
            if (!Schema::hasColumn('purchase_items', 'mrp')) {
                $table->decimal('mrp', 14, 2)->nullable()->after('selling_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_items', 'mrp')) {
                $table->dropColumn('mrp');
            }
            if (Schema::hasColumn('purchase_items', 'manufacturing_date')) {
                $table->dropColumn('manufacturing_date');
            }
        });

        Schema::table('purchases', function (Blueprint $table) {
            if (Schema::hasColumn('purchases', 'received_at')) {
                $table->dropColumn('received_at');
            }
            if (Schema::hasColumn('purchases', 'received_by')) {
                $table->dropConstrainedForeignId('received_by');
            }
            $table->string('status', 30)->default('received')->change();
        });
    }
};
