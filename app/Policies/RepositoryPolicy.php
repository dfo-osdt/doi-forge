<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Repository;
use App\Models\User;

/**
 * Who may manage Repositories in the Administration section: only an active
 * Administrator. Roles on a Repository give no say over the Repository itself.
 */
class RepositoryPolicy
{
    /**
     * Refuses every Repository action to anyone but an active Administrator.
     */
    public function before(User $actor): ?bool
    {
        return $actor->is_administrator && $actor->active ? null : false;
    }

    /**
     * Add a Repository from DataCite.
     */
    public function create(User $actor): bool
    {
        return true;
    }

    /**
     * Correct a Repository's names or replace its DataCite password.
     */
    public function update(User $actor, Repository $repository): bool
    {
        return true;
    }
}
