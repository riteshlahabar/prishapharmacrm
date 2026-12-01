<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A line an MR detailed that is **not** in the catalogue: a one-off order the
 * admin has not added as a product yet. The rep types a name and an amount
 * (and a quantity, if it was more than one box).
 *
 * Kept on `visit_products` rather than a table of its own: a visit's lines
 * are read as one list, totalled as one number, and `box_qty * unit_cost` is
 * already that number. A second table would mean a second query, a second
 * partial and a total added up in two places.
 *
 * `product_id` becomes nullable to carry it; `custom_name` holds what the rep
 * typed. One of the two is always set — the form requests enforce that, since
 * the database cannot express "either column, not both".
 *
 * The `(visit_id, product_id)` unique index stays as it is: MySQL ignores NULL
 * there, so a visit may hold several custom lines while a catalogue product is
 * still one line per visit.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The key is dropped and restored around the change: altering a
        // constrained column in place is the one thing MySQL is fussy about.
        Schema::table('visit_products', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('visit_products', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();

            // 150 because it is read in a table cell, like a product's own
            // name. Null on a catalogue line.
            $table->string('custom_name', 150)->nullable()->after('product_id');
        });

        Schema::table('visit_products', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Custom lines cannot survive a column that must point at a product,
        // so they go before it is made NOT NULL again.
        DB::table('visit_products')->whereNull('product_id')->delete();

        Schema::table('visit_products', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('visit_products', function (Blueprint $table) {
            $table->dropColumn('custom_name');
            $table->foreignId('product_id')->nullable(false)->change();
        });

        Schema::table('visit_products', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }
};
