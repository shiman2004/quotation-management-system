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
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->string('product_name');
            $table->string('product_code', 50)->nullable();
            $table->text('description')->nullable();
            $table->string('unit', 30);

            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);

            $table->string('discount_type', 10)->nullable();
            $table->decimal('discount_value', 12, 2)->default(0.00);

            $table->decimal('line_gross', 14, 2);
            $table->decimal('line_discount', 14, 2)->default(0.00);
            $table->decimal('line_total', 14, 2);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
    }
};
