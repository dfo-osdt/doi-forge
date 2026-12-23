<?php

namespace App\Http\Controllers\Administration;

use App\Enums\RepositoryRole;
use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Models\User;
use App\Services\Auth\AccountChanges;
use App\Services\Roles\RoleChange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Grants and removes a User's Roles on any Repositories, active or not, in one save.
 */
class RepositoryRolesController extends Controller
{
    public function __construct(private readonly AccountChanges $accountChanges) {}

    /**
     * Save the Roles the Administrator ticked and unticked. The request holds only those,
     * so saving a page opened earlier never undoes what another Administrator changed.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('changeRoles', $user);

        $validated = $request->validate([
            'changes' => ['present', 'array'],
            'changes.*.datacite_repository_id' => ['required', 'string', Rule::exists(Repository::class, 'datacite_repository_id')],
            'changes.*.role' => ['required', Rule::enum(RepositoryRole::class)],
            'changes.*.granted' => ['required', 'boolean'],
        ]);

        $repositories = Repository::query()
            ->whereIn('datacite_repository_id', array_column($validated['changes'], 'datacite_repository_id'))
            ->get();

        $this->accountChanges->changeRoles($user, array_map(fn (array $change): RoleChange => new RoleChange(
            repository: $repositories->sole('datacite_repository_id', $change['datacite_repository_id']),
            role: RepositoryRole::from($change['role']),
            isGranted: (bool) $change['granted'],
        ), $validated['changes']), $request->user());

        return to_route('administration.users.show', $user);
    }
}
