<?php

namespace App\Http\Controllers\Administration;

use App\Data\Administration\AccountActionsData;
use App\Data\Administration\AccountChangeData;
use App\Data\Administration\AdministeredUserData;
use App\Data\Administration\UserFiltersData;
use App\Data\Administration\UserSummaryData;
use App\Data\Auth\RepositoryRolesData;
use App\Data\Auth\SignInEventData;
use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Models\User;
use App\Services\Roles\RoleAssignments;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelData\PaginatedDataCollection;

class UserController extends Controller
{
    /**
     * List Users by name for the account review, finding them by any part of their
     * name or email and filtering by their access and whether they've signed in. Each is
     * listed with how their Roles differ from the default.
     */
    public function index(Request $request): Response
    {
        $filters = UserFiltersData::fromRequest($request);
        $users = $filters->query()->paginate(20)->withQueryString();
        $assignments = RoleAssignments::of($users->getCollection());
        $repositories = Repository::query()
            ->orderBy('datacite_repository_id')
            ->get(['id', 'datacite_repository_id']);

        return Inertia::render('administration/Users', [
            'users' => UserSummaryData::collect(
                $users->through(fn (User $user): UserSummaryData => UserSummaryData::fromModel($user, $repositories, $assignments)),
                PaginatedDataCollection::class,
            ),
            'filters' => $filters,
        ]);
    }

    /**
     * Show a User, the account actions an Administrator can take on them, their Roles on
     * each Repository, their sign-in history with refusal reasons, and the changes made
     * to their account.
     */
    public function show(Request $request, User $user): Response
    {
        return Inertia::render('administration/User', [
            'user' => AdministeredUserData::fromModel($user),
            'actions' => AccountActionsData::for($request->user(), $user),
            'isOwnAccount' => $request->user()->is($user),
            'repositoryRoles' => RepositoryRolesData::forUser($user),
            'signIns' => SignInEventData::collect(
                $user->signInEvents()->latest()->latest('id')->paginate(20),
                PaginatedDataCollection::class,
            )->include('reason'),
            'accountChanges' => AccountChangeData::collect(
                Activity::query()
                    ->inLog('account')
                    ->forSubject($user)
                    ->with('causer')
                    ->latest()
                    ->latest('id')
                    ->get(),
            ),
        ]);
    }
}
