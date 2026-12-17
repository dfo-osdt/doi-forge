<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SignInRefusalReason;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\SignInLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/**
 * Passwordless sign-in for development and tests. Its routes are registered only in
 * the `local` and `testing` environments (routes/local.php).
 */
class LocalSignInController extends Controller
{
    public function __construct(private readonly SignInLog $signInLog) {}

    /**
     * Sign in as the chosen User from the sign-in page.
     */
    public function signInAs(Request $request, User $user): RedirectResponse
    {
        return $this->signIn($request, $user);
    }

    /**
     * Change the signed-in User without signing out first.
     */
    public function switchTo(Request $request, User $user): RedirectResponse
    {
        return $this->signIn($request, $user);
    }

    private function signIn(Request $request, User $user): RedirectResponse
    {
        if (! $user->active) {
            $this->signInLog->refused(SignInRefusalReason::DeactivatedUser, $user);

            return back()->withErrors(['user' => __('auth.refused')]);
        }

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        $user->forceFill(['last_signed_in_at' => now()])->save();

        $previousSignInAt = $this->signInLog->signedIn($user);

        if ($previousSignInAt instanceof CarbonImmutable) {
            Inertia::flash('previousSignInAt', $previousSignInAt->toIso8601String());
        }

        return to_route('dashboard');
    }
}
