<?php

namespace App\Modules\Messages\Repositories\Contracts;

use App\Core\Contracts\RepositoryInterface;
use App\Modules\Messages\Models\Message;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Persistence for messages.
 */
interface MessageRepositoryInterface extends RepositoryInterface
{
    public function paginateWithRelations(int $perPage = 20, array $filters = []): LengthAwarePaginator;

    /**
     * How many unread messages one recipient has. This is the endpoint the MR
     * app polls, so it stays a single indexed COUNT and nothing more.
     */
    public function unreadCountFor(int $recipientId): int;

    /** Totals for the panel header. */
    public function summary(array $filters): array;

    /** Stamp read_at on one recipient's unread messages; returns how many. */
    /**
     * Messages sent per sender in the range, `from_user_id => count`.
     *
     * @return array<int, int>
     */
    public function sentCountsByUser(array $filters = []): array;

    /**
     * Every matching message, oldest first, relations loaded, unpaged.
     *
     * @return Collection<int, Message>
     */
    public function inSentOrder(array $filters = []): Collection;

    public function markRead(int $recipientId, ?int $messageId = null): int;
}
