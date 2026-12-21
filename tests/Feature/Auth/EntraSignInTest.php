<?php

use App\Enums\AuthProvider;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

beforeEach(function (): void {
    configureEntraTenant();
});

test('a first sign-in creates the User from Entra and lands on the dashboard', function (): void {
    $this->travelTo('2026-12-17 09:30:00');
    fakeEntraUser();

    $response = $this->get(route('entra.callback'));

    $response->assertRedirect(route('dashboard'));
    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->auth_provider)->toBe(AuthProvider::Entra)
        ->and($user->auth_provider_id)->toBe('0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a')
        ->and($user->first_name)->toBe('Jane')
        ->and($user->last_name)->toBe('Doe')
        ->and($user->email)->toBe('jane.doe@example.org')
        ->and($user->last_signed_in_at->toDateTimeString())->toBe('2026-12-17 09:30:00');
});

test('AC-06 a new User is not an Administrator', function (): void {
    fakeEntraUser();

    $this->get(route('entra.callback'));

    expect(User::query()->sole()->is_administrator)->toBeFalse();
    $this->get(route('administration.users.index'))->assertForbidden();
});

test('signing in sends the User back to the page they were heading to', function (): void {
    fakeEntraUser();

    $response = $this
        ->withSession(['url.intended' => route('profile.edit')])
        ->get(route('entra.callback'));

    $response->assertRedirect(route('profile.edit'));
});

test('IA-02 identifies a User by provider ID, not email', function (): void {
    $user = User::factory()->create([
        'auth_provider_id' => '0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a',
        'first_name' => 'Jane',
        'last_name' => 'Smith',
        'email' => 'jane.smith@old.example.org',
    ]);
    User::factory()->create(['email' => 'jane.doe@example.org.invalid']);
    fakeEntraUser(['surname' => 'Doe', 'mail' => 'jane.doe@example.org']);

    $this->get(route('entra.callback'));

    $this->assertAuthenticatedAs($user);
    expect(User::query()->count())->toBe(2);
    expect($user->refresh())
        ->email->toBe('jane.doe@example.org')
        ->last_name->toBe('Doe');
});

test('a first sign-in splits the display name when Entra has no given name or surname', function (string $displayName, string $givenName, string $surname): void {
    fakeEntraUser(['displayName' => $displayName, 'givenName' => null, 'surname' => null]);

    $this->get(route('entra.callback'));

    expect(User::query()->sole())
        ->first_name->toBe($givenName)
        ->last_name->toBe($surname);
})->with([
    'given name first' => ['Jean-Luc Tremblay Roy', 'Jean-Luc', 'Tremblay Roy'],
    'surname first' => ['Tremblay, Marie', 'Marie', 'Tremblay'],
]);

test('IA-06 shows the same message for every refusal', function (string $refusal): void {
    match ($refusal) {
        'wrong tenant' => fakeEntraUser(tenantId: '11111111-2222-3333-4444-555555555555'),
        'guest' => fakeEntraUser(['userType' => 'Guest']),
        'deactivated' => User::factory()->deactivated()->create(['auth_provider_id' => fakeEntraUser()->getId()]),
    };

    $response = $this->get(route('entra.callback'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => "You can't sign in to DOI Forge. Contact support."]);
    $this->assertGuest();
})->with(['wrong tenant', 'guest', 'deactivated']);

