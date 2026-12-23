<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A change to a Repository, recorded in the `repository` activity log with who made it.
 */
enum RepositoryEvent: string
{
    case Added = 'repository_added';
    /** Its names were corrected. The entry keeps the old and new names. */
    case Renamed = 'repository_renamed';

    /** The DataCite password was replaced. The entry never holds the password. */
    case CredentialsChanged = 'repository_credentials_changed';
}
