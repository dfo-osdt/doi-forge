<?php

namespace App\Http\Controllers\Administration;

use App\Data\Administration\AdministeredRepositoryData;
use App\Data\Administration\RepositorySummaryData;
use App\Data\Administration\RoleHolderData;
use App\Enums\RepositoryRole;
use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Services\Repositories\DataCiteRepositories;
use App\Services\Repositories\DataCiteUnavailable;
use App\Services\Repositories\RepositoryChanges;
use App\Services\Repositories\RepositoryRefused;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The DataCite Repositories DOI Forge governs. An Administrator adds one by its DataCite
 * Repository ID: DOI Forge looks it up on DataCite's public API, the Administrator picks
 * its Prefix, checks its names and enters its password, and DataCite checks the password
 * before anything is saved.
 */
class RepositoryController extends Controller
{
    /**
     * DataCite symbols are letters, digits, dots and hyphens, such as `FORGE.REPO`.
     */
    private const array REPOSITORY_ID_RULES = ['string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9.\-]*$/'];

    public function __construct(
        private readonly DataCiteRepositories $dataCiteRepositories,
        private readonly RepositoryChanges $repositoryChanges,
    ) {}

    /**
     * List every Repository by its Repository ID.
     */
    public function index(): Response
    {
        return Inertia::render('administration/Repositories', [
            'repositories' => RepositorySummaryData::collect(
                Repository::query()->orderBy('datacite_repository_id')->get(),
            ),
        ]);
    }

    /**
     * The add form. With a Repository ID, it shows what DataCite lists for it to complete,
     * the reason DOI Forge refuses it, or the Repository it already is.
     */
    public function create(Request $request): Response
    {
        $validated = $request->validate([
            'repository_id' => ['nullable', ...self::REPOSITORY_ID_RULES],
        ]);
        $repositoryId = isset($validated['repository_id']) ? mb_strtoupper($validated['repository_id']) : null;

        $existingRepository = $repositoryId === null ? null : $this->findExisting($repositoryId);
        $dataCiteRepository = null;
        $refusal = null;

        if ($repositoryId !== null && ! $existingRepository instanceof Repository) {
            try {
                $dataCiteRepository = $this->dataCiteRepositories->find($repositoryId);
            } catch (RepositoryRefused $exception) {
                $refusal = $exception->reason->message();
            } catch (DataCiteUnavailable $exception) {
                $exception->log();
                $refusal = __('administration.repositories.unavailable');
            }
        }

        return Inertia::render('administration/AddRepository', [
            'repositoryId' => $repositoryId,
            'dataCiteRepository' => $dataCiteRepository,
            'refusal' => $refusal,
            'existingRepository' => $existingRepository instanceof Repository ? RepositorySummaryData::fromModel($existingRepository) : null,
        ]);
    }

    /**
     * Add the Repository. It is read again from DataCite, so only a Prefix DataCite lists
     * is accepted, and the password is stored only once DataCite has accepted it.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Repository::class);

        $validated = $request->validate([
            'repository_id' => ['required', ...self::REPOSITORY_ID_RULES],
            'prefix' => ['required', 'string', 'max:100'],
            ...RepositoryNameController::NAME_RULES,
            'password' => ['required', 'string', 'max:255'],
        ]);
        $repositoryId = mb_strtoupper($validated['repository_id']);

        if ($this->findExisting($repositoryId) instanceof Repository) {
            return to_route('administration.repositories.create', ['repository_id' => $repositoryId]);
        }

        try {
            $dataCiteRepository = $this->dataCiteRepositories->find($repositoryId);
        } catch (RepositoryRefused $exception) {
            return back()->withErrors(['repository_id' => $exception->reason->message()]);
        } catch (DataCiteUnavailable $exception) {
            $exception->log();

            return back()->withErrors(['repository_id' => __('administration.repositories.unavailable')]);
        }

        $request->validate([
            'prefix' => [
                Rule::in($dataCiteRepository->prefixes),
                Rule::unique(Repository::class, 'datacite_prefix'),
            ],
        ], [
            'prefix.in' => __('administration.repositories.prefix-not-listed', ['repository' => $dataCiteRepository->repositoryId]),
            'prefix.unique' => __('administration.repositories.prefix-taken'),
        ]);

        try {
            $isPasswordAccepted = $this->dataCiteRepositories->acceptsPassword($dataCiteRepository->repositoryId, $validated['password']);
        } catch (DataCiteUnavailable $exception) {
            $exception->log();

            return back()->withErrors(['password' => __('administration.repositories.password-unchecked')]);
        }

        if (! $isPasswordAccepted) {
            return back()->withErrors(['password' => __('administration.repositories.password-rejected', ['repository' => $dataCiteRepository->repositoryId])]);
        }

        try {
            $repository = $this->repositoryChanges->add(
                $dataCiteRepository,
                $validated['prefix'],
                $validated['name_en'],
                $validated['name_fr'],
                $validated['password'],
                $request->user(),
            );
        } catch (UniqueConstraintViolationException) {
            $isAddedMeanwhile = Repository::query()->where('datacite_repository_id', $repositoryId)->exists();

            return $isAddedMeanwhile
                ? to_route('administration.repositories.create', ['repository_id' => $repositoryId])
                : back()->withErrors(['prefix' => __('administration.repositories.prefix-taken')]);
        }

        return to_route('administration.repositories.show', $repository);
    }

    /**
     * Show a Repository, who added it, and its Editors and Approvers. Submitters aren't
     * listed, because nearly every User is one.
     */
    public function show(Repository $repository): Response
    {
        return Inertia::render('administration/Repository', [
            'repository' => AdministeredRepositoryData::fromModel($repository),
            'editors' => RoleHolderData::forRepository($repository, RepositoryRole::Editor),
            'approvers' => RoleHolderData::forRepository($repository, RepositoryRole::Approver),
        ]);
    }

    /**
     * The edit page: a form for the names and a separate one for the password, so a
     * name correction never needs the password or DataCite.
     */
    public function edit(Repository $repository): Response
    {
        Gate::authorize('update', $repository);

        return Inertia::render('administration/EditRepository', [
            'repository' => AdministeredRepositoryData::fromModel($repository),
        ]);
    }

    private function findExisting(string $repositoryId): ?Repository
    {
        return Repository::query()->where('datacite_repository_id', $repositoryId)->first();
    }
}
