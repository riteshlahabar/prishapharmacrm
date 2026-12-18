<?php

namespace App\Modules\Persons\Services;

use App\Modules\Calls\Http\Resources\CallLogResource;
use App\Modules\Calls\Services\Contracts\CallLogServiceInterface;
use App\Modules\Persons\Exceptions\AppClientNotPermitted;
use App\Modules\Persons\Repositories\Contracts\PersonSyncRepositoryInterface;
use App\Modules\Persons\Services\Contracts\PersonSyncStateInterface;
use App\Modules\Users\Models\User;

/**
 * The version is a hash of what the list shows, not of its timestamps.
 *
 * `updated_at` has one-second resolution, a hard delete leaves no timestamp
 * at all, and neither a renamed client type nor a renamed rep touches the
 * client. Hashing the content answers all of those at once, for a few plain
 * queries over one rep's rows.
 */
class PersonSyncState implements PersonSyncStateInterface
{
    /**
     * Raise this when PersonResource gains or changes a field, so every
     * phone fetches its list again and picks the field up.
     */
    private const ROW_SHAPE = 1;

    public function __construct(
        private readonly PersonSyncRepositoryInterface $rows,
        private readonly CallLogServiceInterface $calls,
    ) {}

    public function versionFor(User $user): string
    {
        $column = match (true) {
            $user->isMr() => 'assigned_mr_id',
            $user->isTelecaller() => 'assigned_telecaller_id',
            default => throw AppClientNotPermitted::forRole($user->role?->value),
        };

        $clients = $this->rows->clientRows($column, (int) $user->id);

        return hash('sha256', serialize([
            self::ROW_SHAPE,
            $clients->map(fn ($row) => (array) $row)->all(),
            $this->rows->extraNumbers($column, (int) $user->id)->map(fn ($row) => (array) $row)->all(),
            $user->isTelecaller() ? $this->lastCalls($user, $clients->pluck('id')->all()) : [],
        ]));
    }

    /**
     * Each client's last call exactly as the row carries it. Rendered rather
     * than read from columns because `follow_up_due` turns true by the clock:
     * the badge has to reach the phone although nothing was written.
     *
     * @param  list<int>  $personIds
     * @return array<int, array<string, mixed>>
     */
    private function lastCalls(User $user, array $personIds): array
    {
        return $this->calls->lastCallsFor($user, $personIds)
            ->map(fn ($call) => (new CallLogResource($call))->resolve())
            ->sortKeys()
            ->all();
    }
}
