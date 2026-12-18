<?php

namespace App\Http\Controllers\Administration;

use App\Data\Administration\AccountActionsData;
use App\Data\Administration\AdministeredUserData;
use App\Data\Administration\UserSummaryData;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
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
     * Show a User and the account actions an Administrator can take on them.
     */
    public function show(Request $request, User $user): Response
    {
        return Inertia::render('administration/User', [
            'user' => AdministeredUserData::fromModel($user),
            'actions' => AccountActionsData::for($request->user(), $user),
            'isOwnAccount' => $request->user()->is($user),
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
