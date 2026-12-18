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
        Schema::dropIfExists('settings');
        Schema::dropIfExists('invoice_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notification_rules');
        Schema::dropIfExists('application_notifications');
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_requests');

        // 1. Unified Approval Requests (Purchases, Discounts, Stock Adjustments, Expenses, Returns)
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_type', 50)->index(); // purchase_request, stock_adjustment, expense, price_change, discount_override, return
            $table->nullableMorphs('reference');          // Associated record
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending')->index();
            $table->string('reason')->nullable();
            $table->json('requested_data')->nullable(); // Snapshot of payload or requested parameter diffs
            $table->timestamps();
        });

        // 2. Approval Action Audit Trail
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained('approval_requests')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('action', ['approved', 'rejected', 'commented'])->index();
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // 3. Application Notifications (In-app Alerts for Near Expiry, Stock Depletion, Approvals, Dues)
        Schema::create('application_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Null = broadcast to authorized staff
            $table->string('type', 50)->index(); // low_stock, near_expiry, expired, customer_due, supplier_due, approval_needed, security_alert
            $table->string('title');
            $table->text('message');
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // 4. Notification Rules (Configurable Thresholds)
        Schema::create('notification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger_event', 50)->unique();
            $table->integer('threshold_days')->nullable();
            $table->decimal('threshold_value', 14, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. Audit Logs (Enterprise Compliance, Security & Data Immutability)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50)->index(); // create, update, delete, login, logout, password_change, approval, recall
            $table->string('module', 50)->index(); // medicines, sales, inventory, purchases, accounts, auth, users
            $table->string('record_type', 100)->nullable()->index();
            $table->unsignedBigInteger('record_id')->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // 6. Invoice Settings (Print Engine, Formatting & Layout Configurations)
        Schema::create('invoice_settings', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_prefix')->default('INV-');
            $table->string('purchase_prefix')->default('PO-');
            $table->string('return_prefix')->default('RET-');
            $table->enum('paper_size', ['thermal_80mm', 'thermal_58mm', 'a4', 'a5'])->default('thermal_80mm');
            $table->text('header_text')->nullable();
            $table->text('footer_text')->nullable();
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_tax_number')->default(true);
            $table->boolean('show_barcode')->default(true);
            $table->boolean('show_qr_code')->default(true);
            $table->text('terms_conditions')->nullable();
            $table->timestamps();
        });

        // 7. System Settings (Key-Value Scalable Storage)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->index(); // general, pos, inventory, expiry, security, notification
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string'); // string, integer, boolean, json
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('invoice_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notification_rules');
        Schema::dropIfExists('application_notifications');
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_requests');
    }
};
