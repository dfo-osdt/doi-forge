<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\SignInEventType;
use App\Enums\SignInOutcome;
use App\Enums\SignInRefusalReason;
use App\Models\SignInEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Writes the sign-in log: who, when, from where, and the outcome and reason of every
 * sign-in, refusal and sign-out DOI Forge handles, so sign-in activity can be investigated.
 * Failed password attempts happen inside Entra and are only in Entra's logs.
 */
final readonly class SignInLog
{
    public function __construct(private Request $request) {}

    /**
     * Record a successful sign-in, and return when the User last signed in before it,
     * or null for their first sign-in, so they'd notice a sign-in that wasn't theirs.
     */
    public function signedIn(User $user): ?CarbonImmutable
    {
        $previousSignIn = $user->signInEvents()
            ->where('event', SignInEventType::SignIn)
            ->where('outcome', SignInOutcome::Succeeded)
            ->latest()
            ->latest('id')
            ->first();

        $this->record(SignInEventType::SignIn, SignInOutcome::Succeeded, user: $user);

        return $previousSignIn?->created_at;
    }

    /**
     * Record a refused or failed sign-in. The User and identity are given when DOI Forge
     * got far enough to know them.
     */
    public function refused(SignInRefusalReason $reason, ?User $user = null, ?ProviderIdentity $identity = null): void
    {
        $this->record(SignInEventType::Refusal, $reason->outcome(), $reason, $user, $identity);
    }

    public function signedOut(User $user): void
    {
        $this->record(SignInEventType::SignOut, SignInOutcome::Succeeded, user: $user);
    }

    /**
     * Record a sign-out by the idle timer after a period of inactivity.
     */
    public function idleSignedOut(User $user): void
    {
        $this->record(SignInEventType::IdleSignOut, SignInOutcome::Succeeded, user: $user);
    }

    private function record(
        SignInEventType $event,
        SignInOutcome $outcome,
        ?SignInRefusalReason $reason = null,
        ?User $user = null,
        ?ProviderIdentity $identity = null,
    ): void {
        SignInEvent::query()->create([
            'user_id' => $user?->id,
            'auth_provider' => $identity->provider ?? $user?->auth_provider,
            'auth_provider_id' => $identity->providerId ?? $user?->auth_provider_id,
            'event' => $event,
            'outcome' => $outcome,
            'reason' => $reason,
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
        ]);
    }
}
