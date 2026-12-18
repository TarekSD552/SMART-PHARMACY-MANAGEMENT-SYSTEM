<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 7 System Tools, Security, Backup & Configuration.
     */
    public function up(): void
    {
        // 1. Backups Table (Database & Storage Snapshot Records)
        if (!Schema::hasTable('backups')) {
            Schema::create('backups', function (Blueprint $table) {
                $table->id();
                $table->string('filename')->unique();
                $table->string('disk')->default('local');
                $table->string('path');
                $table->string('type', 30)->default('database'); // database, storage, full
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('status', 30)->default('completed'); // completed, failed, restored
                $table->string('checksum', 100)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 2. Security Events Table (Forensic Auditing, IP, Severity)
        if (!Schema::hasTable('security_events')) {
            Schema::create('security_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event_type', 50)->index();
                $table->string('severity', 20)->default('info')->index(); // info, low, medium, high, critical
                $table->string('ip_address', 45)->nullable()->index();
                $table->text('user_agent')->nullable();
                $table->json('details')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        // 3. Failed Login Attempts Tracking
        if (!Schema::hasTable('failed_login_attempts')) {
            Schema::create('failed_login_attempts', function (Blueprint $table) {
                $table->id();
                $table->string('identifier')->index();
                $table->string('ip_address', 45)->nullable()->index();
                $table->text('user_agent')->nullable();
                $table->timestamp('attempted_at')->useCurrent()->index();
            });
        }

        // 4. Sales Table Extension: Verification Token for Public QR Verification
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'verification_token')) {
                $table->string('verification_token', 64)->nullable()->unique()->after('invoice_number');
            }
        });

        // 5. Users Table Extension: 2FA Fields
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'two_factor_secret')) {
                $table->text('two_factor_secret')->nullable()->after('password');
            }
            if (!Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            }
            if (!Schema::hasColumn('users', 'two_factor_confirmed_at')) {
                $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['verification_token']);
        });

        Schema::dropIfExists('failed_login_attempts');
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('backups');
    }
};
