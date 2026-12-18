<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Models\User;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A User offered by local "Sign in as…" and "Switch to…". Only shared where the local
 * sign-in routes are registered, in the `local` and `testing` environments.
 */
#[MapName(SnakeCaseMapper::class)]
class LocalSignInUserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public bool $active,
        public bool $isAdministrator,
    ) {}

    public static function fromUser(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            active: $user->active,
            isAdministrator: $user->is_administrator,
        );
    }
}
