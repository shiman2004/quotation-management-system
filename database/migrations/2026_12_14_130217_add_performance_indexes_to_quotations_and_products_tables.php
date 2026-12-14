<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes matching soft-deleted listing, dashboard, and builder queries.
     */
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->index(['deleted_at', 'status', 'quotation_date'], 'quotations_deleted_status_date_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['deleted_at', 'is_active', 'name'], 'products_deleted_active_name_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropIndex('quotations_deleted_status_date_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_deleted_active_name_idx');
        });
    }
};
