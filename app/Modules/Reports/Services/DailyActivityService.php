<?php

namespace App\Modules\Reports\Services;

use App\Modules\Attendance\Services\Contracts\AttendanceServiceInterface;
use App\Modules\Calls\Services\Contracts\CallLogServiceInterface;
use App\Modules\Messages\Services\Contracts\MessageServiceInterface;
use App\Modules\Reports\Services\Contracts\DailyActivityServiceInterface;
use App\Modules\Reports\Support\ReportDefinition;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Models\User;
use App\Modules\Users\Services\Contracts\UserServiceInterface;
use App\Modules\Visits\Services\Contracts\VisitServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;

/**
 * Composes one day out of the sibling modules' `…ForUser` methods, like
 * ReportService: no query here, and the clamp stays with the data's owner.
 *
 * The day's totals and the list's row come from the same two methods below,
 * so opening a name cannot show different figures from the ones clicked.
 */
class DailyActivityService implements DailyActivityServiceInterface
{
    public function __construct(
        private readonly AttendanceServiceInterface $attendance,
        private readonly VisitServiceInterface $visits,
        private readonly CallLogServiceInterface $calls,
        private readonly MessageServiceInterface $messages,
        private readonly UserServiceInterface $users,
    ) {}

    public function people(User $viewer): Collection
    {
        if ($viewer->isAdmin()) {
            return $this->users->activeOfRole(UserRole::Mr)
                ->concat($this->users->activeOfRole(UserRole::Telecaller));
        }

        // Their own day only, like their one row on the telecaller report.
        return collect($viewer->isTelecaller() ? [$viewer] : []);
    }

    public function rows(User $viewer, string $date, string $sort = ''): array
    {
        [$mrs, $telecallers] = $this->people($viewer)
            ->partition(fn (User $person) => $person->isMr());

        $rows = collect([
            ...$this->mrTotals($viewer, $mrs, $this->on($date)),
            ...$this->telecallerTotals($viewer, $telecallers, $this->on($date)),
        ]);

        return $this->sorted($rows, $sort)->values()->all();
    }

    public function page(User $viewer, string $date, string $sort, int $perPage): LengthAwarePaginator
    {
        $rows = $this->rows($viewer, $date, $sort);
        $page = Paginator::resolveCurrentPage();

        // Sliced here and not in SQL: the rows are one per member of staff,
        // and sorting them by a figure needs every figure first.
        return new Paginator(
            array_slice($rows, ($page - 1) * $perPage, $perPage),
            count($rows),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    public function day(User $viewer, int $userId, string $date): array
    {
        $person = $this->people($viewer)->firstWhere('id', $userId)
            ?? throw new ModelNotFoundException;

        return $person->isMr()
            ? $this->mrDay($viewer, $person, $date)
            : $this->telecallerDay($viewer, $person, $date);
    }

    private function mrDay(User $viewer, User $mr, string $date): array
    {
        $filters = $this->on($date) + ['mr_id' => $mr->id];
        $visits = $this->visits->inTimeOrderForUser($viewer, $filters);

        return [
            'person' => $mr,
            'totals' => $this->mrTotals($viewer, collect([$mr]), $filters)[0],
            // (mr_id, date) is unique, so a page of one is the whole answer.
            'attendance' => $this->attendance->paginateForUser($viewer, $filters, 1)->items()[0] ?? null,
            'visits' => $visits,
            // To date, not for the day: no `date_from`.
            'visits_to_date' => $this->visits->countsByPersonForUser(
                $viewer, $this->clientsIn($visits), ['mr_id' => $mr->id, 'date_to' => $date],
            ),
        ];
    }

    private function telecallerDay(User $viewer, User $telecaller, string $date): array
    {
        $filters = $this->on($date) + ['telecaller_id' => $telecaller->id];
        // The export's unpaged stream runs newest first; a day is read from
        // the morning on.
        $calls = $this->calls->streamForUser($viewer, $filters)->collect()->reverse()->values();

        return [
            'person' => $telecaller,
            'totals' => $this->telecallerTotals($viewer, collect([$telecaller]), $filters)[0],
            'calls' => $calls,
            'calls_to_date' => $this->calls->countsByPersonForUser(
                $viewer, $this->clientsIn($calls), ['telecaller_id' => $telecaller->id, 'date_to' => $date],
            ),
            'messages' => $this->messages->sentInOrderForUser(
                $viewer, $this->on($date) + ['from_user_id' => $telecaller->id],
            ),
        ];
    }

    /**
     * The clients behind a day's visits or calls, each once.
     *
     * @return list<int>
     */
    private function clientsIn(Collection $records): array
    {
        return $records->pluck('person_id')->unique()->values()->all();
    }

    /**
     * @param  Collection<int, User>  $mrs
     * @return list<array<string, mixed>>
     */
    private function mrTotals(User $viewer, Collection $mrs, array $filters): array
    {
        if ($mrs->isEmpty()) {
            return [];
        }

        $visits = $this->visits->perMrSummaryForUser($viewer, $filters);
        $sales = $this->visits->salesByMrForUser($viewer, $filters);

        return $mrs->map(fn (User $mr) => [
            'id' => $mr->id,
            'name' => $mr->name,
            'role' => $mr->roleLabel(),
            'visits' => $visits[$mr->id]['visits'] ?? 0,
            'calls' => null,
            'clients' => $visits[$mr->id]['persons'] ?? 0,
            'converted' => null,
            'sale' => $sales[$mr->id] ?? 0.0,
        ])->values()->all();
    }

    /**
     * @param  Collection<int, User>  $telecallers
     * @return list<array<string, mixed>>
     */
    private function telecallerTotals(User $viewer, Collection $telecallers, array $filters): array
    {
        if ($telecallers->isEmpty()) {
            return [];
        }

        $calls = $this->calls->perTelecallerSummaryForUser($viewer, $filters);
        $sales = $this->calls->salesByTelecallerForUser($viewer, $filters);

        return $telecallers->map(fn (User $telecaller) => [
            'id' => $telecaller->id,
            'name' => $telecaller->name,
            'role' => $telecaller->roleLabel(),
            'visits' => null,
            'calls' => $calls[$telecaller->id]['calls'] ?? 0,
            'clients' => $calls[$telecaller->id]['persons'] ?? 0,
            'converted' => $calls[$telecaller->id]['converted'] ?? 0,
            'sale' => $sales[$telecaller->id] ?? 0.0,
        ])->values()->all();
    }

    /**
     * As the other reports sort: figures highest first, names A to Z. A
     * figure the role does not have goes last, below a zero.
     */
    private function sorted(Collection $rows, string $sort): Collection
    {
        $column = ReportDefinition::find('daily-activity')['columns'][$sort] ?? null;

        return match (true) {
            $column === null => $rows,
            $column['numeric'] ?? false => $rows->sortByDesc(fn (array $row) => $row[$sort] ?? -1),
            default => $rows->sortBy($sort, SORT_NATURAL | SORT_FLAG_CASE),
        };
    }

    /**
     * Times are stored as Asia/Kolkata clock times (config/app.php), so a
     * calendar date is the Indian day with nothing to convert.
     *
     * @return array{date_from: string, date_to: string}
     */
    private function on(string $date): array
    {
        return ['date_from' => $date, 'date_to' => $date];
    }
}
