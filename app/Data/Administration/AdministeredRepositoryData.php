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
 * A Repository as an Administrator sees it on its own page, with who added it. It never
 * holds the Repository's password.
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
    ) {}

    public static function fromModel(Repository $repository): self
    {
        $added = Activity::query()
            ->inLog('repository')
            ->forSubject($repository)
            ->forEvent(RepositoryEvent::Added->value)
            ->with('causer')
            ->first();

        return new self(
            id: $repository->id,
            nameEn: $repository->name_en,
            nameFr: $repository->name_fr,
            dataciteRepositoryId: $repository->datacite_repository_id,
            datacitePrefix: $repository->datacite_prefix,
            active: $repository->active,
            createdAt: CarbonImmutable::instance($repository->created_at),
            addedByName: $added?->causer instanceof User ? $added->causer->name : null,
        );
    }
}
