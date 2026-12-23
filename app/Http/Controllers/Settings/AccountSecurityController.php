<?php

namespace App\Http\Controllers\Settings;

use App\Data\Auth\AccountAccessData;
use App\Data\Auth\RepositoryRolesData;
use App\Data\Auth\SignInEventData;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\PaginatedDataCollection;

class AccountSecurityController extends Controller
{
    /**
     * Show the signed-in User their own sign-in history, current access and Roles on each
     * Repository, so they notice a sign-in or an access change that wasn't theirs.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/AccountSecurity', [
            'signIns' => SignInEventData::collect(
                $user->signInEvents()->latest()->latest('id')->paginate(20),
                PaginatedDataCollection::class,
            ),
            'access' => AccountAccessData::fromUser($user),
            'repositoryRoles' => RepositoryRolesData::forUser($user),
        ]);
    }
}
