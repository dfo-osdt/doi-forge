<?php

namespace App\Http\Middleware;

use App\Data\Auth\AuthData;
use App\Data\Auth\IdleSignOutData;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => fn () => App::getLocale(),
            'auth' => AuthData::fromUser($request->user()),
            'idleSignOut' => $request->user() instanceof User ? IdleSignOutData::fromConfig() : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'localSignInUsers' => Route::has('local.sign-in-as') ? $this->localSignInUsers(...) : null,
        ];
    }

    /**
     * The Users offered by local "Sign in as…" and "Switch to…". Only shared where
     * the local sign-in routes are registered.
     *
     * @return list<array{id: int, name: string, email: string, active: bool, is_administrator: bool}>
     */
    private function localSignInUsers(): array
    {
        return User::query()
            ->orderBy('id')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'active' => $user->active,
                'is_administrator' => $user->is_administrator,
            ])
            ->all();
    }
}
