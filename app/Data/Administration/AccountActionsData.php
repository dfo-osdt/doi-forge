<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Models\User;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The account actions an Administrator can take on a User, as UserPolicy decides them.
 * The User page offers only these; the server checks them again on every action.
 */
#[MapName(SnakeCaseMapper::class)]
class AccountActionsData extends Data
{
    public function __construct(
        public bool $grantAdministrator,
        public bool $removeAdministrator,
        public bool $deactivate,
        public bool $reactivate,
    ) {}

    public static function for(User $actor, User $user): self
    {
        return new self(
            grantAdministrator: $actor->can('grantAdministrator', $user),
            removeAdministrator: $actor->can('removeAdministrator', $user),
            deactivate: $actor->can('deactivate', $user),
            reactivate: $actor->can('reactivate', $user),
        );
    }
}
