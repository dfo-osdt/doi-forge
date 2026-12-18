<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Enums\SupportedLocale;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The signed-in User as pages see them. Only what the browser needs is listed, so a
 * new column on the User never reaches the browser unless it is added here.
 */
#[MapName(SnakeCaseMapper::class)]
class UserData extends Data
{
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastName,
        public string $email,
        public SupportedLocale $locale,
        public bool $isAdministrator,
    ) {}
}
