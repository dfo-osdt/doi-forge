<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AccountChanges;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Grants and removes Administrator. Administrator gives no approving rights, so
 * administering DOI Forge and approving DOIs stay separate duties.
 */
class AdministratorController extends Controller
{
    public function __construct(private readonly AccountChanges $accountChanges) {}

    /**
     * Make the User an Administrator.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('grantAdministrator', $user);

        $this->accountChanges->grantAdministrator($user, $request->user());

        return to_route('administration.users.show', $user);
    }

    /**
     * Remove the User's Administrator access.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('removeAdministrator', $user);

        $this->accountChanges->removeAdministrator($user, $request->user());

        return to_route('administration.users.show', $user);
    }
}
