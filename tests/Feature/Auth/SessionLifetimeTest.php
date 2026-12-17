<?php

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

/**
 * Signs in, leaves the session untouched for the given minutes, then opens the dashboard
 * with the session cookie. The guard and the in-memory session are cleared first, so the
 * request loads the User from the stored session, as a new process would.
 */
function returnToSessionAfter(TestCase $test, int $minutes): TestResponse
{
    $test->post(route('local.sign-in-as', User::factory()->create()));
    $sessionId = session()->getId();

    $test->travel($minutes)->minutes();
    Auth::forgetGuards();
    session()->flush();

    return $test->withCookie(config('session.cookie'), $sessionId)->get(route('dashboard'));
}

test('AC-12 expires the session after its lifetime', function (): void {
    $response = returnToSessionAfter($this, 121);

    $response->assertRedirect(route('login'));
});

test('a session returned to within its lifetime stays signed in', function (): void {
    $response = returnToSessionAfter($this, 119);

    $response->assertOk();
});
