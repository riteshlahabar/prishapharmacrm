<?php

namespace App\Modules\Users\Services\Contracts;

use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Business rules for accounts: who may exist, with what role, and whether they
 * may sign in. Controllers and other modules depend on this contract only.
 */
interface UserServiceInterface
{
    public function paginateForRole(UserRole $role, array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findForRole(UserRole $role, int|string $id): User;

    /** Create an account in the given role; `password` is hashed by the model. */
    public function createInRole(UserRole $role, array $data): User;

    /** Update an account; an empty `password` leaves the current one in place. */
    public function updateInRole(UserRole $role, int|string $id, array $data): User;

    public function delete(UserRole $role, int|string $id): bool;

    /** Flip is_active; returns the new state. */
    public function toggleActive(UserRole $role, int|string $id): bool;

    /**
     * Active users of a role covering one of these regions — how another
     * module asks "who works here?" without touching the users table.
     *
     * @param  array<int, int>  $regionIds
     * @return Collection<int, User>
     */
    public function activeOfRoleInRegions(UserRole $role, array $regionIds): Collection;

    /**
     * Every active user in a role, unscoped — for an admin-level caller.
     * A scoped viewer uses `activeOfRoleInRegions`, where an empty region
     * list correctly means nobody.
     *
     * @return Collection<int, User>
     */
    public function activeOfRole(UserRole $role): Collection;

    /**
     * An active account in this role with that e-mail, or null.
     *
     * How another module names a colleague in a file an admin typed: the
     * client import resolves "Assigned MR" from an address, which is unique
     * and is already what the export writes. The role is checked here, so a
     * telecaller's address can never land in a client's MR column.
     */
    public function findActiveOfRoleByEmail(UserRole $role, string $email): ?User;

    /**
     * Headcount of active users in a role. An empty region list counts every
     * region — "3 of 8 reps checked in" needs the 8.
     */
    public function countActiveInRole(UserRole $role, array $regionIds = []): int;
}
