<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A client's **other** mobile numbers: up to four, beside `persons.mobile`.
 *
 * Additive on purpose. `persons.mobile` stays the primary number, so the app
 * builds already in the field, the call queue and the reports keep reading
 * the column they always read, and no existing row is touched.
 *
 * `mobile` is unique here as it is on `persons`: one number, one client. A
 * number held as one client's primary and another's extra is the case an
 * index cannot see, so the form requests and the import check across both
 * tables (docs/modules/persons.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('person_mobiles', function (Blueprint $table) {
            $table->id();
            // Part of the client, not a record of its own: it goes when the
            // client does. A client with visits or calls still cannot be
            // deleted, so this never loses a number in use.
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('mobile', 20)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_mobiles');
    }
};
