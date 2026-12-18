<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AccountChanges;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Deactivates and reactivates Users. Users are never deleted, because the accountability
 * chain of every DOI they acted on must keep pointing at a real User.
 */
class DeactivationController extends Controller
{
    public function __construct(private readonly AccountChanges $accountChanges) {}

    /**
     * Deactivate the User and end their open sessions, so their access stops at once.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        $this->accountChanges->deactivate($user, $request->user());

        return to_route('administration.users.show', $user);
    }

    /**
     * Reactivate the User, so they can sign in again.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('reactivate', $user);

        $this->accountChanges->reactivate($user, $request->user());

        return to_route('administration.users.show', $user);
    }
}
