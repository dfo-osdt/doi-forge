<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\AccountEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Changes a User's account and records each change, with who made it, in the `account`
 * activity log (design.md §11.5, AU-10, AU-12). Who may make a change is decided by
 * UserPolicy before these are called.
 */
final readonly class AccountChanges
{
    /**
     * Make the User an Administrator. The causer is null when the change is made on the
     * server with `users:make-administrator`.
     */
    public function grantAdministrator(User $user, ?User $causer): void
    {
        $this->change($user, ['is_administrator' => true], AccountEvent::AdministratorGranted, $causer);
    }

    public function removeAdministrator(User $user, User $causer): void
    {
        $this->change($user, ['is_administrator' => false], AccountEvent::AdministratorRemoved, $causer);
    }

    /**
     * Deactivate the User and end their open sessions (AC-03). A session the session
     * store can't list is signed out at its next request by EnsureUserIsActive.
     */
    public function deactivate(User $user, User $causer): void
    {
        $this->change($user, ['active' => false], AccountEvent::UserDeactivated, $causer);

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }

    public function reactivate(User $user, User $causer): void
    {
        $this->change($user, ['active' => true], AccountEvent::UserReactivated, $causer);
    }

    /**
     * @param  array<string, bool>  $attributes
     */
    private function change(User $user, array $attributes, AccountEvent $event, ?User $causer): void
    {
        DB::transaction(function () use ($user, $attributes, $event, $causer): void {
            $user->forceFill($attributes)->save();

            activity('account')
                ->performedOn($user)
                ->causedBy($causer)
                ->event($event->value)
                ->log($event->value);
        });
    }
}
