<?php

declare(strict_types=1);

namespace App\Data\Administration;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The people found by a directory search on the Users index.
 */
class DirectorySearchResultData extends Data
{
    /**
     * @param  list<DirectoryPersonData>  $people
     */
    public function __construct(
        #[DataCollectionOf(DirectoryPersonData::class)]
        public array $people,
    ) {}
}
