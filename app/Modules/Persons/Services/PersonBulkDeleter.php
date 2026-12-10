<?php

namespace App\Modules\Persons\Services;

use App\Modules\Persons\Repositories\Contracts\PersonRepositoryInterface;
use App\Modules\Persons\Services\Contracts\PersonBulkDeleterInterface;
use Illuminate\Database\QueryException;

/**
 * One row at a time, on purpose: a foreign-key refusal on one client must not
 * take the others down with it. Each row is its own statement, so a refusal
 * leaves nothing half-done, on MySQL and SQLite alike.
 *
 * Ids that no longer exist (deleted in another tab) are skipped silently.
 */
class PersonBulkDeleter implements PersonBulkDeleterInterface
{
    /** SQLSTATE for an integrity-constraint violation. */
    private const INTEGRITY_VIOLATION = '23000';

    public function __construct(private readonly PersonRepositoryInterface $persons) {}

    public function delete(array $ids): array
    {
        $deleted = 0;
        $kept = [];

        foreach ($this->persons->findMany($ids) as $person) {
            try {
                $person->delete();
                $deleted++;
            } catch (QueryException $e) {
                if ($e->getCode() !== self::INTEGRITY_VIOLATION) {
                    throw $e;
                }

                $kept[] = $person->name;
            }
        }

        return ['deleted' => $deleted, 'kept' => $kept];
    }
}
