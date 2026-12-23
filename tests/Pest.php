<?php

declare(strict_types=1);

use App\Models\Repository;
use App\Models\User;
use App\Services\Directory\Directory;
use App\Services\Directory\Graph\GraphConnector;
use App\Services\Directory\GraphDirectory;
use App\Services\Repositories\DataCiteRepositories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Laravel\Socialite\Facades\Socialite;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\OAuth2\GetClientCredentialsTokenRequest;
use SocialiteProviders\Manager\OAuth2\User as SocialiteUser;
use Tests\TestCase;
use VincentAuger\DataCiteSdk\DataCite;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Browser');

/*
| Browser tests always load the built assets, as CI does, so a running `pnpm run dev`
| (and the Vue DevTools it injects) never changes what they check.
*/
pest()->beforeEach(function (): void {
    Vite::useHotFile(storage_path('framework/testing/browser-tests-never-hot'));
})->in('Browser');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', fn () => $this->toBe(1));

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

const INSTITUTION_TENANT_ID = '6b1f4e2a-0c3d-4e5f-8a9b-1c2d3e4f5a6b';

/**
 * The names of the Roles the User holds on the Repository, in alphabetical order.
 *
 * @return list<string>
 */
function rolesOn(Repository $repository, User $user): array
{
    return runOnAnotherTeam($repository, $user, fn (): array => $user->getRoleNames()->sort()->values()->all());
}

/**
 * Configures Entra sign-in for the institution's tenant, with guest accounts refused.
 */
function configureEntraTenant(): void
{
    config([
        'services.microsoft.tenant' => INSTITUTION_TENANT_ID,
        'services.microsoft.allow_guests' => false,
    ]);
}

/**
 * Binds the Graph directory, with its Graph connector answered by a Saloon MockClient
 * instead of Microsoft, and returns the mock to assert the requests sent.
 *
 * @param  array<class-string, MockResponse>  $responses
 */
function fakeGraphDirectory(array $responses): MockClient
{
    $mockClient = new MockClient([
        GetClientCredentialsTokenRequest::class => MockResponse::make(['token_type' => 'Bearer', 'expires_in' => 3599, 'access_token' => 'graph-app-token']),
        ...$responses,
    ]);
    $connector = new GraphConnector(INSTITUTION_TENANT_ID, 'doi-forge-client-id', 'doi-forge-client-secret');
    $connector->withMockClient($mockClient);

    app()->instance(Directory::class, new GraphDirectory($connector));

    return $mockClient;
}

/**
 * Binds the DataCite Repositories lookup, with its SDK connector answered by a Saloon
 * MockClient instead of DataCite, and returns the mock to assert the requests sent.
 *
 * @param  array<class-string, MockResponse>  $responses
 */
function fakeDataCite(array $responses): MockClient
{
    $mockClient = new MockClient($responses);
    $connector = new DataCite(baseUrl: 'https://api.test.datacite.org');
    $connector->withMockClient($mockClient);

    app()->instance(DataCiteRepositories::class, new DataCiteRepositories($connector));

    return $mockClient;
}

/**
 * DataCite's public API answer for a Repository, shaped like its recorded answer for
 * `GET /repositories/{id}`: an active repository with one Prefix unless told otherwise.
 *
 * @param  array<string, mixed>  $attributes
 * @param  list<string>  $prefixes
 */
function dataCiteRepositoryResponse(array $attributes = [], array $prefixes = ['10.80240']): MockResponse
{
    $attributes = [
        'name' => 'Forge Repository',
        'symbol' => 'FORGE.REPO',
        're3data' => null,
        'alternateName' => 'Dépôt Forge',
        'clientType' => 'repository',
        'domains' => '*',
        'url' => null,
        'created' => '2024-03-07T13:43:39.000Z',
        'updated' => '2026-09-29T12:32:23.000Z',
        'isActive' => true,
        ...$attributes,
    ];

    return MockResponse::make([
        'data' => [
            'id' => strtolower((string) $attributes['symbol']),
            'type' => 'repositories',
            'attributes' => $attributes,
            'relationships' => [
                'provider' => ['data' => ['id' => 'dfo', 'type' => 'providers']],
                'prefixes' => ['data' => array_map(fn (string $prefix): array => ['id' => $prefix, 'type' => 'prefixes'], $prefixes)],
            ],
        ],
        'meta' => ['doiCount' => 12, 'prefixCount' => count($prefixes)],
    ]);
}

/**
 * Fakes the Socialite `microsoft` driver returning an Entra user as the provider builds it:
 * the Graph `/me` response as raw data, and an ID token holding the tenant ID.
 *
 * @param  array<string, mixed>  $graph
 */
function fakeEntraUser(array $graph = [], string $tenantId = INSTITUTION_TENANT_ID): SocialiteUser
{
    $graph = [
        'id' => '0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a',
        'displayName' => 'Jane Doe',
        'givenName' => 'Jane',
        'surname' => 'Doe',
        'mail' => 'jane.doe@example.org',
        'userPrincipalName' => 'jane.doe@example.org',
        'preferredLanguage' => null,
        'userType' => 'Member',
        ...$graph,
    ];

    $unsignedIdToken = implode('.', [
        base64_encode('{"alg":"none"}'),
        rtrim(strtr(base64_encode((string) json_encode(['tid' => $tenantId, 'oid' => $graph['id']])), '+/', '-_'), '='),
        '',
    ]);

    $user = (new SocialiteUser)->setRaw($graph)->map([
        'id' => $graph['id'],
        'name' => $graph['displayName'],
        'email' => $graph['userPrincipalName'],
        'mail' => $graph['mail'],
    ]);
    $user->setAccessTokenResponseBody(['access_token' => 'graph-token', 'id_token' => $unsignedIdToken]);

    Socialite::fake('microsoft', $user);

    return $user;
}
