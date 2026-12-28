<?php

namespace App\Modules\Reports\Services;

use App\Modules\Persons\Models\Person;
use App\Modules\Persons\Services\Contracts\PersonServiceInterface;
use App\Modules\Reports\Services\Contracts\NoVisitServiceInterface;
use App\Modules\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * No query here: the rows are the Persons module's own client list, so who
 * sees which client is decided where every other client list decides it.
 */
class NoVisitService implements NoVisitServiceInterface
{
    /**
     * Calendar days. Last activity exactly this many days ago is still inside
     * the window and keeps a client off the list; one day more puts it on.
     */
    private const DAYS = 30;

    public function __construct(private readonly PersonServiceInterface $persons) {}

    public function page(User $viewer, string $sort, int $perPage): LengthAwarePaginator
    {
        return $this->persons
            ->paginateForUser($viewer, $this->filters($sort), $perPage)
            ->through($this->row(...));
    }

    public function rows(User $viewer, string $sort): iterable
    {
        return $this->persons
            ->streamForUser($viewer, $this->filters($sort))
            ->map($this->row(...));
    }

    /**
     * Times are stored as Asia/Kolkata clock times (config/app.php), so
     * `today()` is the Indian day with nothing to convert.
     */
    private function filters(string $sort): array
    {
        return [
            'status' => 'active',
            'idle_since' => Carbon::today()->subDays(self::DAYS)->toDateString(),
            'sort' => $sort,
        ];
    }

    /** @return array<string, mixed> */
    private function row(Person $client): array
    {
        return [
            'id' => $client->id,
            'name' => $client->name,
            'type' => $client->typeLabel(),
            'mobile' => $client->mobile,
            'city' => $client->city,
            'last_visit' => $client->last_visit?->format('d/m/Y') ?? 'Never',
            'last_call' => $client->last_call?->format('d/m/Y') ?? 'Never',
        ];
    }
}
