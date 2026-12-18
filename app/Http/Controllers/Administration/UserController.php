<?php

namespace App\Http\Controllers\Administration;

use App\Data\Administration\AccountActionsData;
use App\Data\Administration\AccountChangeData;
use App\Data\Administration\AdministeredUserData;
use App\Data\Administration\UserSummaryData;
use App\Data\Auth\SignInEventData;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelData\PaginatedDataCollection;

class UserController extends Controller
{
    /**
     * List Users by name, finding them by any part of their name or email.
     */
    public function index(Request $request): Response
    {
        $search = Str::of($request->string('search'))->squish()->limit(100, '')->toString();

        $users = User::query()
            ->when($search !== '', fn (Builder $query) => $this->search($query, $search))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('administration/Users', [
            'users' => UserSummaryData::collect($users, PaginatedDataCollection::class),
            'search' => $search,
        ]);
    }

    /**
     * Show a User, the account actions an Administrator can take on them, their sign-in
     * history with refusal reasons, and the changes made to their account.
     */
    public function show(Request $request, User $user): Response
    {
        return Inertia::render('administration/User', [
            'user' => AdministeredUserData::fromModel($user),
            'actions' => AccountActionsData::for($request->user(), $user),
            'isOwnAccount' => $request->user()->is($user),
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

    /**
     * Every word must appear in the User's first name, last name or email, so "Grace Hop"
     * finds Grace Hopper.
     *
     * @param  Builder<User>  $query
     */
    private function search(Builder $query, string $search): void
    {
        foreach (explode(' ', $search) as $word) {
            $query->where(fn (Builder $wordQuery) => $wordQuery
                ->whereLike('first_name', "%{$word}%")
                ->orWhereLike('last_name', "%{$word}%")
                ->orWhereLike('email', "%{$word}%"));
        }
    }
}
