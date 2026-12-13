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
        Schema::table('company_settings', function (Blueprint $table) {
            $table->string('quotation_prefix', 10)->default('')->change();
            $table->unsignedSmallInteger('quotation_number_year')->nullable()->after('next_quotation_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->string('quotation_prefix', 10)->default('QT-')->change();
            $table->dropColumn('quotation_number_year');
        });
    }
};
