<?php

namespace App\Modules\Users\Services;

use App\Modules\Regions\Services\Contracts\RegionAssignmentServiceInterface;
use App\Modules\Users\Enums\UserRole;
use App\Modules\Users\Models\User;
use App\Modules\Users\Repositories\Contracts\UserRepositoryInterface;
use App\Modules\Users\Services\Contracts\UserServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keeps two things in step that are easy to get wrong separately: the
 * `users.role` column (used by the apps and by list filters) and the spatie
 * role assignment (used by every permission check). Nothing else in the app
 * writes a role.
 *
 * Region coverage was delegated to the Regions module through its service
 * contract; region is retired, so `create` and `update` no longer touch it
 * and whatever a row already carries is left alone.
 */
class UserService implements UserServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RegionAssignmentServiceInterface $regions,
    ) {}

    public function paginateForRole(UserRole $role, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->users->paginateByRole($role, $perPage, $filters);
    }

    public function findForRole(UserRole $role, int|string $id): User
    {
        return $this->users->findOfRoleOrFail($role, $id);
    }

    public function createInRole(UserRole $role, array $data): User
    {
        return DB::transaction(function () use ($role, $data) {
            /** @var User $user */
            $user = $this->users->create($this->attributes($data, $role) + [
                'password' => $data['password'],
            ]);

            $user->syncRoles([$role->value]);
            // $this->regions->assign($user, $data['region_ids'] ?? []); // region retired — left as-is so existing rows are not wiped

            return $user->refresh();
        });
    }

    public function updateInRole(UserRole $role, int|string $id, array $data): User
    {
        return DB::transaction(function () use ($role, $id, $data) {
            $user = $this->users->findOfRoleOrFail($role, $id);

            $attributes = $this->attributes($data, $role);

            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $user->fill($attributes)->save();
            $user->syncRoles([$role->value]);
            // $this->regions->assign($user, $data['region_ids'] ?? []); // region retired — left as-is so existing rows are not wiped

            return $user->refresh();
        });
    }

    public function delete(UserRole $role, int|string $id): bool
    {
        $user = $this->users->findOfRoleOrFail($role, $id);
        $user->tokens()->delete();

        return (bool) $user->delete();
    }

    public function toggleActive(UserRole $role, int|string $id): bool
    {
        $user = $this->users->findOfRoleOrFail($role, $id);
        $user->is_active = ! $user->is_active;
        $user->save();

        // A disabled account must lose its app session immediately.
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return $user->is_active;
    }

    /**
     * Headcount of active users in a role; an empty region list counts every
     * region. The dashboard uses it to turn "3 on duty" into "3 of 8".
     */
    public function countActiveInRole(UserRole $role, array $regionIds = []): int
    {
        return $this->users->countActiveInRole($role, $regionIds);
    }

    public function activeOfRoleInRegions(UserRole $role, array $regionIds): Collection
    {
        return $this->users->activeOfRoleInRegions($role, $regionIds);
    }

    /**
     * Every active user in a role, unscoped. Only an admin-level caller should
     * ask for this; a scoped viewer wants `activeOfRoleInRegions` instead.
     */
    public function activeOfRole(UserRole $role): Collection
    {
        return $this->users->activeOfRole($role);
    }

    /**
     * An active account in this role with that e-mail, or null.
     *
     * The address is looked up first and the role and state checked after,
     * so "that address belongs to a telecaller" and "there is no such
     * account" are the same answer to a caller: a client import must not
     * become a way to probe the staff list.
     */
    public function findActiveOfRoleByEmail(UserRole $role, string $email): ?User
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));

        return $user?->role === $role && $user->is_active ? $user : null;
    }

    /**
     * Whitelist of writable columns. The role always comes from the caller's
     * route, never from the request body, and `region_id` is left out: region
     * coverage goes through RegionAssignmentService, which knows the shape
     * each role uses.
     */
    private function attributes(array $data, UserRole $role): array
    {
        return [
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $data['mobile'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'role' => $role,
        ];
    }
}
