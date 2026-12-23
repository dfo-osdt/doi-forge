<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Services\Repositories\RepositoryChanges;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Corrects a Repository's English and French names. Only the names are read from the
 * request, so the Repository ID and Prefix can't be changed through it.
 */
class RepositoryNameController extends Controller
{
    /**
     * Both names are required, when a Repository is added and whenever they change.
     */
    public const array NAME_RULES = [
        'name_en' => ['required', 'string', 'max:255'],
        'name_fr' => ['required', 'string', 'max:255'],
    ];

    public function __construct(private readonly RepositoryChanges $repositoryChanges) {}

    /**
     * Save the corrected names.
     */
    public function update(Request $request, Repository $repository): RedirectResponse
    {
        Gate::authorize('update', $repository);

        $validated = $request->validate(self::NAME_RULES);

        $this->repositoryChanges->rename($repository, $validated['name_en'], $validated['name_fr'], $request->user());

        return to_route('administration.repositories.show', $repository);
    }
}
