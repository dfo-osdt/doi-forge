<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The search and filters on the Users index, which the account review CSV export
 * keeps (design.md §11.5, AC-02). Filters combine: each one narrows the list.
 */
#[MapName(SnakeCaseMapper::class)]
class UserFiltersData extends Data
{
    public function __construct(
        public string $search,
        public bool $administrator,
        public bool $deactivated,
        public bool $neverSignedIn,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            search: $request->string('search')->squish()->limit(100, '')->toString(),
            administrator: $request->boolean('administrator'),
            deactivated: $request->boolean('deactivated'),
            neverSignedIn: $request->boolean('never_signed_in'),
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
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id');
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
