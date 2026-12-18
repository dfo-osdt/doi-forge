<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a sign-in did not let the person in. It is recorded in the sign-in log only: the
 * person sees a generic message, so a refusal never reveals account details.
 */
enum SignInRefusalReason: string
{
    case WrongTenant = 'wrong_tenant';
    case GuestAccount = 'guest_account';
    case DeactivatedUser = 'deactivated_user';
    case EmailHeldByAnotherUser = 'email_held_by_another_user';
    case EntraError = 'entra_error';
    case ExpiredState = 'expired_state';

    /**
     * Refused by DOI Forge's own rules, or failed before DOI Forge knew who the person was.
     */
    public function outcome(): SignInOutcome
    {
        return match ($this) {
            self::EntraError, self::ExpiredState => SignInOutcome::Failed,
            default => SignInOutcome::Refused,
        };
    }
}
