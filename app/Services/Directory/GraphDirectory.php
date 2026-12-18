<?php

declare(strict_types=1);

namespace App\Services\Directory;

use App\Enums\AuthProvider;
use App\Services\Auth\EntraNames;
use App\Services\Directory\Graph\GetUserRequest;
use App\Services\Directory\Graph\GraphConnector;
use App\Services\Directory\Graph\SearchUsersRequest;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;
use JsonException;
use Saloon\Exceptions\SaloonException;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The institution's Entra directory, read through Microsoft Graph (design.md §11.2).
 */
final readonly class GraphDirectory implements Directory
{
    /**
     * The cache key of DOI Forge's own Graph access token.
     */
    public const string TOKEN_CACHE_KEY = 'directory.graph-access-token';

    public function __construct(private GraphConnector $graph) {}

    public function search(string $search): array
    {
        /** @var list<array<string, mixed>> $users */
        $users = $this->send(new SearchUsersRequest($search))->json('value', []);

        return array_map($this->person(...), $users);
    }

    public function find(string $providerId): ?DirectoryPerson
    {
        $response = $this->send(new GetUserRequest($providerId), allowNotFound: true);

        if ($response->status() === 404) {
            return null;
        }

        /** @var array<string, mixed> $user */
        $user = $response->json();

        return $this->person($user);
    }

    /**
     * Send the request as DOI Forge, turning every failure into DirectoryUnavailable.
     */
    private function send(Request $request, bool $allowNotFound = false): Response
    {
        try {
            $this->graph->authenticate(new TokenAuthenticator($this->accessToken()));

            $response = $this->graph->send($request);

            if ($allowNotFound && $response->status() === 404) {
                return $response;
            }

            return $response->throw();
        } catch (SaloonException|JsonException $exception) {
            throw new DirectoryUnavailable('Microsoft Graph could not be reached or refused the request.', previous: $exception);
        }
    }

    /**
     * DOI Forge's Graph access token, reused until five minutes before it expires.
     */
    private function accessToken(): string
    {
        $cachedToken = Cache::get(self::TOKEN_CACHE_KEY);

        if (is_string($cachedToken)) {
            return $cachedToken;
        }

        $token = $this->graph->getAccessToken();
        $expiresAt = $token->getExpiresAt();

        if ($expiresAt instanceof DateTimeImmutable) {
            Cache::put(self::TOKEN_CACHE_KEY, $token->getAccessToken(), CarbonImmutable::instance($expiresAt)->subMinutes(5));
        }

        return $token->getAccessToken();
    }

    /**
     * @param  array<string, mixed>  $user
     */
    private function person(array $user): DirectoryPerson
    {
        [$givenName, $surname] = EntraNames::fromGraph($user);
        $mail = $user['mail'] ?? null;

        return new DirectoryPerson(
            provider: AuthProvider::Entra,
            providerId: (string) $user['id'],
            givenName: $givenName,
            surname: $surname,
            email: is_string($mail) && $mail !== '' ? $mail : (string) ($user['userPrincipalName'] ?? ''),
            preferredLanguage: is_string($user['preferredLanguage'] ?? null) ? $user['preferredLanguage'] : null,
            jobTitle: is_string($user['jobTitle'] ?? null) && trim($user['jobTitle']) !== '' ? trim($user['jobTitle']) : null,
        );
    }
}
