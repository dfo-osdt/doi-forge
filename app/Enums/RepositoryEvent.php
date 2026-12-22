<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A change to a Repository, recorded in the `repository` activity log with who made it.
 */
enum RepositoryEvent: string
{
    case Added = 'repository_added';
}
