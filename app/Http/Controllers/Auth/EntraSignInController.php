<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SignInRefusalReason;
use App\Enums\SupportedLocale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\EntraIdentityProvider;
use App\Services\Auth\ProviderIdentity;
use App\Services\Auth\SignInLog;
use App\Services\Roles\DefaultRoles;
use Carbon\CarbonImmutable;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

/**
 * Sign-in through Microsoft Entra ID (ADR-0014). Every refusal shows the same generic
 * message, so it never reveals account details; the reason is recorded only in the
 * sign-in log.
 */
class EntraSignInController extends Controller
{
    public function __construct(
        private readonly EntraIdentityProvider $entra,
        private readonly SignInLog $signInLog,
        private readonly DefaultRoles $defaultRoles,
    ) {}

    /**
     * Send the person to Entra to sign in.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        return $this->entra->redirect();
    }

    /**
     * Sign in the person Entra sent back, or send them back to the sign-in page.
     */
    public function callback(Request $request): RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->intended(route('dashboard'));
        }

        if ($request->has('error')) {
            Log::notice('Entra returned an error at sign-in.', [
                'error' => $request->string('error')->toString(),
                'error_description' => $request->string('error_description')->toString(),
            ]);
            $this->signInLog->refused(SignInRefusalReason::EntraError);

            return $this->backToSignIn(__('auth.entra-error'));
        }

        try {
            $identity = $this->entra->identity();
        } catch (InvalidStateException) {
            $this->signInLog->refused(SignInRefusalReason::ExpiredState);

            return $this->backToSignIn(__('auth.expired'));
        } catch (GuzzleException $exception) {
            Log::warning('Entra token exchange or Graph call failed at sign-in.', ['exception' => $exception->getMessage()]);
            $this->signInLog->refused(SignInRefusalReason::EntraError);

            return $this->backToSignIn(__('auth.entra-error'));
        }

        if (! $this->isInstitutionTenant($identity->tenantId)) {
            return $this->refuse(SignInRefusalReason::WrongTenant, $identity);
        }

        if ($identity->isGuest && ! config('services.microsoft.allow_guests')) {
            return $this->refuse(SignInRefusalReason::GuestAccount, $identity);
        }

        $user = User::query()->firstOrNew([
            'auth_provider' => $identity->provider,
            'auth_provider_id' => $identity->providerId,
        ]);

        if ($user->exists && ! $user->active) {
            return $this->refuse(SignInRefusalReason::DeactivatedUser, $identity, $user);
        }

        $user->fill([
            'first_name' => $identity->givenName,
            'last_name' => $identity->surname,
            'email' => $identity->email,
            ...($user->exists ? [] : ['locale' => $this->newUserLocale($identity, $request)]),
        ]);

        try {
            DB::transaction(function () use ($user): void {
                $user->forceFill(['last_signed_in_at' => now()])->save();

                if ($user->wasRecentlyCreated) {
                    $this->defaultRoles->grantToNewUser($user);
                }
            });
        } catch (UniqueConstraintViolationException) {
            return $this->refuse(SignInRefusalReason::EmailHeldByAnotherUser, $identity, $user->exists ? $user : null);
        }

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        $previousSignInAt = $this->signInLog->signedIn($user);

        if ($previousSignInAt instanceof CarbonImmutable) {
            Inertia::flash('previousSignInAt', $previousSignInAt->toIso8601String());
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * A new User's language: the provider's preferred language if DOI Forge supports
     * it, otherwise the browser's, otherwise the app default.
     */
    private function newUserLocale(ProviderIdentity $identity, Request $request): SupportedLocale
    {
        $browserLocales = array_map(SupportedLocale::fromLanguageTag(...), $request->getLanguages());

        return SupportedLocale::fromLanguageTag($identity->preferredLanguage)
            ?? array_find($browserLocales, fn (?SupportedLocale $locale): bool => $locale instanceof SupportedLocale)
            ?? SupportedLocale::from(config('app.locale'));
    }

    /**
     * Whether the person belongs to the configured tenant. Fails closed: with no tenant
     * configured, or none in the ID token, nobody signs in.
     */
    private function isInstitutionTenant(?string $tenantId): bool
    {
        $institutionTenantId = config('services.microsoft.tenant');

        return is_string($institutionTenantId)
            && $institutionTenantId !== ''
            && $tenantId !== null
            && strcasecmp($tenantId, $institutionTenantId) === 0;
    }

    private function refuse(SignInRefusalReason $reason, ProviderIdentity $identity, ?User $user = null): RedirectResponse
    {
        $this->signInLog->refused($reason, $user, $identity);

        return $this->backToSignIn(__('auth.refused'));
    }

    private function backToSignIn(string $message): RedirectResponse
    {
        return to_route('login')->withErrors(['user' => $message]);
    }
}
