<?php

declare(strict_types=1);

namespace App\Services\Directory;

use RuntimeException;

/**
 * The directory couldn't be reached, or refused the request.
 */
final class DirectoryUnavailable extends RuntimeException {}
