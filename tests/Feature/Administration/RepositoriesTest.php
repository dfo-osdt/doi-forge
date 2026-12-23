<?php

use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Spatie\Activitylog\Models\Activity;
use VincentAuger\DataCiteSdk\Requests\Auth\CheckCredentials;
use VincentAuger\DataCiteSdk\Requests\Repositories\GetRepository;

test('the Repositories page lists each Repository with its names, Repository ID and Prefix', function (): void {
    Repository::factory()->create([
        'name_en' => 'Open Science Portal',
        'name_fr' => 'Portail de la science ouverte',
        'datacite_repository_id' => 'DFO.OSP',
        'datacite_prefix' => '10.80240',
    ]);

    $response = $this->actingAs(User::factory()->administrator()->create())->get(route('administration.repositories.index'));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('administration/Repositories')
        ->has('repositories', 1)
        ->where('repositories.0.name_en', 'Open Science Portal')
        ->where('repositories.0.name_fr', 'Portail de la science ouverte')
        ->where('repositories.0.datacite_repository_id', 'DFO.OSP')
        ->where('repositories.0.datacite_prefix', '10.80240'));
});

test('looking up a Repository ID shows its names and Prefixes from DataCite, in any case', function (): void {
    $mockClient = fakeDataCite([GetRepository::class => dataCiteRepositoryResponse(prefixes: ['10.80240', '10.80241'])]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->get(route('administration.repositories.create', ['repository_id' => 'dfo.osp']));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('administration/AddRepository')
        ->where('repositoryId', 'DFO.OSP')
        ->where('dataCiteRepository', [
            'repository_id' => 'DFO.OSP',
            'name' => 'Open Science Portal',
            'alternate_name' => 'Portail de la science ouverte',
            'prefixes' => ['10.80240', '10.80241'],
        ])
        ->where('refusal', null)
        ->where('existingRepository', null));
    $mockClient->assertSent(fn (Request $request): bool => $request->resolveEndpoint() === '/repositories/DFO.OSP');
});

test('the add page asks for a Repository ID without calling DataCite', function (): void {
    $mockClient = fakeDataCite([]);

    $response = $this->actingAs(User::factory()->administrator()->create())->get(route('administration.repositories.create'));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('administration/AddRepository')
        ->where('repositoryId', null)
        ->where('dataCiteRepository', null));
    $mockClient->assertNothingSent();
});

test('looking up a Repository DOI Forge can\'t add gives the reason', function (MockResponse $dataCiteResponse, string $refusal): void {
    fakeDataCite([GetRepository::class => $dataCiteResponse]);

    $response = $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']))
        ->get(route('administration.repositories.create', ['repository_id' => 'DFO.OSP']));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('dataCiteRepository', null)
        ->where('refusal', $refusal));
})->with([
    'not on DataCite' => [MockResponse::make(['errors' => [['status' => '404', 'title' => "The resource you are looking for doesn't exist."]]], 404), 'DataCite has no Repository with this ID. Check the ID in DataCite Fabrica.'],
    'inactive' => [dataCiteRepositoryResponse(['isActive' => false]), 'DataCite lists this Repository as inactive. Ask your DataCite Consortium Organization to reactivate it first.'],
    'an IGSN catalogue' => [dataCiteRepositoryResponse(['clientType' => 'igsnCatalog']), 'This is an IGSN catalogue or a RAiD registry. DOI Forge only adds Repositories and periodicals.'],
    'a RAiD registry' => [dataCiteRepositoryResponse(['clientType' => 'raidRegistry']), 'This is an IGSN catalogue or a RAiD registry. DOI Forge only adds Repositories and periodicals.'],
    'an unrecognized type' => [dataCiteRepositoryResponse(['clientType' => 'starChart']), "DataCite lists this Repository with a type DOI Forge doesn't recognize. DOI Forge only adds Repositories and periodicals."],
    'no Prefix' => [dataCiteRepositoryResponse(prefixes: []), 'DataCite lists no Prefix for this Repository. Ask your DataCite Consortium Organization to assign one first.'],
    'DataCite unavailable' => [MockResponse::make('', 503), "DataCite can't be reached right now, so nothing was saved. Try again later."],
]);

test('a periodical can be added', function (): void {
    fakeDataCite([GetRepository::class => dataCiteRepositoryResponse(['clientType' => 'periodical', 'alternateName' => null])]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->get(route('administration.repositories.create', ['repository_id' => 'DFO.OSP']));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('dataCiteRepository.repository_id', 'DFO.OSP')
        ->where('dataCiteRepository.alternate_name', null)
        ->where('refusal', null));
});

test('looking up a Repository ID already added links to it without calling DataCite', function (): void {
    $repository = Repository::factory()->create(['datacite_repository_id' => 'DFO.OSP']);
    $mockClient = fakeDataCite([]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->get(route('administration.repositories.create', ['repository_id' => 'dfo.osp']));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('existingRepository.id', $repository->id)
        ->where('existingRepository.datacite_repository_id', 'DFO.OSP')
        ->where('dataCiteRepository', null));
    $mockClient->assertNothingSent();
});

