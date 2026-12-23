<?php

use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Saloon\Http\Faking\MockResponse;
use Spatie\Activitylog\Models\Activity;
use VincentAuger\DataCiteSdk\Requests\Auth\CheckCredentials;

test('the edit page shows the Repository\'s names, Repository ID and Prefix', function (): void {
    $repository = Repository::factory()->create([
        'name_en' => 'Forge Repository',
        'name_fr' => 'Dépôt Forge',
        'datacite_repository_id' => 'FORGE.REPO',
        'datacite_prefix' => '10.80240',
    ]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->get(route('administration.repositories.edit', $repository));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('administration/EditRepository')
        ->where('repository.name_en', 'Forge Repository')
        ->where('repository.name_fr', 'Dépôt Forge')
        ->where('repository.datacite_repository_id', 'FORGE.REPO')
        ->where('repository.datacite_prefix', '10.80240'));
});

test('an Administrator corrects a Repository\'s names, and the log keeps the old and new names', function (): void {
    $repository = Repository::factory()->create(['name_en' => 'Forge Repository', 'name_fr' => 'Dépôt Forge']);
    $administrator = User::factory()->administrator()->create();

    $response = $this->actingAs($administrator)->put(route('administration.repositories.names.update', $repository), [
        'name_en' => 'Forge Research Repository',
        'name_fr' => 'Dépôt de recherche Forge',
    ]);

    $response->assertRedirect(route('administration.repositories.show', $repository));
    expect($repository->refresh())
        ->name_en->toBe('Forge Research Repository')
        ->name_fr->toBe('Dépôt de recherche Forge');
    $activity = Activity::query()->sole();
    expect($activity->log_name)->toBe('repository')
        ->and($activity->event)->toBe('repository_renamed')
        ->and($activity->subject->is($repository))->toBeTrue()
        ->and($activity->causer->is($administrator))->toBeTrue()
        ->and($activity->properties->toArray())->toBe([
            'old' => ['name_en' => 'Forge Repository', 'name_fr' => 'Dépôt Forge'],
            'attributes' => ['name_en' => 'Forge Research Repository', 'name_fr' => 'Dépôt de recherche Forge'],
        ]);
});

test('saving the same names changes nothing and logs nothing', function (): void {
    $repository = Repository::factory()->create(['name_en' => 'Forge Repository', 'name_fr' => 'Dépôt Forge']);

    $this->actingAs(User::factory()->administrator()->create())->put(route('administration.repositories.names.update', $repository), [
        'name_en' => 'Forge Repository',
        'name_fr' => 'Dépôt Forge',
    ])->assertRedirect(route('administration.repositories.show', $repository));

    expect(Activity::query()->count())->toBe(0);
});

test('both names stay required', function (string $field): void {
    $repository = Repository::factory()->create(['name_en' => 'Forge Repository', 'name_fr' => 'Dépôt Forge']);

    $response = $this->actingAs(User::factory()->administrator()->create())->put(route('administration.repositories.names.update', $repository), [
        'name_en' => 'Forge Research Repository',
        'name_fr' => 'Dépôt de recherche Forge',
        $field => '',
    ]);

    $response->assertSessionHasErrors($field);
    expect($repository->refresh())
        ->name_en->toBe('Forge Repository')
        ->name_fr->toBe('Dépôt Forge')
        ->and(Activity::query()->count())->toBe(0);
})->with(['name_en', 'name_fr']);

test('a crafted request can\'t change the Repository ID, the Prefix or anything else the form doesn\'t edit', function (string $routeName): void {
    fakeDataCite([CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200)]);
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.REPO', 'datacite_prefix' => '10.80240']);

    $this->actingAs(User::factory()->administrator()->create())->put(route($routeName, $repository), [
        'name_en' => 'Forge Research Repository',
        'name_fr' => 'Dépôt de recherche Forge',
        'password' => 'new-password',
        'datacite_repository_id' => 'FORGE.OTHER',
        'datacite_prefix' => '10.80999',
        'active' => false,
    ])->assertRedirect(route('administration.repositories.show', $repository));

    expect($repository->refresh())
        ->datacite_repository_id->toBe('FORGE.REPO')
        ->datacite_prefix->toBe('10.80240')
        ->active->toBeTrue();
})->with([
    'names' => ['administration.repositories.names.update'],
    'password' => ['administration.repositories.password.update'],
]);

test('AU-12 an Administrator replaces the password once DataCite accepts it, and the log records who without the password', function (): void {
    $mockClient = fakeDataCite([CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200)]);
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.REPO', 'datacite_password' => 'old-password']);
    $administrator = User::factory()->administrator()->create();

    $response = $this->actingAs($administrator)->put(route('administration.repositories.password.update', $repository), [
        'password' => 'new-correct-horse-battery-staple',
    ]);

    $response->assertRedirect(route('administration.repositories.show', $repository));
    expect($repository->refresh()->datacite_password)->toBe('new-correct-horse-battery-staple');
    $mockClient->assertSent(CheckCredentials::class);
    $activity = Activity::query()->sole();
    expect($activity->log_name)->toBe('repository')
        ->and($activity->event)->toBe('repository_credentials_changed')
        ->and($activity->subject->is($repository))->toBeTrue()
        ->and($activity->causer->is($administrator))->toBeTrue()
        ->and(json_encode($activity->toArray()))->not->toContain('new-correct-horse-battery-staple')
        ->not->toContain('old-password');
});

