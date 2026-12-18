<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\AuthProvider;
use GuzzleHttp\Exception\GuzzleException;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as OAuth2User;
use SocialiteProviders\Manager\OAuth2\User as SocialiteProvidersUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use UnexpectedValueException;

/**
 * The Microsoft Entra ID adapter (ADR-0014): sends people to Entra and turns the
 * Entra user it returns into a ProviderIdentity.
 */
class EntraIdentityProvider
{
    /**
     * Send the person to Entra to sign in. The driver's default scopes include
     * `openid`, which adds the ID token that carries the tenant ID.
     */
    public function redirect(): RedirectResponse
    {
        return $this->driver()->redirect();
    }

    /**
     * The person Entra sent back.
     *
     * @throws InvalidStateException when the OAuth state is missing, expired or does not
     *                               match, or the ID token fails validation
     * @throws GuzzleException when the token exchange or the Graph call fails
     */
    public function identity(): ProviderIdentity
    {
        $user = $this->driver()->user();

        if (! $user instanceof OAuth2User) {
            throw new UnexpectedValueException('The microsoft driver must return an OAuth 2 user.');
        }

        /** @var array<string, mixed> $graph */
        $graph = $user->getRaw();
        [$givenName, $surname] = EntraNames::fromGraph($graph);

        return new ProviderIdentity(
            provider: AuthProvider::Entra,
            providerId: (string) $user->getId(),
            givenName: $givenName,
            surname: $surname,
            email: $this->stringOrNull($graph['mail'] ?? null) ?? (string) $user->getEmail(),
            preferredLanguage: $this->stringOrNull($graph['preferredLanguage'] ?? null),
            tenantId: $this->tenantId($user),
            isGuest: ($graph['userType'] ?? null) !== 'Member',
        );
    }

    private function driver(): Provider
    {
        return Socialite::driver('microsoft');
    }

    /**
     * The `tid` claim of the ID token. The driver has already checked the token's
     * signature, issuer, audience and expiry while loading the user, and throws
     * InvalidStateException when any check fails (`validate_id_token` is on).
     */
    private function tenantId(OAuth2User $user): ?string
    {
        if (! $user instanceof SocialiteProvidersUser) {
            return null;
        }

        $idToken = $user->accessTokenResponseBody['id_token'] ?? null;

        if (! is_string($idToken) || substr_count($idToken, '.') !== 2) {
            return null;
        }

        $payload = base64_decode(strtr(explode('.', $idToken)[1], '-_', '+/'), true);
        $claims = $payload === false ? null : json_decode($payload, true);

        return is_array($claims) ? $this->stringOrNull($claims['tid'] ?? null) : null;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
