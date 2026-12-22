<?php

declare(strict_types=1);

namespace App\Data\Administration;

use App\Models\Repository;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One row of the Repositories page. It never holds the Repository's password.
 */
#[MapName(SnakeCaseMapper::class)]
class RepositorySummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $nameEn,
        public string $nameFr,
        public string $dataciteRepositoryId,
        public string $datacitePrefix,
        public bool $active,
    ) {}

    public static function fromModel(Repository $repository): self
    {
        return new self(
            id: $repository->id,
            nameEn: $repository->name_en,
            nameFr: $repository->name_fr,
            dataciteRepositoryId: $repository->datacite_repository_id,
            datacitePrefix: $repository->datacite_prefix,
            active: $repository->active,
        );
    }
}
