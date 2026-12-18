<?php

use App\Enums\AccountEvent;
use App\Enums\AuthProvider;
use App\Models\User;
use App\Services\Directory\Graph\GetUserRequest;
use App\Services\Directory\Graph\SearchUsersRequest;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;
use Saloon\Http\Faking\MockResponse;
use Spatie\Activitylog\Models\Activity;

/*
| People in the fake directory bound in `testing` (FakeDirectory).
*/
const NADIA_NEWCOMER_ID = '00000000-0000-4000-8000-000000000101';
const OLIVIA_ORDINARY_ID = '00000000-0000-4000-8000-000000000004';

test('a directory search shows which people are already Users', function (): void {
    $administrator = User::factory()->administrator()->create();
    $olivia = User::factory()->create(['auth_provider_id' => OLIVIA_ORDINARY_ID]);

    $response = $this->actingAs($administrator)->getJson(route('administration.directory.people.index', ['search' => 'ordinary']));

    $response->assertOk();
    $response->assertExactJson(['people' => [
        ['provider_id' => OLIVIA_ORDINARY_ID, 'name' => 'Olivia Ordinary', 'email' => 'olivia.ordinary@example.com', 'job_title' => 'Biologist', 'user_id' => $olivia->id],
        ['provider_id' => '00000000-0000-4000-8000-000000000005', 'name' => 'Omar Ordinary', 'email' => 'omar.ordinary@example.com', 'job_title' => 'Océanographe', 'user_id' => null],
    ]]);
});

test('SI-10 rejects short directory searches', function (string $search): void {
    $mockClient = fakeGraphDirectory([]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->getJson(route('administration.directory.people.index', ['search' => $search]));

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['search']);
    $mockClient->assertNothingSent();
})->with([
    'empty' => [''],
    'two characters' => ['ab'],
    'two characters with spaces' => ['  ab  '],
]);

test('a Graph failure during a directory search gives a clear message, not an error page', function (): void {
    fakeGraphDirectory([SearchUsersRequest::class => MockResponse::make(['error' => ['code' => 'Authorization_RequestDenied']], 403)]);

    $response = $this->actingAs(User::factory()->administrator()->create(['locale' => 'en']))
        ->getJson(route('administration.directory.people.index', ['search' => 'jane']));

    $response->assertServiceUnavailable();
    $response->assertExactJson(['message' => "The directory can't be searched right now. Try again later."]);
});

test('AU-12 records who added a User from the directory', function (): void {
    $administrator = User::factory()->administrator()->create();
    $this->travelTo('2026-12-18 10:15:00');

    $response = $this->actingAs($administrator)->post(route('administration.directory.people.store'), ['provider_id' => NADIA_NEWCOMER_ID]);

    $user = User::query()->where('auth_provider_id', NADIA_NEWCOMER_ID)->sole();
    $response->assertRedirect(route('administration.users.show', $user));
    expect($user)
        ->auth_provider->toBe(AuthProvider::Entra)
        ->first_name->toBe('Nadia')
        ->last_name->toBe('Newcomer')
        ->email->toBe('nadia.newcomer@example.com')
        ->last_signed_in_at->toBeNull()
        ->and($user->addedBy->is($administrator))->toBeTrue()
        ->and($user->created_at->toDateTimeString())->toBe('2026-12-18 10:15:00');
    $activity = Activity::query()->sole();
    expect($activity->log_name)->toBe('account')
        ->and($activity->event)->toBe(AccountEvent::AddedFromDirectory->value)
        ->and($activity->subject->is($user))->toBeTrue()
        ->and($activity->causer->is($administrator))->toBeTrue();
});

test('a User added from the directory shows who added them on the Users index and their account changes', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $this->actingAs($administrator)->post(route('administration.directory.people.store'), ['provider_id' => NADIA_NEWCOMER_ID]);
    $user = User::query()->where('auth_provider_id', NADIA_NEWCOMER_ID)->sole();

    $this->get(route('administration.users.index', ['search' => 'Nadia']))
        ->assertInertia(fn (Assert $page): Assert => $page->where('users.data.0.added_by_name', 'Ada Lovelace'));
    $this->get(route('administration.users.show', $user))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('accountChanges.0.event', 'added_from_directory')
            ->where('accountChanges.0.causer_name', 'Ada Lovelace'));
});

