<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Enums\AuthProvider;
use App\Enums\SupportedLocale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * A User as an Administrator sees them on the User page: who they are in the directory,
 * and the access an Administrator can change.
 */
#[MapName(SnakeCaseMapper::class)]
class AdministeredUserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public AuthProvider $authProvider,
        /** The User's ID at their identity provider: for Entra, their object ID. */
        public string $authProviderId,
        public SupportedLocale $locale,
        public bool $isAdministrator,
        public bool $active,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public ?CarbonImmutable $lastSignedInAt,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public CarbonImmutable $createdAt,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            authProvider: $user->auth_provider,
            authProviderId: $user->auth_provider_id,
            locale: $user->locale,
            isAdministrator: $user->is_administrator,
            active: $user->active,
            lastSignedInAt: $user->last_signed_in_at,
            createdAt: $user->created_at,
        );
    }
}
