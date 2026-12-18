<?php

namespace App\Http\Middleware;

use App\Enums\SignInRefusalReason;
use App\Models\User;
use App\Services\Auth\SignInLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a request from a session of a deactivated User, whatever session store
 * holds it (AC-03). Deactivation deletes database sessions; this catches the rest.
 */
class EnsureUserIsActive
{
    public function __construct(private readonly SignInLog $signInLog) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->active) {
            return $next($request);
        }

        $this->signInLog->refused(SignInRefusalReason::DeactivatedUser, $user);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->withErrors(['user' => __('auth.refused')]);
    }
}
