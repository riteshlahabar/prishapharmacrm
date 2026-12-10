<?php

namespace App\Modules\Persons\Services\Contracts;

/**
 * Delete Selected on the client list.
 *
 * A client with visits or call logs is protected by the database
 * (`restrictOnDelete`), the same as a single delete. The bulk delete does
 * not fail the whole batch on one such row: it deletes what it can and
 * reports the names it had to keep.
 */
interface PersonBulkDeleterInterface
{
    /**
     * @param  list<int>  $ids
     * @return array{deleted: int, kept: list<string>}
     */
    public function delete(array $ids): array;
}
