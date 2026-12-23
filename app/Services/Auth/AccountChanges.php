<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\AccountEvent;
use App\Enums\SupportedLocale;
use App\Models\User;
use App\Services\Directory\DirectoryPerson;
use App\Services\Roles\DefaultRoles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Changes a User's account and records each change, with who made it, in the `account`
 * activity log. Who may make a change is decided by
 * UserPolicy before these are called.
 */
final readonly class AccountChanges
{
    public function __construct(private DefaultRoles $defaultRoles) {}

    /**
     * Create the User for a person from the directory who has never signed in, with
     * their provider ID so their first sign-in matches this User (ADR-0014), and give
     * them their default Roles. Their language is their directory language when DOI Forge
     * supports it, otherwise the configured fallback locale: `app.locale` is the adding
     * Administrator's language during the request (SetLocale).
     *
     * @throws UniqueConstraintViolationException when another User holds their email
     */
    public function addFromDirectory(DirectoryPerson $person, User $causer): User
    {
        return DB::transaction(function () use ($person, $causer): User {
            $user = new User([
                'auth_provider' => $person->provider,
                'auth_provider_id' => $person->providerId,
                'first_name' => $person->givenName,
                'last_name' => $person->surname,
                'email' => $person->email,
                'locale' => SupportedLocale::fromLanguageTag($person->preferredLanguage) ?? SupportedLocale::from(config('app.fallback_locale')),
            ]);
            $user->addedBy()->associate($causer)->save();
            $this->defaultRoles->grantToNewUser($user);

            $this->log($user, AccountEvent::AddedFromDirectory, $causer);

            return $user;
        });
    }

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
     * Deactivate the User and end their open sessions, so their access stops at once.
     * A session the session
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

            $this->log($user, $event, $causer);
        });
    }

    private function log(User $user, AccountEvent $event, ?User $causer): void
    {
        activity('account')
            ->performedOn($user)
            ->causedBy($causer)
            ->event($event->value)
            ->log($event->value);
    }
}
