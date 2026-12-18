<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Models\User;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One row of the Users index in the Administration section. The account review columns
 * are added with the account review (design.md §11.5).
 */
#[MapName(SnakeCaseMapper::class)]
class UserSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(id: $user->id, name: $user->name, email: $user->email);
    }
}
