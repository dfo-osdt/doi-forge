<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SignInLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SignOutController extends Controller
{
    /**
     * End the User's DOI Forge session and show the sign-out confirmation page.
     */
    public function __invoke(Request $request, SignInLog $signInLog): RedirectResponse
    {
        $signInLog->signedOut($request->user());

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('signed-out');
    }
}
