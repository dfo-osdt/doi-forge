<?php

declare(strict_types=1);

namespace App\Services\Repositories;

use App\Enums\RepositoryRefusal;
use RuntimeException;

/**
 * DataCite answered, and the Repository can't be added to DOI Forge.
 */
final class RepositoryRefused extends RuntimeException
{
    public function __construct(public readonly RepositoryRefusal $reason)
    {
        parent::__construct("The Repository was refused: {$reason->value}.");
    }
}
