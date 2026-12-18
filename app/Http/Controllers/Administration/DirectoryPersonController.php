<?php

namespace App\Http\Controllers\Administration;

use App\Data\Administration\DirectoryPersonData;
use App\Data\Administration\DirectorySearchResultData;
use App\Enums\AuthProvider;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AccountChanges;
use App\Services\Directory\Directory;
use App\Services\Directory\DirectoryPerson;
use App\Services\Directory\DirectoryUnavailable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * Finds people in the institution's directory and adds those who have never signed in
 * (ADR-0014). Adding creates the User straight away, with no
 * invitation or pending state.
 */
class DirectoryPersonController extends Controller
{
    public function __construct(
        private readonly Directory $directory,
        private readonly AccountChanges $accountChanges,
    ) {}

    /**
     * Search the directory by name or email, showing which people are already Users. A
     * search shorter than 3 characters is refused, so the directory can't be listed
     * wholesale.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        try {
            $people = $this->directory->search($validated['search']);
        } catch (DirectoryUnavailable $exception) {
            $this->logUnavailable($exception);

            return response()->json(['message' => __('administration.directory.unavailable')], 503);
        }

        $userIds = User::query()
            ->whereIn('auth_provider_id', array_map(fn (DirectoryPerson $person): string => $person->providerId, $people))
            ->where('auth_provider', AuthProvider::Entra)
            ->pluck('id', 'auth_provider_id');

        return response()->json(new DirectorySearchResultData(
            people: array_map(
                fn (DirectoryPerson $person): DirectoryPersonData => DirectoryPersonData::fromPerson($person, $userIds->get($person->providerId)),
                $people,
            ),
        ));
    }

    /**
     * Add the person as a User, recording who added them. The person is read
     * again from the directory, so their name and email come from it, not the form. A
     * person who is already a User is shown instead of being added twice.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('addFromDirectory', User::class);

        $validated = $request->validate([
            'provider_id' => ['required', 'string', 'uuid'],
        ]);

        $existingUser = User::query()
            ->where('auth_provider', AuthProvider::Entra)
            ->where('auth_provider_id', $validated['provider_id'])
            ->first();

        if ($existingUser instanceof User) {
            return to_route('administration.users.show', $existingUser);
        }

        try {
            $person = $this->directory->find($validated['provider_id']);
        } catch (DirectoryUnavailable $exception) {
            $this->logUnavailable($exception);

            return back()->withErrors(['provider_id' => __('administration.directory.unavailable')]);
        }

        if (! $person instanceof DirectoryPerson) {
            return back()->withErrors(['provider_id' => __('administration.directory.not-found')]);
        }

        try {
            $user = $this->accountChanges->addFromDirectory($person, $request->user());
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['provider_id' => __('administration.directory.email-held')]);
        }

        return to_route('administration.users.show', $user);
    }

    private function logUnavailable(DirectoryUnavailable $exception): void
    {
        Log::warning('The directory could not be reached.', ['exception' => $exception->getPrevious()?->getMessage()]);
    }
}
