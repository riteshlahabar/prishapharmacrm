<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A client's address becomes the standard Indian postal shape:
 * address · area · landmark · city · state · pincode (docs/schema.md).
 *
 * `address` and `city` already existed and are **left alone** — a deployment
 * keeps every line a rep ever typed. What changes is their meaning: `address`
 * is now the first line (building, street) rather than the whole thing, so
 * the four new columns are added beside it and old rows simply carry nulls
 * in them until someone edits the client.
 *
 * All four are nullable. Nothing in scope can require an address — a client
 * may be added from a phone with a name and a mobile only — and a `required`
 * pincode would have made every converted row unsaveable.
 *
 * `pincode` is a *string*, never an integer: a leading-zero pincode (Delhi's
 * 110001 is fine, but 0xxxxx exists in the north-east) survives only as text,
 * and nothing arithmetic is ever done with it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('persons')) {
            return;
        }

        Schema::table('persons', function (Blueprint $table) {
            // Locality / sector / colony — the line between the street and
            // the city, which Indian addresses almost always carry.
            if (! Schema::hasColumn('persons', 'area')) {
                $table->string('area', 150)->nullable()->after('address');
            }

            // "Opposite Ruby Hall", "behind the bus stand" — how a rep
            // actually finds the clinic.
            if (! Schema::hasColumn('persons', 'landmark')) {
                $table->string('landmark', 150)->nullable()->after('area');
            }

            if (! Schema::hasColumn('persons', 'state')) {
                $table->string('state', 100)->nullable()->after('city');
            }

            if (! Schema::hasColumn('persons', 'pincode')) {
                // Indexed: the client list searches on it, and "everyone in
                // 411001" is a question a rep planning a day asks.
                $table->string('pincode', 10)->nullable()->index()->after('state');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('persons')) {
            return;
        }

        // The index first — sqlite refuses to drop a column an index names,
        // the same reason the P2 migration's down() unwinds them by hand.
        if (Schema::hasColumn('persons', 'pincode')) {
            Schema::table('persons', function (Blueprint $table) {
                $table->dropIndex(['pincode']);
            });
        }

        Schema::table('persons', function (Blueprint $table) {
            foreach (['area', 'landmark', 'state', 'pincode'] as $column) {
                if (Schema::hasColumn('persons', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
