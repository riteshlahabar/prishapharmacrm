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
 * `$sort` is a column key; anything else sorts by name.
 */
interface NoVisitServiceInterface
{
    public function page(User $viewer, string $sort, int $perPage): LengthAwarePaginator;

    /**
     * Every row, lazily.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function rows(User $viewer, string $sort): iterable;
}
