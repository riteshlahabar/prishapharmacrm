<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `persons.mobile` becomes **optional, and really unique**.
 *
 * Optional: a client met at a camp, or copied off a letterhead, often has no
 * number yet, and a `required` field meant the rep kept that client in a
 * notebook instead of the CRM. A name and a type are all a client needs.
 *
 * Still unique: the import matches a row on the mobile (docs/import-export.md),
 * so two clients sharing one number would make a re-import correct whichever
 * of them the database happened to return first.
 *
 * Both at once is precisely what a unique index on a nullable column gives.
 * MySQL and SQLite both treat NULLs as distinct, so any number of clients may
 * carry no number at all while a number that *is* filled in belongs to one
 * client. Until now uniqueness was a validation rule only — two concurrent
 * requests, a console command or a bad import could still land a duplicate —
 * so this also adds the index `docs/schema.md` always claimed was there.
 *
 * Three steps, in this order:
 *  1. blanks become NULL. `''` is a value, and a second empty string would hit
 *     the index; a `customer_phone` column converted in Phase 2 is full of them.
 *  2. the column is made nullable — only when it is not already, because the
 *     P2 migration *renamed* a legacy column and may have inherited NOT NULL.
 *  3. the unique index goes on.
 *
 * Step 3 checks for duplicates first and names them, rather than letting MySQL
 * fail with an index error that does not say which clients collide.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('persons') || ! Schema::hasColumn('persons', 'mobile')) {
            return;
        }

        // Whitespace counts as blank: " " is not a mobile number, and it would
        // occupy the unique index as surely as a real one.
        DB::table('persons')->whereRaw("TRIM(COALESCE(mobile, '')) = ''")->update(['mobile' => null]);

        if ($this->isRequired()) {
            Schema::table('persons', function (Blueprint $table) {
                $table->string('mobile', 20)->nullable()->change();
            });
        }

        if (Schema::hasIndex('persons', ['mobile'], 'unique')) {
            return;
        }

        $this->assertNoDuplicates();

        Schema::table('persons', function (Blueprint $table) {
            $table->unique('mobile');
        });
    }

    /**
     * The index goes; the column stays nullable. Restoring NOT NULL would fail
     * on every client added without a number — the rows this migration exists
     * to allow — so rolling back gives up the uniqueness, not the data.
     */
    public function down(): void
    {
        if (Schema::hasTable('persons') && Schema::hasIndex('persons', ['mobile'], 'unique')) {
            Schema::table('persons', function (Blueprint $table) {
                $table->dropUnique(['mobile']);
            });
        }
    }

    private function isRequired(): bool
    {
        foreach (Schema::getColumns('persons') as $column) {
            if ($column['name'] === 'mobile') {
                return ! $column['nullable'];
            }
        }

        return false;
    }

    private function assertNoDuplicates(): void
    {
        $duplicates = DB::table('persons')
            ->whereNotNull('mobile')
            ->groupBy('mobile')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('mobile')
            ->all();

        if ($duplicates === []) {
            return;
        }

        throw new RuntimeException(sprintf(
            'persons.mobile cannot be made unique: %d number(s) are on more than one client (%s). '
            .'Merge or correct those clients, then run the migration again.',
            count($duplicates),
            implode(', ', array_slice($duplicates, 0, 10)).(count($duplicates) > 10 ? ', …' : ''),
        ));
    }
};
