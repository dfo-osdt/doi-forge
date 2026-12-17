<?php

use App\Enums\SignInEventType;
use App\Enums\SignInOutcome;
use App\Enums\SignInRefusalReason;
use App\Models\SignInEvent;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Foundation\Testing\TestCase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

const SIGN_IN_OBJECT_ID = '0f9d8c7b-6a5e-4d3c-2b1a-0f9e8d7c6b5a';

beforeEach(function (): void {
    configureEntraTenant();
    $this->travelTo('2026-12-17 09:30:00');
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Firefox/146.0');
});

/**
 * Arranges and makes one sign-in attempt, and returns the User the record should name.
 */
function attemptSignIn(TestCase $test, string $attempt): ?User
{
    $user = match ($attempt) {
        'Entra sign-in', 'local sign-in as' => User::factory()->create(['auth_provider_id' => SIGN_IN_OBJECT_ID]),
        'deactivated User', 'local sign-in as a deactivated User' => User::factory()->deactivated()->create(['auth_provider_id' => SIGN_IN_OBJECT_ID]),
        default => null,
    };

    match ($attempt) {
        'wrong tenant' => fakeEntraUser(tenantId: '11111111-2222-3333-4444-555555555555'),
        'guest account' => fakeEntraUser(['userType' => 'Guest']),
        'email held by another User' => [User::factory()->create(['email' => 'jane.doe@example.org']), fakeEntraUser()],
        'failed exchange with Entra' => Socialite::fake('microsoft', fn (): never => throw new ClientException(
            'invalid_grant',
            new GuzzleRequest('POST', 'https://login.microsoftonline.com/tenant/oauth2/v2.0/token'),
            new GuzzleResponse(400),
        )),
        'expired OAuth state' => Socialite::fake('microsoft', fn (): never => throw new InvalidStateException),
        default => fakeEntraUser(),
    };

    match ($attempt) {
        'local sign-in as', 'local sign-in as a deactivated User' => $test->post(route('local.sign-in-as', $user)),
        'Entra error' => $test->get(route('entra.callback', ['error' => 'access_denied'])),
        default => $test->get(route('entra.callback')),
    };

    return $attempt === 'first Entra sign-in' ? User::query()->sole() : $user;
}

test('AU-03 records each sign-in outcome with who, when, where and why', function (string $attempt, SignInEventType $eventType, SignInOutcome $outcome, ?SignInRefusalReason $reason, bool $isProviderIdKnown): void {
    $user = attemptSignIn($this, $attempt);

    expect(SignInEvent::query()->sole())
        ->user_id->toBe($user?->id)
        ->auth_provider_id->toBe($isProviderIdKnown ? SIGN_IN_OBJECT_ID : null)
        ->event->toBe($eventType)
        ->outcome->toBe($outcome)
        ->reason->toBe($reason)
        ->ip_address->toBe('203.0.113.7')
        ->user_agent->toBe('Mozilla/5.0 (Windows NT 10.0) Firefox/146.0')
        ->created_at->toDateTimeString()->toBe('2026-12-17 09:30:00');
})->with([
    'Entra sign-in' => ['Entra sign-in', SignInEventType::SignIn, SignInOutcome::Succeeded, null, true],
    'first Entra sign-in' => ['first Entra sign-in', SignInEventType::SignIn, SignInOutcome::Succeeded, null, true],
    'local sign-in as' => ['local sign-in as', SignInEventType::SignIn, SignInOutcome::Succeeded, null, true],
    'wrong tenant' => ['wrong tenant', SignInEventType::Refusal, SignInOutcome::Refused, SignInRefusalReason::WrongTenant, true],
    'guest account' => ['guest account', SignInEventType::Refusal, SignInOutcome::Refused, SignInRefusalReason::GuestAccount, true],
    'deactivated User' => ['deactivated User', SignInEventType::Refusal, SignInOutcome::Refused, SignInRefusalReason::DeactivatedUser, true],
    'local sign-in as a deactivated User' => ['local sign-in as a deactivated User', SignInEventType::Refusal, SignInOutcome::Refused, SignInRefusalReason::DeactivatedUser, true],
    'email held by another User' => ['email held by another User', SignInEventType::Refusal, SignInOutcome::Refused, SignInRefusalReason::EmailHeldByAnotherUser, true],
    'Entra error' => ['Entra error', SignInEventType::Refusal, SignInOutcome::Failed, SignInRefusalReason::EntraError, false],
    'failed exchange with Entra' => ['failed exchange with Entra', SignInEventType::Refusal, SignInOutcome::Failed, SignInRefusalReason::EntraError, false],
    'expired OAuth state' => ['expired OAuth state', SignInEventType::Refusal, SignInOutcome::Failed, SignInRefusalReason::ExpiredState, false],
]);

test('AU-02 records sign-outs', function (): void {
    $user = User::factory()->create(['auth_provider_id' => SIGN_IN_OBJECT_ID]);

    $this->actingAs($user)->post(route('logout'));

    expect(SignInEvent::query()->sole())
        ->user_id->toBe($user->id)
        ->auth_provider_id->toBe(SIGN_IN_OBJECT_ID)
        ->event->toBe(SignInEventType::SignOut)
        ->outcome->toBe(SignInOutcome::Succeeded)
        ->reason->toBeNull()
        ->ip_address->toBe('203.0.113.7')
        ->user_agent->toBe('Mozilla/5.0 (Windows NT 10.0) Firefox/146.0')
        ->created_at->toDateTimeString()->toBe('2026-12-17 09:30:00');
});

test('AU-02 records idle sign-outs as their own event', function (): void {
    $user = User::factory()->create(['auth_provider_id' => SIGN_IN_OBJECT_ID]);

    $this->actingAs($user)->post(route('logout'), ['idle' => true]);

    expect(SignInEvent::query()->sole())
        ->user_id->toBe($user->id)
        ->auth_provider_id->toBe(SIGN_IN_OBJECT_ID)
        ->event->toBe(SignInEventType::IdleSignOut)
        ->outcome->toBe(SignInOutcome::Succeeded)
        ->reason->toBeNull()
        ->ip_address->toBe('203.0.113.7')
        ->created_at->toDateTimeString()->toBe('2026-12-17 09:30:00');
});
