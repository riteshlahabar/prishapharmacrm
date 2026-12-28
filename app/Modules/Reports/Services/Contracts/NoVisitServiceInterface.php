<?php

namespace App\Modules\Reports\Services\Contracts;

use App\Modules\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Active clients with no MR visit and no telecaller call in the last 30 days,
 * by anyone, out of the clients this viewer may see.
 *
 * A row is `{id, name, type, mobile, city, last_visit, last_call}`, ready to
 * print: dates are dd/mm/yyyy or "Never", a blank mobile or city is null.
 * `$sort` is a column key; anything else sorts by name. `$filters` may hold
 * `search`, `assigned_mr_id` and `assigned_telecaller_id`, meaning what they
 * mean on the client list.
 */
interface NoVisitServiceInterface
{
    /** @param  array<string, string>  $filters */
    public function page(User $viewer, array $filters, string $sort, int $perPage): LengthAwarePaginator;

    /**
     * Every row, lazily.
     *
     * @param  array<string, string>  $filters
     * @return iterable<int, array<string, mixed>>
     */
    public function rows(User $viewer, array $filters, string $sort): iterable;
}
