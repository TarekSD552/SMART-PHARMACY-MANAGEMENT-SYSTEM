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
        // 1. Medicine Categories
        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Generic Names
        Schema::create('generic_names', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('side_effects')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Manufacturers
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 4. Dosage Forms (Tablet, Capsule, Syrup, Injection, Ointment, etc.)
        Schema::create('dosage_forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 5. Units (Tablet, Strip, Box, Bottle, Tube, Vial, Ampoule, Sachet, Pack, Piece, etc.)
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('symbol', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 6. Medicines Master Table
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('medicine_categories')->restrictOnDelete();
            $table->foreignId('generic_id')->nullable()->constrained('generic_names')->nullOnDelete();
            $table->foreignId('manufacturer_id')->nullable()->constrained('manufacturers')->nullOnDelete();
            $table->foreignId('dosage_form_id')->nullable()->constrained('dosage_forms')->nullOnDelete();
            $table->foreignId('base_unit_id')->constrained('units')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->index();
            $table->string('internal_code')->nullable()->index();
            $table->string('strength')->nullable(); // e.g. 500mg, 10ml
            $table->string('shelf_location')->nullable(); // e.g. Shelf A-03
            $table->decimal('reorder_level', 12, 2)->default(10.00);
            $table->decimal('min_stock', 12, 2)->default(5.00);
            $table->decimal('max_stock', 12, 2)->nullable();
            $table->decimal('purchase_price', 14, 2)->default(0.00); // Standard base purchase price
            $table->decimal('selling_price', 14, 2)->default(0.00);  // Standard base selling price
            $table->decimal('mrp', 14, 2)->default(0.00);            // Maximum Retail Price
            $table->decimal('tax_rate', 5, 2)->default(0.00);        // Tax percentage
            $table->boolean('is_prescription_required')->default(false);
            $table->boolean('is_taxable')->default(true);
            $table->boolean('is_narcotic')->default(false);
            $table->enum('status', ['active', 'inactive', 'discontinued'])->default('active');
            $table->string('image')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('status');
        });

        // 7. Medicine Unit Conversions (Pack/Strip/Piece flexible multipliers)
        Schema::create('medicine_unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->onDelete('cascade');
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('conversion_factor', 12, 4); // Multiplier to base unit (e.g. 1 Strip = 10 Tablets -> 10.0000; 1 Box = 100 Tablets -> 100.0000)
            $table->boolean('is_purchase_unit')->default(false);
            $table->boolean('is_sale_unit')->default(true);
            $table->string('unit_barcode')->nullable()->index();
            $table->decimal('selling_price', 14, 2)->nullable();
            $table->timestamps();

            $table->unique(['medicine_id', 'unit_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicine_unit_conversions');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('units');
        Schema::dropIfExists('dosage_forms');
        Schema::dropIfExists('manufacturers');
        Schema::dropIfExists('generic_names');
        Schema::dropIfExists('medicine_categories');
    }
};
