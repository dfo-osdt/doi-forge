<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Passwordless sign-in for development and tests. Its routes are registered only in
 * the `local` and `testing` environments (routes/local.php).
 */
class LocalSignInController extends Controller
{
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
            return back()->withErrors(['user' => __('auth.refused')]);
        }

        Auth::guard('web')->login($user);

        $request->session()->regenerate();

        $user->forceFill(['last_signed_in_at' => now()])->save();

        return to_route('dashboard');
    }
}