test('a password DataCite rejects, or can\'t check, leaves the current password in place', function (MockResponse $checkResponse, string $message): void {
    fakeDataCite([CheckCredentials::class => $checkResponse]);
    $repository = Repository::factory()->create(['datacite_repository_id' => 'FORGE.REPO', 'datacite_password' => 'old-password']);
    $editUrl = route('administration.repositories.edit', $repository);

    $response = $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']))
        ->from($editUrl)
        ->put(route('administration.repositories.password.update', $repository), ['password' => 'new-password']);

    $response->assertRedirect($editUrl);
    $response->assertSessionHasErrors(['password' => $message]);
    expect($repository->refresh()->datacite_password)->toBe('old-password')
        ->and(Activity::query()->count())->toBe(0);
})->with([
    'rejected' => [MockResponse::make(['errors' => [['status' => '400', 'title' => 'Wrong account ID or password.']]], 400), "DataCite didn't accept this password for FORGE.REPO."],
    'DataCite unavailable' => [MockResponse::make('', 503), "DataCite can't be reached to check the password, so the current one stays in place. Try again later."],
]);

test('a missing name or password is reported in the Administrator\'s language, naming the field', function (string $locale, string $routeName, string $field, string $message): void {
    fakeDataCite([]);
    $repository = Repository::factory()->create();

    $this->actingAs(User::factory()->administrator()->create(['locale' => $locale]))
        ->put(route($routeName, $repository), ['name_en' => 'Forge Repository', 'name_fr' => 'Dépôt Forge', $field => ''])
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'English password' => ['en', 'administration.repositories.password.update', 'password', 'The DataCite password field is required.'],
    'French password' => ['fr', 'administration.repositories.password.update', 'password', 'Le champ mot de passe DataCite est obligatoire.'],
    'French name' => ['fr', 'administration.repositories.names.update', 'name_fr', 'Le champ nom français est obligatoire.'],
]);

test('a new password is required', function (): void {
    $mockClient = fakeDataCite([]);
    $repository = Repository::factory()->create(['datacite_password' => 'old-password']);

    $this->actingAs(User::factory()->administrator()->create())
        ->put(route('administration.repositories.password.update', $repository), ['password' => ''])
        ->assertSessionHasErrors('password');

    expect($repository->refresh()->datacite_password)->toBe('old-password');
    $mockClient->assertNothingSent();
});

test('the Repository page shows when and by whom the password was last set', function (): void {
    fakeDataCite([CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200)]);
    $repository = Repository::factory()->create();
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $this->travelTo('2026-12-22 15:00:00');

    $this->actingAs($administrator)->put(route('administration.repositories.password.update', $repository), ['password' => 'new-password']);

    $this->get(route('administration.repositories.show', $repository))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('repository.password_set_at', '2026-12-22T15:00:00+00:00')
            ->where('repository.password_set_by_name', 'Ada Lovelace'));
});

test('until it is replaced, the password was last set when the Repository was added', function (): void {
    $this->travelTo('2026-12-01 09:30:00');
    $repository = Repository::factory()->create();

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('administration.repositories.show', $repository))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('repository.password_set_at', '2026-12-01T09:30:00+00:00')
            ->where('repository.password_set_by_name', null));
});

test('SC-28 a replaced password is stored encrypted and never appears in a page, a response or the activity log', function (): void {
    fakeDataCite([CheckCredentials::class => MockResponse::make(['access_token' => 'redacted'], 200)]);
    $repository = Repository::factory()->create();
    $this->actingAs(User::factory()->administrator()->create());

    $updateResponse = $this->put(route('administration.repositories.password.update', $repository), ['password' => 'new-correct-horse-battery-staple']);

    $storedPassword = DB::table('repositories')->value('datacite_password');
    expect($storedPassword)->not->toContain('new-correct-horse-battery-staple')
        ->and(Crypt::decryptString($storedPassword))->toBe('new-correct-horse-battery-staple')
        ->and(json_encode(Activity::query()->get()->toArray()))->not->toContain('new-correct-horse-battery-staple')
        ->and($updateResponse->getContent())->not->toContain('new-correct-horse-battery-staple');
    foreach ([route('administration.repositories.show', $repository), route('administration.repositories.edit', $repository)] as $url) {
        expect($this->get($url)->getContent())->not->toContain('new-correct-horse-battery-staple')
            ->and($this->get($url, ['X-Inertia' => 'true'])->getContent())->not->toContain('new-correct-horse-battery-staple');
    }
});

test('a User who is not an Administrator is refused the edit page and both changes', function (string $method, string $routeName): void {
    $mockClient = fakeDataCite([]);
    $repository = Repository::factory()->create(['name_en' => 'Forge Repository', 'datacite_password' => 'old-password']);

    $response = $this->actingAs(User::factory()->create())
        ->{$method}(route($routeName, $repository), ['name_en' => 'Changed', 'name_fr' => 'Changé', 'password' => 'new-password']);

    $response->assertForbidden();
    expect($repository->refresh())
        ->name_en->toBe('Forge Repository')
        ->datacite_password->toBe('old-password')
        ->and(Activity::query()->count())->toBe(0);
    $mockClient->assertNothingSent();
})->with([
    'edit page' => ['get', 'administration.repositories.edit'],
    'names' => ['put', 'administration.repositories.names.update'],
    'password' => ['put', 'administration.repositories.password.update'],
]);
