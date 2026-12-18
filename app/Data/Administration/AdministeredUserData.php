<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Models\User;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A User as an Administrator sees them on the User page: who they are and the access
 * an Administrator can change.
 */
#[MapName(SnakeCaseMapper::class)]
class AdministeredUserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public bool $isAdministrator,
        public bool $active,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            isAdministrator: $user->is_administrator,
            active: $user->active,
        );
    }
}
