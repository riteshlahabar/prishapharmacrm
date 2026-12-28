<?php

namespace App\Modules\Persons\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Clients nobody has visited or called: the SQL behind the `idle_since`
 * filter of EloquentPersonRepository.
 *
 * Every subquery is on one client at a time and answers off the existing
 * `(person_id, visit_date)` and `(person_id, called_at)` indexes.
 */
final class IdleClients
{
    /**
     * No visit and no call, by anyone, on or after `$since` (`Y-m-d`).
     *
     * Plain comparisons and not `whereDate`, which wraps the column in a
     * function and loses the index. A bare date is that day's midnight, so
     * the whole of `$since` counts as activity.
     */
    public static function only(Builder $query, string $since): Builder
    {
        return $query
            ->whereNotExists(self::of('visits')->where('visits.visit_date', '>=', $since))
            ->whereNotExists(self::of('call_logs')->where('call_logs.called_at', '>=', $since.' 00:00:00'));
    }

    /** `last_visit` and `last_call`, by anyone; null when there was none. */
    public static function withLastDates(Builder $query): Builder
    {
        return $query
            ->addSelect([
                'last_visit' => self::of('visits')->selectRaw('max(visits.visit_date)'),
                'last_call' => self::of('call_logs')->selectRaw('max(call_logs.called_at)'),
            ])
            ->withCasts(['last_visit' => 'date', 'last_call' => 'datetime']);
    }

    /**
     * Text A to Z with blanks last; a date with "never" first, then the
     * oldest (both engines sort null first). `$sort` only picks a branch and
     * never reaches the SQL. Always ends on the id, so no client is shown on
     * two pages.
     */
    public static function ordered(Builder $query, string $sort): Builder
    {
        match ($sort) {
            'type' => $query->orderBy(
                DB::table('client_types')->select('label')->whereColumn('client_types.slug', 'persons.type')->limit(1),
            ),
            'mobile' => $query->orderByRaw('persons.mobile is null')->orderBy('persons.mobile'),
            'city' => $query->orderByRaw('persons.city is null')->orderBy('persons.city'),
            'last_visit' => $query->orderBy('last_visit'),
            'last_call' => $query->orderBy('last_call'),
            default => null,
        };

        return $query->orderBy('persons.name')->orderBy('persons.id');
    }

    /** The rows of `$table` on the client of the outer query. */
    private static function of(string $table): QueryBuilder
    {
        return DB::table($table)->whereColumn("{$table}.person_id", 'persons.id');
    }
}