test('SI-10 rejects a Repository ID that isn\'t a DataCite symbol before calling DataCite', function (string $repositoryId): void {
    $mockClient = fakeDataCite([]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->get(route('administration.repositories.create', ['repository_id' => $repositoryId]));

    $response->assertSessionHasErrors(['repository_id']);
    $mockClient->assertNothingSent();
})->with([
    'a path' => ['../dois'],
    'spaces' => ['DFO OSP'],
    'too long' => [str_repeat('A', 101)],
]);

/**
 * What an Administrator submits to add DFO.OSP, as the add form sends it.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function repositoryForm(array $overrides = []): array
{
    return [
        'repository_id' => 'DFO.OSP',
        'prefix' => '10.80240',
        'name_en' => 'Open Science Portal',
        'name_fr' => 'Portail de la science ouverte',
        'password' => 'correct-horse-battery-staple',
        ...$overrides,
    ];
}

test('an Administrator adds a Repository with its Prefix, names and checked password', function (): void {
    $mockClient = fakeDataCite([
        GetRepository::class => dataCiteRepositoryResponse(prefixes: ['10.80240', '10.80241']),
        CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200),
    ]);
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);

    $response = $this->actingAs($administrator)->post(route('administration.repositories.store'), repositoryForm([
        'repository_id' => 'dfo.osp',
        'prefix' => '10.80241',
        'name_en' => 'DFO Open Science Portal',
        'name_fr' => 'Portail de la science ouverte du MPO',
    ]));

    $repository = Repository::query()->sole();
    $response->assertRedirect(route('administration.repositories.show', $repository));
    expect($repository)
        ->datacite_repository_id->toBe('DFO.OSP')
        ->datacite_prefix->toBe('10.80241')
        ->name_en->toBe('DFO Open Science Portal')
        ->name_fr->toBe('Portail de la science ouverte du MPO')
        ->datacite_password->toBe('correct-horse-battery-staple')
        ->active->toBeTrue();
    $mockClient->assertSent(CheckCredentials::class);
    $this->get(route('administration.repositories.show', $repository))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('administration/Repository')
            ->where('repository.datacite_repository_id', 'DFO.OSP')
            ->where('repository.added_by_name', 'Ada Lovelace'));
});

test('a Repository page is at its Repository ID, in any letter case', function (string $repositoryId): void {
    Repository::factory()->create(['datacite_repository_id' => 'DFO.OSP']);

    expect(route('administration.repositories.show', Repository::query()->sole()))
        ->toEndWith('/administration/repositories/DFO.OSP');
    $this->actingAs(User::factory()->administrator()->create())
        ->get("/administration/repositories/{$repositoryId}")
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('repository.datacite_repository_id', 'DFO.OSP'));
})->with(['DFO.OSP', 'dfo.osp']);

test('AU-12 records who added a Repository in the repository log', function (): void {
    fakeDataCite([
        GetRepository::class => dataCiteRepositoryResponse(),
        CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200),
    ]);
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)->post(route('administration.repositories.store'), repositoryForm());

    $activity = Activity::query()->sole();
    expect($activity->log_name)->toBe('repository')
        ->and($activity->event)->toBe('repository_added')
        ->and($activity->subject->is(Repository::query()->sole()))->toBeTrue()
        ->and($activity->causer->is($administrator))->toBeTrue();
});

test('a Repository\'s Repository ID and Prefix can\'t be changed once it is added', function (string $attribute): void {
    $repository = Repository::factory()->create(['datacite_repository_id' => 'DFO.OSP', 'datacite_prefix' => '10.80240']);

    expect(fn () => $repository->update([$attribute => 'CHANGED']))->toThrow(LogicException::class);
    expect($repository->refresh())
        ->datacite_repository_id->toBe('DFO.OSP')
        ->datacite_prefix->toBe('10.80240');
})->with(['datacite_repository_id', 'datacite_prefix']);

test('SC-28 the password is stored encrypted and never appears in a page, a response or the activity log', function (): void {
    fakeDataCite([
        GetRepository::class => dataCiteRepositoryResponse(),
        CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200),
    ]);
    $this->actingAs(User::factory()->administrator()->create());

    $storeResponse = $this->post(route('administration.repositories.store'), repositoryForm());

    $repository = Repository::query()->sole();
    $storedPassword = DB::table('repositories')->value('datacite_password');
    expect($storedPassword)->not->toContain('correct-horse-battery-staple')
        ->and(Crypt::decryptString($storedPassword))->toBe('correct-horse-battery-staple')
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('correct-horse-battery-staple')
        ->and($storeResponse->getContent())->not->toContain('correct-horse-battery-staple')
        ->and(json_encode($repository))->not->toContain('correct-horse-battery-staple');
    foreach ([route('administration.repositories.index'), route('administration.repositories.show', $repository)] as $url) {
        expect($this->get($url)->getContent())->not->toContain('correct-horse-battery-staple')
            ->and($this->get($url, ['X-Inertia' => 'true'])->getContent())->not->toContain('correct-horse-battery-staple');
    }
});

test('a password DataCite rejects, or can\'t check, is refused and nothing is stored', function (MockResponse $checkResponse, string $message): void {
    fakeDataCite([
        GetRepository::class => dataCiteRepositoryResponse(),
        CheckCredentials::class => $checkResponse,
    ]);
    $createUrl = route('administration.repositories.create', ['repository_id' => 'DFO.OSP']);

    $response = $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']))
        ->from($createUrl)
        ->post(route('administration.repositories.store'), repositoryForm());

    $response->assertRedirect($createUrl);
    $response->assertSessionHasErrors(['password' => $message]);
    expect(Repository::query()->count())->toBe(0)
        ->and(Activity::query()->count())->toBe(0);
})->with([
    'rejected' => [MockResponse::make(['errors' => [['status' => '400', 'title' => 'Wrong account ID or password.']]], 400), "DataCite didn't accept this password for DFO.OSP."],
    'DataCite unavailable' => [MockResponse::make('', 503), "DataCite can't be reached to check the password, so nothing was saved. Try again later."],
]);

test('only a Prefix DataCite lists for the Repository, and not one already taken, is accepted', function (array $form, array $prefixes, ?string $takenPrefix, string $message): void {
    if ($takenPrefix !== null) {
        Repository::factory()->create(['datacite_prefix' => $takenPrefix]);
    }
    $mockClient = fakeDataCite([GetRepository::class => dataCiteRepositoryResponse(prefixes: $prefixes)]);

    $response = $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']))
        ->post(route('administration.repositories.store'), repositoryForm($form));

    $response->assertSessionHasErrors(['prefix' => $message]);
    expect(Repository::query()->where('datacite_repository_id', 'DFO.OSP')->exists())->toBeFalse();
    $mockClient->assertNotSent(CheckCredentials::class);
})->with([
    'none picked' => [['prefix' => null], ['10.80240', '10.80241'], null, 'The prefix field is required.'],
    'not listed by DataCite' => [['prefix' => '10.99999'], ['10.80240', '10.80241'], null, "DataCite doesn't list this Prefix for DFO.OSP. Pick one of its Prefixes."],
    'taken by another Repository' => [['prefix' => '10.80240'], ['10.80240'], '10.80240', 'Another Repository in DOI Forge already uses this Prefix.'],
]);

test('both names and the password are required', function (string $field): void {
    $mockClient = fakeDataCite([]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->post(route('administration.repositories.store'), repositoryForm([$field => '']));

    $response->assertSessionHasErrors([$field]);
    expect(Repository::query()->count())->toBe(0);
    $mockClient->assertNothingSent();
})->with(['name_en', 'name_fr', 'password']);

test('saving a Repository DataCite now refuses gives the reason and stores nothing', function (): void {
    $mockClient = fakeDataCite([GetRepository::class => dataCiteRepositoryResponse(['isActive' => false])]);

    $response = $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']))
        ->post(route('administration.repositories.store'), repositoryForm());

    $response->assertSessionHasErrors(['repository_id' => 'DataCite lists this Repository as inactive. Ask your DataCite Consortium Organization to reactivate it first.']);
    expect(Repository::query()->count())->toBe(0);
    $mockClient->assertNotSent(CheckCredentials::class);
});

test('saving a Repository ID already added shows it instead of adding it again', function (): void {
    Repository::factory()->create(['datacite_repository_id' => 'DFO.OSP']);
    $mockClient = fakeDataCite([]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->post(route('administration.repositories.store'), repositoryForm(['repository_id' => 'dfo.osp']));

    $response->assertRedirect(route('administration.repositories.create', ['repository_id' => 'DFO.OSP']));
    expect(Repository::query()->count())->toBe(1)
        ->and(Activity::query()->count())->toBe(0);
    $mockClient->assertNothingSent();
});

test('DOI Forge uses DataCite\'s test API when DATACITE_BASE_URL is unset', function (): void {
    $configuredBaseUrl = Env::get('DATACITE_BASE_URL');
    unset($_ENV['DATACITE_BASE_URL'], $_SERVER['DATACITE_BASE_URL']);
    putenv('DATACITE_BASE_URL');

    try {
        expect((require config_path('datacite.php'))['base_url'])->toBe('https://api.test.datacite.org');
    } finally {
        if ($configuredBaseUrl !== null) {
            $_ENV['DATACITE_BASE_URL'] = $_SERVER['DATACITE_BASE_URL'] = $configuredBaseUrl;
            putenv("DATACITE_BASE_URL={$configuredBaseUrl}");
        }
    }
});

test('a User who is not an Administrator gets 403 on the Repositories pages', function (string $method, string $routeName): void {
    $repository = Repository::factory()->create();

    $response = $this->actingAs(User::factory()->create())
        ->{$method}(route($routeName, ['repository' => $repository]), ['repository_id' => 'DFO.OSP']);

    $response->assertForbidden();
    expect(Repository::query()->count())->toBe(1);
})->with([
    'index' => ['get', 'administration.repositories.index'],
    'add' => ['get', 'administration.repositories.create'],
    'save' => ['post', 'administration.repositories.store'],
    'show' => ['get', 'administration.repositories.show'],
]);
