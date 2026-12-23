<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Who may change a User's account in the Administration section. Only an active
 * Administrator may. They can change anyone's Roles, their own included, but never their
 * own Administrator access or deactivation, and never in a way that leaves DOI Forge
 * without an active Administrator. Changing Administrator access or deactivation to what
 * it already is is refused.
 */
class UserPolicy
{
    /**
     * Refuses every account action to anyone but an active Administrator. It never
     * grants: Administrator gives no abilities beyond these, and no approving rights.
     */
    public function before(User $actor): ?bool
    {
        return $actor->is_administrator && $actor->active ? null : false;
    }

    /**
     * Add a person from the directory who has never signed in.
     */
    public function addFromDirectory(User $actor): bool
    {
        return true;
    }

    public function grantAdministrator(User $actor, User $user): bool
    {
        return ! $user->is_administrator;
    }

    public function removeAdministrator(User $actor, User $user): bool
    {
        return $user->is_administrator
            && ! $actor->is($user)
            && ! $this->isLastActiveAdministrator($user);
    }

    public function deactivate(User $actor, User $user): bool
    {
        return $user->active
            && ! $actor->is($user)
            && ! $this->isLastActiveAdministrator($user);
    }

    public function reactivate(User $actor, User $user): bool
    {
        return ! $user->active;
    }

    /**
     * Grant and remove Roles on any Repository. An Administrator who makes themselves an
     * Approver is recorded like any other grant, and a Repository may be left without one.
     */
    public function changeRoles(User $actor, User $user): bool
    {
        return true;
    }

    /**
     * With the checks above, an acting Administrator is always another active
     * Administrator, so this holds by itself today. It stays so the rule survives a
     * change to them.
     */
    private function isLastActiveAdministrator(User $user): bool
    {
        return $user->is_administrator
            && $user->active
            && User::query()
                ->where('is_administrator', true)
                ->where('active', true)
                ->whereKeyNot($user->getKey())
                ->doesntExist();
    }
}
