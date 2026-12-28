<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A line a telecaller typed in because it is **not** in the catalogue: the
 * call-side twin of `2026_12_01_180000_add_custom_lines_to_visit_products_table`,
 * which has the reasoning. Existing rows are untouched — they keep their
 * product, and `custom_name` is null on them.
 *
 * Rolling back deletes the custom lines: they have no product to point at.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The key is dropped and restored around the change: altering a
        // constrained column in place is the one thing MySQL is fussy about.
        Schema::table('call_log_products', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('call_log_products', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();

            // 150 because it is read in a table cell, like a product's own
            // name. Null on a catalogue line.
            $table->string('custom_name', 150)->nullable()->after('product_id');
        });

        Schema::table('call_log_products', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Custom lines cannot survive a column that must point at a product,
        // so they go before it is made NOT NULL again.
        DB::table('call_log_products')->whereNull('product_id')->delete();

        Schema::table('call_log_products', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('call_log_products', function (Blueprint $table) {
            $table->dropColumn('custom_name');
            $table->foreignId('product_id')->nullable(false)->change();
        });

        Schema::table('call_log_products', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }
};
