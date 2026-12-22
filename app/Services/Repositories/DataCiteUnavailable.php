<?php

declare(strict_types=1);

namespace App\Services\Repositories;

use RuntimeException;
use Throwable;

/**
 * DataCite couldn't be reached or answered with an error, so nothing can be decided.
 */
final class DataCiteUnavailable extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('DataCite could not be reached.', previous: $previous);
    }
}
