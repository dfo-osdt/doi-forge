<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Enums\RepositoryRole;
use App\Models\User;
use App\Services\Roles\RoleAssignments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The search and filters on the Users index, which the account review CSV export
 * keeps. Filters combine: each one narrows the list.
 */
#[MapName(SnakeCaseMapper::class)]
class UserFiltersData extends Data
{
    public function __construct(
        public string $search,
        public bool $administrator,
        public bool $deactivated,
        public bool $neverSignedIn,
        /** Only Users who hold Editor or Approver on at least one Repository, active or not. */
        public bool $editorOrApprover,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            search: $request->string('search')->squish()->limit(100, '')->toString(),
            administrator: $request->boolean('administrator'),
            deactivated: $request->boolean('deactivated'),
            neverSignedIn: $request->boolean('never_signed_in'),
            editorOrApprover: $request->boolean('editor_or_approver'),
        );
    }

    /**
     * The Users these filters keep, by name, with who added them.
     *
     * @return Builder<User>
     */
    public function query(): Builder
    {
        return User::query()
            ->with('addedBy')
            ->when($this->search !== '', fn (Builder $query) => $this->search($query))
            ->when($this->administrator, fn (Builder $query) => $query->where('is_administrator', true))
            ->when($this->deactivated, fn (Builder $query) => $query->where('active', false))
            ->when($this->neverSignedIn, fn (Builder $query) => $query->whereNull('last_signed_in_at'))
            ->when($this->editorOrApprover, fn (Builder $query) => $query->whereIn('id', $this->editorAndApproverIds()))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id');
    }

    /**
     * A subquery on the assignments themselves, because Spatie's `role` scope covers one
     * Repository at a time.
     */
    private function editorAndApproverIds(): QueryBuilder
    {
        return RoleAssignments::query()
            ->whereIn('roles.name', [RepositoryRole::Editor, RepositoryRole::Approver])
            ->select('model_has_roles.model_id');
    }

    /**
     * Every word must appear in the User's first name, last name or email, so "Grace Hop"
     * finds Grace Hopper.
     *
     * @param  Builder<User>  $query
     */
    private function search(Builder $query): void
    {
        foreach (explode(' ', $this->search) as $word) {
            $query->where(fn (Builder $wordQuery) => $wordQuery
                ->whereLike('first_name', "%{$word}%")
                ->orWhereLike('last_name', "%{$word}%")
                ->orWhereLike('email', "%{$word}%"));
        }
    }
}
