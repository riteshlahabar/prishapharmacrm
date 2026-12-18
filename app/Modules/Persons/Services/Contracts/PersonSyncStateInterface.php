<?php

namespace App\Modules\Persons\Services\Contracts;

use App\Modules\Users\Models\User;

/** Tells an app whether the copy of My Clients on the phone is still right. */
interface PersonSyncStateInterface
{
    /**
     * An opaque version of this user's own client list. Two equal versions
     * mean `GET /persons?mine=1` would answer the same rows again.
     */
    public function versionFor(User $user): string;
}