test('IA-08 refuses another tenant', function (): void {
    fakeEntraUser(tenantId: '11111111-2222-3333-4444-555555555555');

    $response = $this->get(route('entra.callback'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

test('IA-08 refuses everyone when no tenant is configured', function (): void {
    config(['services.microsoft.tenant' => null]);
    $user = fakeEntraUser();
    $user->setAccessTokenResponseBody(['access_token' => 'graph-token']);

    $this->get(route('entra.callback'));

    $this->assertGuest();
});

test('IA-08 refuses guest accounts', function (): void {
    fakeEntraUser(['userType' => 'Guest', 'userPrincipalName' => 'jane_partner.example#EXT#@institution.example']);

    $response = $this->get(route('entra.callback'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

test('a guest account signs in when guests are allowed', function (): void {
    config(['services.microsoft.allow_guests' => true]);
    fakeEntraUser(['userType' => 'Guest']);

    $response = $this->get(route('entra.callback'));

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs(User::query()->sole());
});

test('a deactivated User is refused and keeps their stored details', function (): void {
    $user = User::factory()->deactivated()->neverSignedIn()->create([
        'auth_provider_id' => fakeEntraUser(['mail' => 'new@example.org'])->getId(),
        'email' => 'old@example.org',
    ]);

    $this->get(route('entra.callback'));

    $this->assertGuest();
    expect($user->refresh())
        ->email->toBe('old@example.org')
        ->last_signed_in_at->toBeNull();
});

test('SC-23 issues a new session ID at sign-in', function (): void {
    fakeEntraUser();
    $this->startSession();
    $guestSessionId = session()->getId();

    $this
        ->withCookie(config('session.cookie'), $guestSessionId)
        ->get(route('entra.callback'));

    $this->assertAuthenticated();
    expect(session()->getId())->not->toBe($guestSessionId);
});

test('SC-23 refuses an invalid OAuth state', function (): void {
    Socialite::fake('microsoft', fn (): never => throw new InvalidStateException);

    $response = $this->get(route('entra.callback', ['code' => 'authorization-code', 'state' => 'forged']));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => 'Your sign-in expired. Try again.']);
    $this->assertGuest();
});

test('a malformed OAuth state sends the person back to sign in without a server error', function (): void {
    $this->withSession(['state' => 'issued-before-the-session-expired']);

    $response = $this->get(route('entra.callback', ['code' => 'authorization-code', 'state' => ['not', 'a', 'string']]));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => 'Your sign-in expired. Try again.']);
});

test('an error returned by Entra sends the person back to sign in with a message', function (): void {
    fakeEntraUser();

    $response = $this->get(route('entra.callback', [
        'error' => 'access_denied',
        'error_description' => 'AADSTS50105: The signed in user is not assigned to a role for the application.',
    ]));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => "Microsoft couldn't sign you in. Try again."]);
    $this->assertGuest();
});

test('a failed exchange with Entra sends the person back to sign in with a message', function (): void {
    Socialite::fake('microsoft', fn (): never => throw new ClientException(
        'invalid_grant',
        new GuzzleRequest('POST', 'https://login.microsoftonline.com/tenant/oauth2/v2.0/token'),
        new GuzzleResponse(400),
    ));

    $response = $this->get(route('entra.callback', ['code' => 'already-used-code', 'state' => 'state']));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => "Microsoft couldn't sign you in. Try again."]);
    $this->assertGuest();
});

test('a User whose email changes only in letter case in Entra still signs in', function (): void {
    $user = User::factory()->create([
        'auth_provider_id' => '0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a',
        'email' => 'jane.doe@example.org',
    ]);
    fakeEntraUser(['mail' => 'Jane.Doe@example.org']);

    $this->get(route('entra.callback'));

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->email)->toBe('Jane.Doe@example.org');
});

test('a person whose email belongs to another User, in any letter case, is refused', function (string $existingEmail): void {
    $other = User::factory()->create(['email' => $existingEmail]);
    fakeEntraUser(['id' => 'a1b2c3d4-0000-4000-8000-000000000000', 'mail' => 'jane.doe@example.org']);

    $response = $this->get(route('entra.callback'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['user' => "You can't sign in to DOI Forge. Contact support."]);
    $this->assertGuest();
    expect(User::query()->count())->toBe(1)
        ->and($other->refresh()->auth_provider_id)->not->toBe('a1b2c3d4-0000-4000-8000-000000000000');
})->with([
    'same case' => ['jane.doe@example.org'],
    'different case' => ['Jane.Doe@example.org'],
]);

test('a User already signed in goes straight into the app', function (): void {
    $user = User::factory()->create();
    Socialite::fake('microsoft', fn (): never => throw new RuntimeException('Entra must not be called.'));

    $response = $this->actingAs($user)->get(route('entra.callback'));

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('a new User gets a supported language from Entra, then the browser, then the app default', function (?string $preferredLanguage, ?string $acceptLanguage, string $locale): void {
    config(['app.locale' => 'fr']);
    fakeEntraUser(['preferredLanguage' => $preferredLanguage]);

    $this->withHeaders(array_filter(['Accept-Language' => $acceptLanguage]))->get(route('entra.callback'));

    expect(User::query()->sole()->locale->value)->toBe($locale);
})->with([
    'Entra language' => ['en-CA', 'fr-CA,fr;q=0.9', 'en'],
    'browser language when Entra has none' => [null, 'de-DE,en-CA;q=0.8,fr;q=0.5', 'en'],
    'browser language when Entra has an unsupported one' => ['de-DE', 'en', 'en'],
    'app default' => ['de-DE', 'de-DE,es;q=0.8', 'fr'],
]);

test('an existing User keeps their language at sign-in', function (): void {
    User::factory()->create([
        'auth_provider_id' => fakeEntraUser(['preferredLanguage' => 'fr-CA'])->getId(),
        'locale' => 'en',
    ]);

    $this->get(route('entra.callback'));

    expect(User::query()->sole()->locale->value)->toBe('en');
});

test('the Microsoft button sends the person to Entra', function (): void {
    fakeEntraUser();

    $response = $this->get(route('entra.redirect'));

    $response->assertRedirect('https://socialite.fake/microsoft/authorize');
});

test('AC-07 rate limits the sign-in routes', function (string $routeName): void {
    Socialite::fake('microsoft', fn (): never => throw new InvalidStateException);

    foreach (range(1, 60) as $attempt) {
        $this->get(route($routeName))->assertRedirect();
    }

    $this->get(route($routeName))->assertTooManyRequests();
})->with(['entra.redirect', 'entra.callback']);
