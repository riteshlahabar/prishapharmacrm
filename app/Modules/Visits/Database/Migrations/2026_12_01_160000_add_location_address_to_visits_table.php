<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The address behind the coordinates (docs/visit-address.md).
 *
 * Stored, not computed on render: reverse geocoding is an HTTP call to
 * OpenStreetMap, and a list of twenty-five visits must not make twenty-five
 * of them. Resolved once per visit, then read like any other column.
 *
 * `location_address_fetched_at` is the third clock on a visit and earns its
 * place: it separates "nobody has looked this up yet" (null) from "we asked
 * and OSM had nothing there" (stamped, address still null), which is the
 * difference between retrying and not bothering.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            // 255 and not TEXT: an address line is read in a table cell, and
            // AddressFormatter trims to this length on the way in.
            $table->string('location_address', 255)->nullable()->after('longitude');
            $table->timestamp('location_address_fetched_at')->nullable()->after('location_address');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn(['location_address', 'location_address_fetched_at']);
        });
    }
};
