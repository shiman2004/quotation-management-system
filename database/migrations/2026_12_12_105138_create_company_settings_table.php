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
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('tax_registration_no', 100)->nullable();
            $table->char('currency_code', 3)->default('LKR');
            $table->string('quotation_prefix', 10)->default('QT-');
            $table->unsignedInteger('next_quotation_number')->default(1);
            $table->unsignedSmallInteger('default_validity_days')->default(30);
            $table->text('default_terms')->nullable();
            $table->boolean('tax_enabled')->default(false);
            $table->string('tax_name', 30)->default('VAT');
            $table->decimal('default_tax_rate', 5, 2)->default(0.00);
            $table->boolean('allow_tax_override')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
