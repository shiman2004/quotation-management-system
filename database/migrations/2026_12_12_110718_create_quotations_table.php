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
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_number', 30)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->date('quotation_date')->index();
            $table->date('valid_until');

            // Customer snapshot at save time
            $table->string('customer_name');
            $table->string('customer_company')->nullable();
            $table->string('customer_phone', 30);
            $table->string('customer_email')->nullable();
            $table->text('customer_address')->nullable();

            $table->char('currency_code', 3)->default('LKR');

            $table->string('discount_mode', 10)->default('none');
            $table->string('overall_discount_type', 10)->nullable();
            $table->decimal('overall_discount_value', 12, 2)->default(0.00);

            $table->decimal('subtotal', 14, 2)->default(0.00);
            $table->decimal('discount_total', 14, 2)->default(0.00);
            $table->decimal('taxable_amount', 14, 2)->default(0.00);

            $table->boolean('tax_enabled')->default(false);
            $table->string('tax_name', 30)->nullable();
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 14, 2)->default(0.00);
            $table->decimal('grand_total', 14, 2)->default(0.00);

            $table->text('notes')->nullable();
            $table->text('terms')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
