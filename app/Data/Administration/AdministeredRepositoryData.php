<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Enums\RepositoryEvent;
use App\Models\Repository;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * A Repository as an Administrator sees it on its own page, with who added it and who
 * last set its password. It never holds the password itself.
 */
#[MapName(SnakeCaseMapper::class)]
class AdministeredRepositoryData extends Data
{
    public function __construct(
        public int $id,
        public string $nameEn,
        public string $nameFr,
        public string $dataciteRepositoryId,
        public string $datacitePrefix,
        public bool $active,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public CarbonImmutable $createdAt,
        /** Null when the `repository` log has no record of who added it, as for seeded data. */
        public ?string $addedByName,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public CarbonImmutable $passwordSetAt,
        /** Null when the `repository` log has no record of who set it, as for seeded data. */
        public ?string $passwordSetByName,
    ) {}

    /**
     * The password was last set when it was last replaced, or else when the Repository
     * was added. The `repository` log is kept for good, so it holds both.
     */
    public static function fromModel(Repository $repository): self
    {
        $entries = Activity::query()
            ->inLog('repository')
            ->forSubject($repository)
            ->whereIn('event', [RepositoryEvent::Added->value, RepositoryEvent::CredentialsChanged->value])
            ->with('causer')
            ->latest('id')
            ->get();
        $added = $entries->firstWhere('event', RepositoryEvent::Added->value);
        $passwordSet = $entries->first();

        return new self(
            id: $repository->id,
            nameEn: $repository->name_en,
            nameFr: $repository->name_fr,
            dataciteRepositoryId: $repository->datacite_repository_id,
            datacitePrefix: $repository->datacite_prefix,
            active: $repository->active,
            createdAt: CarbonImmutable::instance($repository->created_at),
            addedByName: self::causerName($added),
            passwordSetAt: CarbonImmutable::instance($passwordSet->created_at ?? $repository->created_at),
            passwordSetByName: self::causerName($passwordSet),
        );
    }

    private static function causerName(?Activity $entry): ?string
    {
        return $entry?->causer instanceof User ? $entry->causer->name : null;
    }
}
