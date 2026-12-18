<?php

use App\Services\Directory\Directory;
use App\Services\Directory\DirectoryUnavailable;
use App\Services\Directory\Graph\GetUserRequest;
use App\Services\Directory\Graph\SearchUsersRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\OAuth2\GetClientCredentialsTokenRequest;

/**
 * A Graph user as `$select` returns it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function graphUser(array $overrides = []): array
{
    return [
        'id' => '0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a',
        'displayName' => 'Jane Doe',
        'givenName' => 'Jane',
        'surname' => 'Doe',
        'mail' => 'jane.doe@example.org',
        'userPrincipalName' => 'jane.doe@example.org',
        'preferredLanguage' => 'fr-CA',
        'jobTitle' => 'Research Scientist',
        ...$overrides,
    ];
}

test('searching the directory gets an app token with client credentials', function (): void {
    $mockClient = fakeGraphDirectory([SearchUsersRequest::class => MockResponse::make(['value' => []])]);

    resolve(Directory::class)->search('jane');

    $tokenRequest = $mockClient->findResponseByRequest(GetClientCredentialsTokenRequest::class)->getPendingRequest();
    expect($tokenRequest->getUrl())->toBe('https://login.microsoftonline.com/'.INSTITUTION_TENANT_ID.'/oauth2/v2.0/token')
        ->and($tokenRequest->body()->all())->toBe([
            'grant_type' => 'client_credentials',
            'client_id' => 'doi-forge-client-id',
            'client_secret' => 'doi-forge-client-secret',
            'scope' => 'https://graph.microsoft.com/.default',
        ]);
});

test('searching the directory sends a Graph $search on name and email with no domain filter', function (): void {
    $mockClient = fakeGraphDirectory([SearchUsersRequest::class => MockResponse::make(['value' => [graphUser()]])]);

    $people = resolve(Directory::class)->search('jane');

    $searchRequest = $mockClient->findResponseByRequest(SearchUsersRequest::class)->getPendingRequest();
    expect($searchRequest->getUrl())->toBe('https://graph.microsoft.com/v1.0/users')
        ->and($searchRequest->headers()->get('Authorization'))->toBe('Bearer graph-app-token')
        ->and($searchRequest->headers()->get('ConsistencyLevel'))->toBe('eventual')
        ->and($searchRequest->query()->all())->toBe([
            '$search' => '"displayName:jane" OR "mail:jane"',
            '$select' => 'id,displayName,givenName,surname,mail,userPrincipalName,preferredLanguage,jobTitle',
            '$top' => 10,
        ]);
    expect($people)->toHaveCount(1)
        ->and($people[0])
        ->providerId->toBe('0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a')
        ->givenName->toBe('Jane')
        ->surname->toBe('Doe')
        ->email->toBe('jane.doe@example.org')
        ->preferredLanguage->toBe('fr-CA')
        ->jobTitle->toBe('Research Scientist');
});

test('SI-10 escapes directory search input', function (): void {
    $mockClient = fakeGraphDirectory([SearchUsersRequest::class => MockResponse::make(['value' => []])]);

    resolve(Directory::class)->search('x" OR "mail:a\\');

    $search = $mockClient->findResponseByRequest(SearchUsersRequest::class)->getPendingRequest()->query()->get('$search');
    expect($search)->toBe('"displayName:x\\" OR \\"mail:a\\\\" OR "mail:x\\" OR \\"mail:a\\\\"');
});

test('the Graph app token is reused for later searches', function (): void {
    $mockClient = fakeGraphDirectory([SearchUsersRequest::class => MockResponse::make(['value' => []])]);

    resolve(Directory::class)->search('jane');
    resolve(Directory::class)->search('john');

    $mockClient->assertSentCount(1, GetClientCredentialsTokenRequest::class);
    $mockClient->assertSentCount(2, SearchUsersRequest::class);
});

test('a directory person missing a name, mail or job title gets them from the display name and user principal name, or none', function (): void {
    fakeGraphDirectory([SearchUsersRequest::class => MockResponse::make(['value' => [
        graphUser(['givenName' => null, 'surname' => null, 'displayName' => 'Tremblay, Marie', 'mail' => null, 'userPrincipalName' => 'mtremblay@institution.example', 'jobTitle' => ' ']),
    ]])]);

    $person = resolve(Directory::class)->search('marie')[0];

    expect($person)
        ->givenName->toBe('Marie')
        ->surname->toBe('Tremblay')
        ->email->toBe('mtremblay@institution.example')
        ->jobTitle->toBeNull();
});

test('finding a directory person reads them by object ID', function (): void {
    $mockClient = fakeGraphDirectory([GetUserRequest::class => MockResponse::make(graphUser())]);

    $person = resolve(Directory::class)->find('0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a');

    expect($mockClient->findResponseByRequest(GetUserRequest::class)->getPendingRequest()->getUrl())
        ->toBe('https://graph.microsoft.com/v1.0/users/0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a')
        ->and($person->email)->toBe('jane.doe@example.org');
});

test('finding a person who is not in the directory gives null', function (): void {
    fakeGraphDirectory([GetUserRequest::class => MockResponse::make(['error' => ['code' => 'Request_ResourceNotFound']], 404)]);

    expect(resolve(Directory::class)->find('0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a'))->toBeNull();
});

test('a Graph failure makes the directory unavailable', function (array $responses): void {
    fakeGraphDirectory($responses);

    resolve(Directory::class)->search('jane');
})->with([
    'token refused' => [[GetClientCredentialsTokenRequest::class => MockResponse::make(['error' => 'invalid_client'], 401)]],
    'consent missing' => [[SearchUsersRequest::class => MockResponse::make(['error' => ['code' => 'Authorization_RequestDenied']], 403)]],
    'Graph down' => [[SearchUsersRequest::class => MockResponse::make('', 503)]],
])->throws(DirectoryUnavailable::class);
