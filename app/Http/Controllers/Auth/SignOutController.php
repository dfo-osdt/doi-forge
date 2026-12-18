<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SignInLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SignOutController extends Controller
{
    /**
     * End the User's DOI Forge session and show the sign-out confirmation page. The
     * User's Entra session is left alone, so signing out of DOI Forge doesn't sign them
     * out of Microsoft 365. The idle timer sends `idle` when it
     * signs the User out after inactivity, and the page then says so.
     */
    public function __invoke(Request $request, SignInLog $signInLog): RedirectResponse
    {
        $isIdle = $request->boolean('idle');

        if ($isIdle) {
            $signInLog->idleSignedOut($request->user());
        } else {
            $signInLog->signedOut($request->user());
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($isIdle) {
            Inertia::flash('idleSignOut', true);
        }

        return to_route('signed-out');
    }
}
