<?php

namespace App\Modules\Reports\Services\Contracts;

use App\Modules\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

/**
 * What one MR or telecaller did on one day. Every method takes the viewer and
 * answers only for people that viewer may see, as ReportServiceInterface does.
 *
 * A totals row is `{id, name, role, visits, calls, clients, converted, sale}`;
 * a figure that does not apply to the role is null, not zero.
 */
interface DailyActivityServiceInterface
{
    /**
     * Whose days this viewer may open: every active MR and telecaller for an
     * admin, only themselves for a telecaller.
     *
     * @return Collection<int, User>
     */
    public function people(User $viewer): Collection;

    /**
     * Everyone's totals for the day, MRs first and by name unless `$sort`
     * names a column.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(User $viewer, string $date, string $sort = ''): array;

    /** The same rows, one page at a time. */
    public function page(User $viewer, string $date, string $sort, int $perPage): LengthAwarePaginator;

    /**
     * One person's whole day, in time order: `{person, totals, attendance,
     * visits, visits_to_date}` for an MR, `{person, totals, calls,
     * calls_to_date, messages}` for a telecaller. `totals` is the same row the
     * list shows; `…_to_date` is `person_id => count`, this person's visits or
     * calls to each client seen that day, up to and including the day.
     *
     * @return array<string, mixed>
     *
     * @throws ModelNotFoundException when there is no such person for this viewer
     */
    public function day(User $viewer, int $userId, string $date): array;
}
