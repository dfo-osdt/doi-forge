<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Enums\AccountEvent;
use App\Enums\RepositoryRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One change to a User's account from the `account` activity log, with who made it.
 * The causer is null for a change made on the server with an artisan command.
 */
#[MapName(SnakeCaseMapper::class)]
class AccountChangeData extends Data
{
    public function __construct(
        public AccountEvent $event,
        /** The Role granted or removed. Null for any other change. */
        public ?RepositoryRole $role,
        /** The Repository the Role is on. Null for any other change. */
        public ?string $dataciteRepositoryId,
        public ?string $causerName,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public CarbonImmutable $createdAt,
    ) {}

    public static function fromModel(Activity $activity): self
    {
        $role = $activity->getProperty('role');

        return new self(
            event: AccountEvent::from((string) $activity->event),
            role: $role === null ? null : RepositoryRole::from($role),
            dataciteRepositoryId: $activity->getProperty('datacite_repository_id'),
            causerName: $activity->causer instanceof User ? $activity->causer->name : null,
            createdAt: CarbonImmutable::instance($activity->created_at),
        );
    }
}
