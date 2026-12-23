<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Services\Repositories\DataCiteRepositories;
use App\Services\Repositories\DataCiteUnavailable;
use App\Services\Repositories\RepositoryChanges;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Replaces a Repository's DataCite password. DataCite checks the new password first: if
 * it rejects it or can't be reached, the current password stays in place.
 */
class RepositoryPasswordController extends Controller
{
    public function __construct(
        private readonly DataCiteRepositories $dataCiteRepositories,
        private readonly RepositoryChanges $repositoryChanges,
    ) {}

    /**
     * Replace the password once DataCite accepts it.
     */
    public function update(Request $request, Repository $repository): RedirectResponse
    {
        Gate::authorize('update', $repository);

        $validated = $request->validate([
            'password' => ['required', 'string', 'max:255'],
        ]);

        try {
            $isPasswordAccepted = $this->dataCiteRepositories->acceptsPassword($repository->datacite_repository_id, $validated['password']);
        } catch (DataCiteUnavailable $exception) {
            $exception->log();

            return back()->withErrors(['password' => __('administration.repositories.password-unchecked-kept')]);
        }

        if (! $isPasswordAccepted) {
            return back()->withErrors(['password' => __('administration.repositories.password-rejected', ['repository' => $repository->datacite_repository_id])]);
        }

        $this->repositoryChanges->replacePassword($repository, $validated['password'], $request->user());

        return to_route('administration.repositories.show', $repository);
    }
}
