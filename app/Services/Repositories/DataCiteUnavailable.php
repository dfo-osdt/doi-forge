<?php

declare(strict_types=1);

namespace App\Services\Repositories;

use Illuminate\Support\Facades\Log;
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

    /**
     * Write the outage to the server log, with DataCite's own error, for when it is
     * caught and shown to the Administrator as a plain message.
     */
    public function log(): void
    {
        Log::warning($this->getMessage(), ['exception' => $this->getPrevious()?->getMessage()]);
    }
}
