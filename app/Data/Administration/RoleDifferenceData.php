<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Enums\RepositoryRole;
use App\Models\Repository;
use App\Models\User;
use App\Services\Roles\RoleAssignments;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One way a User's Roles differ from the default of Submitter on every Repository, so
 * unusual access stands out in the Account Review: Editor or Approver held, or Submitter
 * removed.
 */
#[MapName(SnakeCaseMapper::class)]
class RoleDifferenceData extends Data
{
    public function __construct(
        public string $dataciteRepositoryId,
        public RepositoryRole $role,
        /** False only for Submitter, when it was removed. */
        public bool $held,
    ) {}

    /**
     * The User's differences, in the order of the Repositories given.
     *
     * @param  Collection<int, Repository>  $repositories
     * @return list<self>
     */
    public static function forUser(User $user, Collection $repositories, RoleAssignments $assignments): array
    {
        $differences = [];

        foreach ($repositories as $repository) {
            $heldRoles = $assignments->rolesOn($repository, $user);

            foreach (RepositoryRole::cases() as $role) {
                $isHeld = in_array($role, $heldRoles, true);
                $isHeldByDefault = $role === RepositoryRole::Submitter;

                if ($isHeld !== $isHeldByDefault) {
                    $differences[] = new self($repository->datacite_repository_id, $role, $isHeld);
                }
            }
        }

        return $differences;
    }
}
