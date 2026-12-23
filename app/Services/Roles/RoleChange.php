<?php

declare(strict_types=1);

namespace App\Services\Roles;

use App\Enums\RepositoryRole;
use App\Models\Repository;

/**
 * One change an Administrator makes to a User's Roles: a Role to grant on a Repository,
 * or to remove from it.
 */
final readonly class RoleChange
{
    public function __construct(
        public Repository $repository,
        public RepositoryRole $role,
        public bool $isGranted,
    ) {}
}
