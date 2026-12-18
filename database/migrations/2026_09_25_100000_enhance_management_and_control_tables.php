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
        // 1. Enhance Users status to support 'suspended'
        Schema::table('users', function (Blueprint $table) {
            $table->string('status', 30)->default('active')->change();
        });

        // 2. Enhance Approval Requests (request_number, priority, amount)
        Schema::table('approval_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('approval_requests', 'request_number')) {
                $table->string('request_number', 50)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('approval_requests', 'priority')) {
                $table->string('priority', 20)->default('medium')->after('status');
            }
            if (!Schema::hasColumn('approval_requests', 'amount')) {
                $table->decimal('amount', 14, 2)->nullable()->after('priority');
            }
        });

        // 3. Enhance Application Notifications (priority, action_url)
        Schema::table('application_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('application_notifications', 'priority')) {
                $table->string('priority', 20)->default('normal')->after('type');
            }
            if (!Schema::hasColumn('application_notifications', 'action_url')) {
                $table->string('action_url')->nullable()->after('message');
            }
        });

        // 4. Enhance Loyalty Transactions to support 'reverse' type
        Schema::table('loyalty_transactions', function (Blueprint $table) {
            $table->string('transaction_type', 30)->default('earn')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loyalty_transactions', function (Blueprint $table) {
            // Keep as string
        });

        Schema::table('application_notifications', function (Blueprint $table) {
            $table->dropColumn(['priority', 'action_url']);
        });

        Schema::table('approval_requests', function (Blueprint $table) {
            $table->dropColumn(['request_number', 'priority', 'amount']);
        });
    }
};
