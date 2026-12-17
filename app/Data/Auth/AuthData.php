<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * The shared `auth` prop: who is signed in, or null for a guest.
 */
class AuthData extends Data
{
    public function __construct(
        public ?UserData $user,
    ) {}

    public static function fromUser(?User $user): self
    {
        return new self(
            user: $user instanceof User ? UserData::from($user) : null,
        );
    }
}
