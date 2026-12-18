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
        // 1. Enhance Accounts table
        if (!Schema::hasColumn('accounts', 'is_default')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->boolean('is_default')->default(false)->after('is_active');
                $table->boolean('allow_negative')->default(false)->after('is_default');
            });
        }

        // 2. Enhance Expenses table (add payment_method_id, paid_at, notes, attachment name readiness)
        if (!Schema::hasColumn('expenses', 'payment_method_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreignId('payment_method_id')->nullable()->after('account_id')->constrained('payment_methods')->nullOnDelete();
                $table->dateTime('paid_at')->nullable()->after('status');
                $table->text('notes')->nullable()->after('description');
            });
        }

        // 3. Fund Transfers table (Atomic source -> destination money movement)
        if (!Schema::hasTable('fund_transfers')) {
            Schema::create('fund_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('transfer_number')->unique();
                $table->foreignId('from_account_id')->constrained('accounts')->restrictOnDelete();
                $table->foreignId('to_account_id')->constrained('accounts')->restrictOnDelete();
                $table->decimal('amount', 14, 2);
                $table->decimal('transfer_fee', 14, 2)->default(0.00);
                $table->date('transfer_date')->index();
                $table->string('reference_no')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }

        // 4. Enhance Cash Shifts table (link active shift to sales & transactions)
        if (!Schema::hasColumn('sales', 'cash_shift_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('cash_shift_id')->nullable()->after('cashier_id')->constrained('cash_shifts')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('customer_payments', 'cash_shift_id')) {
            Schema::table('customer_payments', function (Blueprint $table) {
                $table->foreignId('cash_shift_id')->nullable()->after('collected_by')->constrained('cash_shifts')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('supplier_payments', 'cash_shift_id')) {
            Schema::table('supplier_payments', function (Blueprint $table) {
                $table->foreignId('cash_shift_id')->nullable()->after('paid_by')->constrained('cash_shifts')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('refunds', 'cash_shift_id')) {
            Schema::table('refunds', function (Blueprint $table) {
                $table->foreignId('cash_shift_id')->nullable()->after('processed_by')->constrained('cash_shifts')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('expenses', 'cash_shift_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreignId('cash_shift_id')->nullable()->after('approved_by')->constrained('cash_shifts')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('cash_registers', 'location')) {
            Schema::table('cash_registers', function (Blueprint $table) {
                $table->string('location')->nullable()->after('register_code');
                $table->foreignId('assigned_user_id')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->dropForeign(['assigned_user_id']);
            $table->dropColumn(['location', 'assigned_user_id']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['cash_shift_id']);
            $table->dropColumn('cash_shift_id');
            $table->dropForeign(['payment_method_id']);
            $table->dropColumn(['payment_method_id', 'paid_at', 'notes']);
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->dropForeign(['cash_shift_id']);
            $table->dropColumn('cash_shift_id');
        });

        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->dropForeign(['cash_shift_id']);
            $table->dropColumn('cash_shift_id');
        });

        Schema::table('customer_payments', function (Blueprint $table) {
            $table->dropForeign(['cash_shift_id']);
            $table->dropColumn('cash_shift_id');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['cash_shift_id']);
            $table->dropColumn('cash_shift_id');
        });

        Schema::dropIfExists('fund_transfers');

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['is_default', 'allow_negative']);
        });
    }
};