test('a User added from the directory gets their directory language, or the fallback locale', function (string $providerId, string $locale): void {
    config(['app.fallback_locale' => 'en']);

    $this->actingAs(User::factory()->administrator()->create(['locale' => 'fr']))
        ->post(route('administration.directory.people.store'), ['provider_id' => $providerId]);

    expect(User::query()->where('auth_provider_id', $providerId)->sole()->locale->value)->toBe($locale);
})->with([
    'French in the directory' => ['00000000-0000-4000-8000-000000000103', 'fr'],
    'no language in the directory' => ['00000000-0000-4000-8000-000000000102', 'en'],
]);

test('a User added from the directory is matched at their first sign-in', function (): void {
    configureEntraTenant();
    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('administration.directory.people.store'), ['provider_id' => NADIA_NEWCOMER_ID]);
    $addedUser = User::query()->where('auth_provider_id', NADIA_NEWCOMER_ID)->sole();
    Auth::logout();
    fakeEntraUser(['id' => NADIA_NEWCOMER_ID, 'givenName' => 'Nadia', 'surname' => 'Newcomer', 'mail' => 'nadia.newcomer@example.org']);

    $this->get(route('entra.callback'));

    $this->assertAuthenticatedAs($addedUser);
    expect(User::query()->where('auth_provider_id', NADIA_NEWCOMER_ID)->count())->toBe(1)
        ->and($addedUser->refresh()->email)->toBe('nadia.newcomer@example.org')
        ->and($addedUser->last_signed_in_at)->not->toBeNull();
});

test('adding a person who is already a User shows their page without adding them again', function (): void {
    $olivia = User::factory()->create(['auth_provider_id' => OLIVIA_ORDINARY_ID]);

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->post(route('administration.directory.people.store'), ['provider_id' => OLIVIA_ORDINARY_ID]);

    $response->assertRedirect(route('administration.users.show', $olivia));
    expect(User::query()->count())->toBe(2)
        ->and(Activity::query()->count())->toBe(0);
});

test('adding a person is refused with a message when they can\'t be added', function (array $graphResponses, ?string $existingEmail, string $message): void {
    $mockClient = fakeGraphDirectory($graphResponses);
    if ($existingEmail !== null) {
        User::factory()->create(['email' => $existingEmail]);
    }
    $administrator = User::factory()->administrator()->create(['locale' => 'en']);

    $response = $this->actingAs($administrator)
        ->from(route('administration.users.index'))
        ->post(route('administration.directory.people.store'), ['provider_id' => NADIA_NEWCOMER_ID]);

    $response->assertRedirect(route('administration.users.index'));
    $response->assertSessionHasErrors(['provider_id' => $message]);
    expect(User::query()->where('auth_provider_id', NADIA_NEWCOMER_ID)->exists())->toBeFalse()
        ->and(Activity::query()->count())->toBe(0);
    $mockClient->assertSent(GetUserRequest::class);
})->with([
    'not in the directory' => [[GetUserRequest::class => MockResponse::make(['error' => ['code' => 'Request_ResourceNotFound']], 404)], null, "This person isn't in the directory any more."],
    'Graph unavailable' => [[GetUserRequest::class => MockResponse::make('', 503)], null, "The directory can't be searched right now. Try again later."],
    'email held by another User' => [[GetUserRequest::class => MockResponse::make(['id' => NADIA_NEWCOMER_ID, 'givenName' => 'Nadia', 'surname' => 'Newcomer', 'mail' => 'nadia@example.org'])], 'nadia@example.org', "This person's email address belongs to another User, so they can't be added."],
]);

test('adding a person needs a directory object ID', function (mixed $providerId): void {
    $response = $this->actingAs(User::factory()->administrator()->create())
        ->post(route('administration.directory.people.store'), ['provider_id' => $providerId]);

    $response->assertSessionHasErrors(['provider_id']);
    expect(User::query()->count())->toBe(1);
})->with([
    'missing' => [null],
    'not an object ID' => ['../me'],
]);

test('a User who is not an Administrator gets 403 on the directory', function (string $method, string $routeName): void {
    $response = $this->actingAs(User::factory()->create())
        ->{$method}(route($routeName), ['search' => 'nadia', 'provider_id' => NADIA_NEWCOMER_ID]);

    $response->assertForbidden();
    expect(User::query()->count())->toBe(1);
})->with([
    'search' => ['getJson', 'administration.directory.people.index'],
    'add' => ['postJson', 'administration.directory.people.store'],
]);
