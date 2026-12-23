<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Models\User;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A User's current access across all Repositories, as the Account security page shows it,
 * so they can spot an unexpected change. RepositoryRolesData holds their Roles.
 */
#[MapName(SnakeCaseMapper::class)]
class AccountAccessData extends Data
{
    public function __construct(
        public bool $isAdministrator,
    ) {}

    public static function fromUser(User $user): self
    {
        return new self(isAdministrator: $user->is_administrator);
    }
}
