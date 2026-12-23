<?php

declare(strict_types=1);

namespace App\Data\Administration;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A Repository as DataCite's public API lists it, once DOI Forge has accepted it for
 * adding: active, of a type DOI Forge governs, and holding at least one Prefix.
 */
#[MapName(SnakeCaseMapper::class)]
class DataCiteRepositoryData extends Data
{
    /**
     * @param  list<string>  $prefixes
     */
    public function __construct(
        /** DataCite's symbol for the Repository, such as `FORGE.REPO`, always in capitals. */
        public string $repositoryId,
        public string $name,
        /** Null when DataCite has no alternate name for the Repository. */
        public ?string $alternateName,
        public array $prefixes,
    ) {}
}
